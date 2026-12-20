<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\WhatsAppMessage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * WhatsApp updates about an order, set up in Admin > Website CMS > WhatsApp Order Messages.
 * Each message goes out once per order, after the HTTP response, and never breaks the order itself.
 */
class OrderWhatsApp
{
    public const CONFIRMED = 'confirmed';

    public const SHIPPED = 'shipped';

    public const OUT_FOR_DELIVERY = 'out_for_delivery';

    public const DELIVERED = 'delivered';

    public const CANCELLED = 'cancelled';

    public const TEAM_ALERT = 'team_alert';

    /** Event => label. Each has the settings wa_order_{event}_enabled and wa_order_{event}_template. */
    public const EVENTS = [
        self::CONFIRMED => 'Order confirmed',
        self::SHIPPED => 'Order shipped',
        self::OUT_FOR_DELIVERY => 'Out for delivery',
        self::DELIVERED => 'Order delivered',
        self::CANCELLED => 'Order cancelled',
        self::TEAM_ALERT => 'New order alert',
    ];

    private const CONFIRMED_PAYMENTS = ['Paid', 'COD'];

    /** @var array<string, mixed> */
    private array $settings;

    /**
     * @param  array<string, mixed>|null  $settings
     */
    public function __construct(?array $settings = null)
    {
        $this->settings = $settings ?? SiteSetting::allMap();
    }

    /**
     * Call after an order was created or changed, with the values it had before.
     *
     * @param  array<string, mixed>  $before  empty for a new order
     */
    public static function orderChanged(Order $order, array $before = []): void
    {
        $events = self::eventsFor($order, $before);
        if ($events === []) {
            return;
        }

        $id = $order->id;
        dispatch(function () use ($id, $events): void {
            try {
                $order = Order::query()->find($id);
                if ($order) {
                    (new self)->sendAll($order, $events);
                }
            } catch (Throwable $e) {
                Log::warning('WhatsApp order message failed', ['order_id' => $id, 'error' => $e->getMessage()]);
            }
        })->afterResponse();
    }

    /**
     * @param  array<string, mixed>  $before
     * @return list<string>
     */
    private static function eventsFor(Order $order, array $before): array
    {
        $became = fn (string $status): bool => $order->status === $status && ($before['status'] ?? null) !== $status;
        $isConfirmed = in_array($order->payment_status, self::CONFIRMED_PAYMENTS, true);
        $wasConfirmed = in_array($before['payment_status'] ?? null, self::CONFIRMED_PAYMENTS, true);
        $courierChanged = $before !== [] && $order->shiprocket_status !== ($before['shiprocket_status'] ?? null);

        // Dry-run shipments must not tell a real customer that the parcel is moving.
        if ($courierChanged && str_starts_with((string) $order->shiprocket_order_id, 'SR-TEST-')) {
            return [];
        }

        if ($order->status === 'Cancelled') {
            // A shipment cancelled inside Shiprocket is often only re-booked, so that alone is not announced.
            return $before !== [] && $became('Cancelled') && $isConfirmed && ! $courierChanged ? [self::CANCELLED] : [];
        }

        $events = $isConfirmed && ! $wasConfirmed ? [self::CONFIRMED, self::TEAM_ALERT] : [];
        $courierStatus = str_replace(['_', '-'], ' ', strtoupper((string) $order->shiprocket_status));

        if ($became('Delivered')) {
            $events[] = self::DELIVERED;
        } elseif ($became('Out for Delivery') || ($courierChanged && str_contains($courierStatus, 'OUT FOR DELIVERY'))) {
            $events[] = self::OUT_FOR_DELIVERY;
        } elseif ($became('Shipped') || $became('Dispatched')) {
            $events[] = self::SHIPPED;
        }

        return $events;
    }

    /**
     * @param  list<string>  $events
     */
    public function sendAll(Order $order, array $events): void
    {
        foreach ($events as $event) {
            $message = $this->isEnabled($event) ? $this->claim($order, $event) : null;
            if (! $message) {
                continue;
            }

            $error = null;
            $phones = $event === self::TEAM_ALERT ? $this->teamPhones() : [self::phone10((string) $order->customer_phone)];
            foreach ($phones as $phone) {
                try {
                    $this->send($order, $event, $phone);
                } catch (RuntimeException $e) {
                    $error = $e->getMessage();
                }
            }
            $message->update([
                'status' => $error === null ? WhatsAppMessage::SENT : WhatsAppMessage::FAILED,
                'error' => $error,
            ]);
            if ($error !== null) {
                Log::warning('WhatsApp order message not sent', ['order' => $order->order_number, 'event' => $event, 'error' => $error]);
            }
        }
    }

