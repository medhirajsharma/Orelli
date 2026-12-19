<?php

namespace App\Services;

use App\Http\Controllers\CustomerAuthController;
use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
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

        $state = trim((string) $order->state) ?: trim($s['shiprocket_default_state'] ?? '');
        if ($state === '') {
            throw new RuntimeException('This order has no state saved. Select the state next to the Ship button and try again.');
        }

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

        $pickup = trim($s['shiprocket_pickup_location'] ?? '') ?: 'Primary';
        $weight = max(0.05, (float) ($s['shiprocket_weight'] ?? 0.25));
        $length = max(1, (int) ($s['shiprocket_length'] ?? 15));
        $breadth = max(1, (int) ($s['shiprocket_breadth'] ?? 12));
        $height = max(1, (int) ($s['shiprocket_height'] ?? 8));

        $items = [];
        foreach (($order->items_json ?? []) as $idx => $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $price = max(1, (int) ($item['price'] ?? 0));
            $title = (string) ($item['title'] ?? 'Orelli Coffee');
            $variant = trim((string) ($item['variant'] ?? ''));
            $items[] = [
                // The variant says which blends go in a custom pack, so the packing team needs it.
                'name' => mb_substr($title.($variant !== '' ? ' - '.$variant : ''), 0, 190),
                'sku' => substr(Str::slug($title), 0, 38).'-'.substr(md5($title.'|'.$variant), 0, 6).'-'.($idx + 1),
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

        $response = $this->send(fn (PendingRequest $http): Response => $http
            ->timeout(20)
            ->post(self::BASE_URL.'/orders/create/adhoc', [
                'order_id' => $order->order_number,
                'order_date' => ($order->created_at ?? now())->copy()->timezone('Asia/Kolkata')->format('Y-m-d H:i'),
                'pickup_location' => $pickup,
                'billing_customer_name' => $order->customer_name,
                'billing_last_name' => '',
                'billing_address' => $order->shipping_address,
                'billing_city' => mb_substr($order->city, 0, 30),
                'billing_pincode' => $order->pincode,
                'billing_state' => $state,
                'billing_country' => 'India',
                'billing_email' => $order->customer_email ?: (string) (SiteSetting::query()->where('key', 'support_email')->value('value') ?: 'info@ecomirai.co'),
                'billing_phone' => CustomerAuthController::phone10((string) $order->customer_phone),
                'shipping_is_billing' => true,
                'order_items' => $items,
                'payment_method' => $isCod ? 'COD' : 'Prepaid',
                // Shiprocket does no maths: sub_total is the final amount after discounts, beans and
                // shipping. For COD it is what the courier collects, so it must equal our order total.
                'sub_total' => max(1, (int) $order->total_amount),
                'length' => $length,
                'breadth' => $breadth,
                'height' => $height,
                'weight' => $weight,
            ]));

        if (! $response->successful()) {
            throw new RuntimeException('Shiprocket API error: '.$this->errorText($response));
        }

        $data = $response->json() ?? [];

        // Some failures (e.g. an unknown pickup location) come back as 200 with only a message.
        if (empty($data['order_id']) || empty($data['shipment_id'])) {
            throw new RuntimeException('Shiprocket did not create the order: '.$this->errorText($response));
        }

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

        $res = $this->send(fn (PendingRequest $http): Response => $http
            ->timeout(15)
            ->get(self::BASE_URL.'/courier/track/shipment/'.$order->shiprocket_shipment_id));

        if (! $res->successful()) {
            throw new RuntimeException('Shiprocket tracking error: '.$this->errorText($res));
        }

        $data = $res->json('tracking_data.shipment_track.0') ?? [];

        return [
            'status' => (string) (($data['current_status'] ?? '') ?: ($order->shiprocket_status ?: 'NEW')),
            'awb' => isset($data['awb_code']) && $data['awb_code'] !== '' ? (string) $data['awb_code'] : $order->shiprocket_awb,
            'courier' => isset($data['courier_name']) && $data['courier_name'] !== '' ? (string) $data['courier_name'] : $order->shiprocket_courier,
            'test_mode' => false,
        ];
    }

    /**
     * Run a request with the saved token; if Shiprocket rejects the token, log in again once.
     *
     * @param  callable(PendingRequest): Response  $request
     */
    private function send(callable $request): Response
    {
        $s = $this->settings();
        $email = trim($s['shiprocket_email'] ?? '');
        $password = $s['shiprocket_password'] ?? '';

        $response = $request(Http::withToken($this->authenticate($email, $password))->acceptJson());
        if ($response->status() === 401) {
            Cache::forget($this->tokenCacheKey($email, $password));
            $response = $request(Http::withToken($this->authenticate($email, $password))->acceptJson());
        }

        return $response;
    }

    private function tokenCacheKey(string $email, string $password): string
    {
        return 'shiprocket_token_'.hash('sha256', $email.'|'.$password);
    }

    private function errorText(Response $response): string
    {
        $errors = $response->json('errors');
        $details = is_array($errors) ? implode(' ', array_filter(Arr::flatten($errors), 'is_string')) : '';
        $message = $response->json('message');
        $text = trim((is_string($message) ? $message : '').' '.$details);

        return $text !== '' ? $text : 'HTTP '.$response->status().' '.mb_substr(strip_tags($response->body()), 0, 200);
    }

    private function authenticate(string $email, string $password): string
    {
        if ($email === '' || $password === '') {
            throw new RuntimeException('Shiprocket API Email and Password are required in Admin Settings.');
        }

        return Cache::remember($this->tokenCacheKey($email, $password), now()->addDays(8), function () use ($email, $password): string {
            $res = Http::acceptJson()->timeout(15)->post(self::BASE_URL.'/auth/login', [
                'email' => $email,
                'password' => $password,
            ]);

            if (! $res->successful() || ! $res->json('token')) {
                throw new RuntimeException('Shiprocket login failed: '.$this->errorText($res));
            }

            return (string) $res->json('token');
        });
    }
}
