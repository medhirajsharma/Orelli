<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ShiprocketService
{
    private const BASE_URL = 'https://apiv2.shiprocket.in/v1/external';

    /**
     * @return array<string, string>
     */
    public function settings(): array
    {
        return SiteSetting::query()
            ->where('key', 'like', 'shiprocket_%')
            ->pluck('value', 'key')
            ->map(fn ($v) => (string) ($v ?? ''))
            ->all();
    }

    public function isEnabled(): bool
    {
        $s = $this->settings();

        return in_array(strtolower($s['shiprocket_enabled'] ?? '0'), ['1', 'true', 'yes'], true);
    }

    public function isTestMode(): bool
    {
        $s = $this->settings();

        return in_array(strtolower($s['shiprocket_test_mode'] ?? '1'), ['1', 'true', 'yes'], true);
    }

    /**
     * @return array{order_id: string, shipment_id: string, awb: string|null, courier: string|null, status: string, payload: array<string, mixed>, test_mode: bool}
     */
    public function createShipment(Order $order): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Shiprocket integration is disabled in Admin Settings.');
        }

        $s = $this->settings();

        if ($this->isTestMode()) {
            $suffix = strtoupper(substr(md5($order->order_number.now()->timestamp), 0, 6));

            return [
                'order_id' => 'SR-TEST-'.$suffix,
                'shipment_id' => 'SHP-TEST-'.$suffix,
                'awb' => 'AWB-TEST-'.$suffix,
                'courier' => 'Shiprocket Test Courier',
                'status' => 'TEST_CREATED',
                'payload' => ['mode' => 'test', 'order_number' => $order->order_number],
                'test_mode' => true,
            ];
        }

        $token = $this->authenticate($s['shiprocket_email'] ?? '', $s['shiprocket_password'] ?? '');
        $pickup = trim($s['shiprocket_pickup_location'] ?? '') ?: 'Primary';
        $weight = max(0.05, (float) ($s['shiprocket_weight'] ?? 0.25));
        $length = max(1, (int) ($s['shiprocket_length'] ?? 15));
        $breadth = max(1, (int) ($s['shiprocket_breadth'] ?? 12));
        $height = max(1, (int) ($s['shiprocket_height'] ?? 8));

        $items = [];
        foreach (($order->items_json ?? []) as $idx => $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $price = max(1, (int) ($item['price'] ?? 0));
            $items[] = [
                'name' => (string) ($item['title'] ?? 'Orelli Coffee'),
                'sku' => (string) ($item['id'] ?? 'ORL-ITEM-'.($idx + 1)),
                'units' => $qty,
                'selling_price' => $price,
            ];
        }

        if ($items === []) {
            $items[] = [
                'name' => 'Orelli Coffee Order '.$order->order_number,
                'sku' => $order->order_number,
                'units' => 1,
                'selling_price' => max(1, (int) $order->total_amount),
            ];
        }

        $isCod = strtoupper((string) $order->payment_method) === 'COD';

        // Orders don't store a state; prefer an explicit attribute if one is ever added,
        // then the admin-configured default, finally the city (Shiprocket requires a value).
        $state = trim((string) ($order->getAttribute('state') ?? ''));
        if ($state === '') {
            $state = trim($s['shiprocket_default_state'] ?? '');
        }
        if ($state === '') {
            $state = (string) $order->city;
        }

        $itemsSubtotal = (int) ($order->subtotal ?: array_sum(array_map(
            fn (array $it): int => (int) $it['selling_price'] * (int) $it['units'],
            $items
        )));

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->post(self::BASE_URL.'/orders/create/adhoc', [
                'order_id' => $order->order_number,
                'order_date' => ($order->created_at ?? now())->format('Y-m-d H:i'),
                'pickup_location' => $pickup,
                'billing_customer_name' => $order->customer_name,
                'billing_last_name' => '',
                'billing_address' => $order->shipping_address,
                'billing_city' => $order->city,
                'billing_pincode' => $order->pincode,
                'billing_state' => $state,
                'billing_country' => 'India',
                'billing_email' => $order->customer_email ?: 'orders@orelli.co',
                'billing_phone' => preg_replace('/\D+/', '', (string) $order->customer_phone),
                'shipping_is_billing' => true,
                'order_items' => $items,
                'payment_method' => $isCod ? 'COD' : 'Prepaid',
                'sub_total' => max(1, $itemsSubtotal),
                'total_discount' => max(0, (int) $order->discount_amount),
                'shipping_charges' => max(0, (int) $order->shipping_fee),
                'length' => $length,
                'breadth' => $breadth,
                'height' => $height,
                'weight' => $weight,
            ]);

        if (! $response->successful()) {
            $msg = $response->json('message') ?: $response->body();
            throw new RuntimeException('Shiprocket API error: '.$msg);
        }

        $data = $response->json() ?? [];

        return [
            'order_id' => (string) ($data['order_id'] ?? ''),
            'shipment_id' => (string) ($data['shipment_id'] ?? ''),
            'awb' => isset($data['awb_code']) && $data['awb_code'] !== '' ? (string) $data['awb_code'] : null,
            'courier' => isset($data['courier_name']) && $data['courier_name'] !== '' ? (string) $data['courier_name'] : null,
            'status' => (string) ($data['status'] ?? 'NEW'),
            'payload' => $data,
            'test_mode' => false,
        ];
    }

    /**
     * @return array{status: string, awb: string|null, courier: string|null, test_mode: bool}
     */
    public function trackShipment(Order $order): array
    {
        if (! $order->shiprocket_shipment_id) {
            throw new RuntimeException('No Shiprocket shipment ID found for this order.');
        }

        if ($this->isTestMode() || str_starts_with((string) $order->shiprocket_order_id, 'SR-TEST-')) {
            $next = match ($order->shiprocket_status) {
                'TEST_CREATED' => 'IN_TRANSIT',
                'IN_TRANSIT' => 'DELIVERED',
                default => 'DELIVERED',
            };

            return [
                'status' => $next,
                'awb' => $order->shiprocket_awb,
                'courier' => $order->shiprocket_courier,
                'test_mode' => true,
            ];
        }

        $s = $this->settings();
        $token = $this->authenticate($s['shiprocket_email'] ?? '', $s['shiprocket_password'] ?? '');

        $res = Http::withToken($token)
            ->acceptJson()
            ->timeout(15)
            ->get(self::BASE_URL.'/courier/track/shipment/'.$order->shiprocket_shipment_id);

        if (! $res->successful()) {
            throw new RuntimeException('Shiprocket tracking error: '.($res->json('message') ?: $res->body()));
        }

        $data = $res->json('tracking_data.shipment_track.0') ?? [];

        return [
            'status' => (string) ($data['current_status'] ?? $order->shiprocket_status ?? 'IN_TRANSIT'),
            'awb' => isset($data['awb_code']) && $data['awb_code'] !== '' ? (string) $data['awb_code'] : $order->shiprocket_awb,
            'courier' => isset($data['courier_name']) && $data['courier_name'] !== '' ? (string) $data['courier_name'] : $order->shiprocket_courier,
            'test_mode' => false,
        ];
    }

    private function authenticate(string $email, string $password): string
    {
        $email = trim($email);
        if ($email === '' || $password === '') {
            throw new RuntimeException('Shiprocket API Email and Password are required in Admin Settings.');
        }

        $cacheKey = 'shiprocket_token_'.md5($email);

        return Cache::remember($cacheKey, now()->addDays(8), function () use ($email, $password): string {
            $res = Http::acceptJson()->timeout(15)->post(self::BASE_URL.'/auth/login', [
                'email' => $email,
                'password' => $password,
            ]);

            if (! $res->successful() || ! $res->json('token')) {
                throw new RuntimeException('Shiprocket authentication failed: '.($res->json('message') ?: $res->body()));
            }

            return (string) $res->json('token');
        });
    }
}