    /**
     * Sends every enabled message with sample data to one phone.
     *
     * @return array<string, string|null> label => error, or null when WbJet accepted it
     */
    public function sendSamples(string $phone): array
    {
        $order = new Order([
            'order_number' => 'ORL-TEST-0001',
            'customer_name' => 'Test Customer',
            'customer_phone' => $phone,
            'city' => 'Mumbai',
            'payment_method' => 'UPI',
            'payment_status' => 'Paid',
            'total_amount' => 1365,
            'items_json' => [['title' => 'Torino Cacao', 'qty' => 2], ['title' => 'Nordic Biscotti', 'qty' => 1]],
            'shiprocket_courier' => 'Delhivery',
            'shiprocket_awb' => '1234567890',
        ]);

        $results = [];
        foreach (self::EVENTS as $event => $label) {
            if (! $this->isEnabled($event)) {
                continue;
            }
            try {
                $this->send($order, $event, $phone);
                $results[$label] = null;
            } catch (RuntimeException $e) {
                $results[$label] = $e->getMessage();
            }
        }

        return $results;
    }

    public function hasToken(): bool
    {
        return $this->setting('wbjet_api_token') !== '';
    }

    private function isEnabled(string $event): bool
    {
        return (bool) ($this->settings['wa_orders_enabled'] ?? false)
            && (bool) ($this->settings['wa_order_'.$event.'_enabled'] ?? false)
            && $this->hasToken()
            && $this->setting('wa_order_'.$event.'_template') !== ''
            && ($event !== self::TEAM_ALERT || $this->teamPhones() !== []);
    }

    private function send(Order $order, string $event, string $phone): void
    {
        if ($phone === '') {
            throw new RuntimeException('The order has no valid 10-digit mobile number.');
        }

        $name = Str::of((string) $order->customer_name)->trim()->before(' ')->toString() ?: 'there';
        $total = '₹'.number_format((int) $order->total_amount);
        $payment = $order->payment_status === 'COD' ? 'Cash on delivery' : 'Paid';
        $number = (string) $order->order_number;

        $values = match ($event) {
            self::CONFIRMED => [$name, $number, $this->itemsText($order), $total, $payment],
            self::SHIPPED => [$name, $number, $order->shiprocket_courier ?: 'Our courier partner', $order->shiprocket_awb ?: 'Will be updated soon'],
            self::OUT_FOR_DELIVERY, self::DELIVERED => [$name, $number],
            self::CANCELLED => [$name, $number, $total],
            self::TEAM_ALERT => [$number, (string) $order->customer_name, self::phone10((string) $order->customer_phone), (string) $order->city, $this->itemsText($order), $total, $payment],
            default => throw new RuntimeException('Unknown message type.'),
        };

        (new WbJet($this->setting('wbjet_api_token')))->sendTemplate(
            $phone,
            $this->setting('wa_order_'.$event.'_template'),
            $this->setting('wa_orders_language') ?: 'en',
            array_map(self::clean(...), $values),
            $event === self::SHIPPED ? $number : null,
        );
    }

    /**
     * Reserves this message for this order, so two requests can never send it twice.
     */
    private function claim(Order $order, string $event): ?WhatsAppMessage
    {
        try {
            return WhatsAppMessage::query()->create([
                'order_id' => $order->id,
                'event' => $event,
                'status' => WhatsAppMessage::SENDING,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    private function itemsText(Order $order): string
    {
        $items = array_map(
            fn (array $item): string => max(1, (int) ($item['qty'] ?? 1)).' x '.trim((string) ($item['title'] ?? 'Coffee capsules')),
            $order->items_json,
        );

        return Str::limit(implode(', ', $items), 250);
    }

    /**
     * @return list<string>
     */
    private function teamPhones(): array
    {
        $phones = array_map(self::phone10(...), preg_split('/[,;\n]+/', $this->setting('wa_team_phones')) ?: []);

        return array_values(array_unique(array_filter($phones)));
    }

    private static function phone10(string $raw): string
    {
        $digits = (string) preg_replace('/\D/', '', $raw);

        return strlen($digits) >= 10 ? substr($digits, -10) : '';
    }

    /**
     * Meta rejects template values that are empty or contain line breaks, tabs or long runs of spaces.
     */
    private static function clean(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value)) ?: '-';
    }

    private function setting(string $key): string
    {
        return trim((string) ($this->settings[$key] ?? ''));
    }
}
