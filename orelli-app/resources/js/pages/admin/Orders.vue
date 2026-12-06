<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';
import { orders as ordersRoute } from '@/routes/admin';
import { status as updateOrderStatusRoute } from '@/routes/admin/orders';

type OrderItem = {
    title: string;
    variant: string;
    qty: number;
    price: number;
};

type OrderRow = {
    id: number;
    order_number: string;
    customer_name: string;
    customer_phone: string;
    address?: string;
    shipping_address: string;
    city: string;
    customer_email: string | null;
    pincode: string;
    payment_method: string;
    payment_status?: string;
    razorpay_payment_id?: string | null;
    coupon_code: string | null;
    subtotal: number;
    discount_amount: number;
    shipping_fee: number;
    total_amount: number;
    items_json: OrderItem[];
    status: string;
    created_at: string;
};

defineProps<{
    orders: OrderRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Orders', href: ordersRoute() },
        ],
    },
});

const statusOptions = [
    'Processing (Express 1-2 Days)',
    'Dispatched',
    'Out for Delivery',
    'Delivered',
    'Cancelled',
];

function updateStatus(orderId: number, newStatus: string): void {
    router.patch(
        updateOrderStatusRoute.url(orderId),
        { status: newStatus },
        { preserveScroll: true },
    );
}

function formatInr(val: number): string {
    return '₹' + Math.round(val).toLocaleString('en-IN');
}
</script>

<template>
    <Head title="Orders Manager" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="rounded-xl border bg-card p-5 shadow-xs">
            <h1 class="text-2xl font-bold tracking-tight">Customer Orders</h1>
            <p class="text-sm text-muted-foreground">
                Track express deliveries, payment methods, applied coupons, and
                update customer fulfillment statuses.
            </p>
        </div>

        <div
            v-if="orders.length === 0"
            class="rounded-xl border bg-card p-12 text-center text-sm text-muted-foreground"
        >
            No storefront orders placed yet. Orders placed via the checkout
            modal will appear here.
        </div>

        <div v-else class="space-y-4">
            <Card v-for="order in orders" :key="order.id">
                <CardHeader
                    class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
                >
                    <div>
                        <CardTitle class="flex flex-wrap items-center gap-2">
                            <span>#{{ order.order_number }}</span>
                            <Badge variant="outline">{{
                                order.payment_method.toUpperCase()
                            }}</Badge>
                            <Badge
                                v-if="order.payment_status"
                                :variant="
                                    order.payment_status === 'Paid'
                                        ? 'default'
                                        : 'secondary'
                                "
                            >
                                {{ order.payment_status }}
                            </Badge>
                            <Badge
                                v-if="order.razorpay_payment_id"
                                variant="outline"
                                class="font-mono text-[10px]"
                            >
                                {{ order.razorpay_payment_id }}
                            </Badge>
                            <Badge v-if="order.coupon_code" variant="secondary">
                                Code: {{ order.coupon_code }}
                            </Badge>
                        </CardTitle>
                        <CardDescription>
                            {{ order.customer_name }} &middot;
                            {{ order.customer_phone }}
                            <span v-if="order.customer_email">
                                &middot; {{ order.customer_email }}
                            </span>
                            &middot; {{ order.city }} {{ order.pincode }}
                        </CardDescription>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-lg font-bold">{{
                            formatInr(order.total_amount)
                        }}</span>
                        <select
                            :value="order.status"
                            class="h-9 rounded-md border bg-background px-3 text-xs font-semibold"
                            @change="
                                updateStatus(
                                    order.id,
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option
                                v-for="st in statusOptions"
                                :key="st"
                                :value="st"
                            >
                                {{ st }}
                            </option>
                        </select>
                    </div>
                </CardHeader>
                <CardContent class="space-y-2 border-t pt-4 text-sm">
                    <p class="text-xs text-muted-foreground">
                        <strong>Delivery Address:</strong>
                        {{ order.shipping_address }}, {{ order.city }} -
                        {{ order.pincode }}
                    </p>
                    <div class="divide-y rounded-lg border bg-muted/20 px-3">
                        <div
                            v-for="(item, idx) in order.items_json"
                            :key="idx"
                            class="flex items-center justify-between py-2 text-xs"
                        >
                            <div>
                                <span class="font-semibold">{{
                                    item.title
                                }}</span>
                                <span class="ml-2 text-muted-foreground">{{
                                    item.variant
                                }}</span>
                            </div>
                            <span class="font-semibold">
                                {{ item.qty }} &times;
                                {{ formatInr(item.price) }}
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
