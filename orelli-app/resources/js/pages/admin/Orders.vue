<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Download, Eye, FileText, RotateCcw, Search } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import PaginationBar from '@/components/admin/PaginationBar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    cleanQueryParams,
    formatDateTime,
    formatInr,
    type PaginatedResponse,
    visitAdminTable,
} from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { orders as ordersRoute } from '@/routes/admin';
import {
    bulkStatus as bulkStatusRoute,
    exportMethod as exportOrdersRoute,
    invoice as invoiceRoute,
    shiprocket as shiprocketRoute,
    status as updateOrderStatusRoute,
} from '@/routes/admin/orders';
import { sync as syncShiprocketRoute } from '@/routes/admin/orders/shiprocket';

type OrderItem = {
    title: string;
    variant: string;
    qty: number;
    price: number;
    isSub?: boolean;
};

type OrderRow = {
    id: number;
    order_number: string;
    customer_name: string;
    customer_phone: string;
    shipping_address: string;
    city: string;
    state: string | null;
    customer_email: string | null;
    pincode: string;
    payment_method: string;
    payment_status: string;
    razorpay_order_id?: string | null;
    razorpay_payment_id?: string | null;
    shiprocket_order_id?: string | null;
    shiprocket_shipment_id?: string | null;
    shiprocket_awb?: string | null;
    shiprocket_courier?: string | null;
    shiprocket_status?: string | null;
    coupon_code: string | null;
    subtotal: number;
    discount_amount: number;
    shipping_fee: number;
    total_amount: number;
    items_json: OrderItem[];
    status: string;
    notes?: string | null;
    whatsapp_messages?: {
        id: number;
        event: string;
        status: string;
        error: string | null;
    }[];
    created_at: string;
};

type OrderFilters = {
    search: string;
    status: string;
    payment_method: string;
    payment_status: string;
    date_from: string;
    date_to: string;
    sort: string;
    per_page: number;
};

type OrderStats = {
    total_orders: number;
    filtered_orders: number;
    filtered_revenue: number;
    paid_orders: number;
    processing_orders: number;
    delivered_orders: number;
    avg_order_value: number;
};

const props = defineProps<{
    orders: PaginatedResponse<OrderRow>;
    stats: OrderStats;
    states: string[];
    filters: OrderFilters;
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
    'Awaiting Razorpay Payment',
    'Processing (Express 1-2 Days)',
    'Dispatched',
    'Shipped',
    'Out for Delivery',
    'Delivered',
    'Returned (RTO)',
    'Cancelled',
];

// Values written by the storefront checkout / Razorpay verification and admin.
const paymentStatusOptions = [
    'Paid',
    'COD',
    'Pending',
    'Awaiting Payment',
    'Pending Verification',
    'Signature Mismatch',
    'Refunded',
];

// Filter values are matched case-insensitively as substrings server-side, e.g.
// "UPI" matches both "UPI" and "Razorpay (UPI)".
const paymentMethodOptions = [
    { value: 'Razorpay', label: 'Razorpay (all)' },
    { value: 'UPI', label: 'UPI' },
    { value: 'Card', label: 'Card / NetBanking' },
    { value: 'COD', label: 'Cash on Delivery' },
    { value: 'Subscription Auto-Refill', label: 'Subscription Auto-Refill' },
];

function statusOptionsFor(current: string | null | undefined): string[] {
    return current && !statusOptions.includes(current)
        ? [current, ...statusOptions]
        : statusOptions;
}

function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Something went wrong. Please try again.');
}

const filterForm = reactive<OrderFilters>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    payment_method: props.filters.payment_method ?? 'all',
    payment_status: props.filters.payment_status ?? 'all',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    sort: props.filters.sort ?? 'newest',
    per_page: props.filters.per_page ?? 15,
});

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    // Selection only makes sense for the rows currently shown.
    selectedIds.value = [];
    visitAdminTable(ordersRoute.url(), { ...filterForm, page });
}

watch(
    () => filterForm.search,
    () => {
        if (searchTimer) {
            clearTimeout(searchTimer);
        }
        searchTimer = setTimeout(() => applyFilters(1), 320);
    },
);

function resetFilters(): void {
    filterForm.search = '';
    filterForm.status = 'all';
    filterForm.payment_method = 'all';
    filterForm.payment_status = 'all';
    filterForm.date_from = '';
    filterForm.date_to = '';
    filterForm.sort = 'newest';
    filterForm.per_page = 15;
    applyFilters(1);
}

const exportUrl = computed(() =>
    exportOrdersRoute.url({
        query: cleanQueryParams({
            search: filterForm.search,
            status: filterForm.status,
            payment_method: filterForm.payment_method,
            payment_status: filterForm.payment_status,
            date_from: filterForm.date_from,
            date_to: filterForm.date_to,
        }),
    }),
);

// Selection for bulk actions
const selectedIds = ref<number[]>([]);
const bulkTargetStatus = ref<string>('Dispatched');

const allOnPageSelected = computed(
    () =>
        props.orders.data.length > 0 &&
        props.orders.data.every((o) => selectedIds.value.includes(o.id)),
);

function toggleAllOnPage(checked: boolean): void {
    if (checked) {
        selectedIds.value = props.orders.data.map((o) => o.id);
    } else {
        selectedIds.value = [];
    }
}

function toggleOne(id: number, checked: boolean): void {
    if (checked) {
        if (!selectedIds.value.includes(id)) {
            selectedIds.value.push(id);
        }
    } else {
        selectedIds.value = selectedIds.value.filter((x) => x !== id);
    }
}

function applyBulkStatus(): void {
    if (selectedIds.value.length === 0) {
        return;
    }
    router.patch(
        bulkStatusRoute.url(),
        {
            ids: selectedIds.value,
            status: bulkTargetStatus.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
            },
        },
    );
}

function updateStatus(orderId: number, newStatus: string): void {
    router.patch(
        updateOrderStatusRoute.url(orderId),
        { status: newStatus },
        { preserveScroll: true, onError: toastFirstError },
    );
}

// Order Detail Modal
const detailOpen = ref(false);
const activeOrder = ref<OrderRow | null>(null);
const modalStatus = ref('');
const modalPaymentStatus = ref('');
const modalNotes = ref('');

function openOrderDetails(order: OrderRow): void {
    activeOrder.value = order;
    modalStatus.value = order.status;
    modalPaymentStatus.value = order.payment_status || 'Pending';
    modalNotes.value = order.notes ?? '';
    detailOpen.value = true;
}

function saveOrderDetails(): void {
    if (!activeOrder.value) {
        return;
    }
    router.patch(
        updateOrderStatusRoute.url(activeOrder.value.id),
        {
            status: modalStatus.value,
            payment_status: modalPaymentStatus.value,
            notes: modalNotes.value,
        },
        {
            preserveScroll: true,
            onError: toastFirstError,
            onSuccess: () => {
                detailOpen.value = false;
            },
        },
    );
}

// Shiprocket actions: after the redirect the page props hold the fresh order;
// re-point the open dialog at it instead of blanking it.
const shiprocketBusy = ref(false);
// Orders placed before checkout asked for a state need one picked here.
const shipState = ref('');
watch(
    () => activeOrder.value?.id,
    () => {
        shipState.value = '';
    },
);

function refreshActiveOrder(orderId: number): void {
    const fresh = props.orders.data.find((o) => o.id === orderId);
    if (fresh) {
        activeOrder.value = fresh;
        modalStatus.value = fresh.status;
        modalPaymentStatus.value = fresh.payment_status || 'Pending';
    } else {
        detailOpen.value = false;
        activeOrder.value = null;
    }
}

function runShiprocketAction(
    url: string,
    orderId: number,
    data: Record<string, string> = {},
): void {
    shiprocketBusy.value = true;
    router.post(url, data, {
            preserveScroll: true,
            onError: toastFirstError,
            onSuccess: () => refreshActiveOrder(orderId),
            onFinish: () => {
                shiprocketBusy.value = false;
            },
        });
}

function pushShiprocket(orderId: number): void {
    runShiprocketAction(shiprocketRoute.url(orderId), orderId, {
        state: shipState.value,
    });
}

function syncShiprocket(orderId: number): void {
    runShiprocketAction(syncShiprocketRoute.url(orderId), orderId);
}

function itemSummary(items: OrderItem[]): string {
    if (!Array.isArray(items) || items.length === 0) {
        return '—';
    }
    const first = items[0];
    const totalUnits = items.reduce((sum, i) => sum + (i.qty || 1), 0);
    return items.length === 1
        ? `${totalUnits} × ${first.title}`
        : `${totalUnits} items (${first.title} + ${items.length - 1} more)`;
}

function hasSubscription(items: OrderItem[]): boolean {
    return Array.isArray(items) && items.some((it) => Boolean(it.isSub));
}
</script>

<template>
    <Head title="Orders & Invoices" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <!-- Header -->
        <div
            class="flex flex-col justify-between gap-2.5 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Orders &amp; Invoices
                </h1>
                <p class="text-xs text-muted-foreground">
                    Server-paginated orders table with filters, bulk updates,
                    CSV export &amp; printable GST invoices.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button size="sm" as="a" :href="exportUrl" variant="outline">
                    <Download class="mr-1.5 size-3.5" /> Export CSV
                </Button>
            </div>
        </div>

        <!-- KPI Summary Row -->
        <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    Matching Orders
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.filtered_orders.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">
                    of {{ stats.total_orders.toLocaleString('en-IN') }} total
                </p>
            </Card>
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    Matching Revenue
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ formatInr(stats.filtered_revenue) }}
                </p>
                <p class="text-[10px] text-muted-foreground">
                    Avg {{ formatInr(stats.avg_order_value) }} / order
                </p>
            </Card>
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    Paid Orders
                </p>
                <p
                    class="mt-0.5 text-xl leading-tight font-bold text-emerald-600"
                >
                    {{ stats.paid_orders.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">
                    Online / Razorpay
                </p>
            </Card>
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    To Dispatch
                </p>
                <p
                    class="mt-0.5 text-xl leading-tight font-bold text-amber-600"
                >
                    {{ stats.processing_orders.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">
                    Processing (1-2d)
                </p>
            </Card>
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    Delivered
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.delivered_orders.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">Completed</p>
            </Card>
        </div>

        <!-- Filters Toolbar -->
        <Card>
            <CardContent class="space-y-2.5">
                <div class="grid gap-3 md:grid-cols-12">
                    <div class="relative md:col-span-4">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="filterForm.search"
                            placeholder="Search order #, customer, phone, email, city, Razorpay ID..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        v-model="filterForm.status"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                        @change="applyFilters(1)"
                    >
                        <option value="all">All Fulfillment Statuses</option>
                        <option
                            v-for="st in statusOptions"
                            :key="st"
                            :value="st"
                        >
                            {{ st }}
                        </option>
                    </select>
                    <select
                        v-model="filterForm.payment_method"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                        @change="applyFilters(1)"
                    >
                        <option value="all">All Payment Methods</option>
                        <option
                            v-for="pm in paymentMethodOptions"
                            :key="pm.value"
                            :value="pm.value"
                        >
                            {{ pm.label }}
                        </option>
                    </select>
                    <select
                        v-model="filterForm.payment_status"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                        @change="applyFilters(1)"
                    >
                        <option value="all">All Payment Statuses</option>
                        <option
                            v-for="ps in paymentStatusOptions"
                            :key="ps"
                            :value="ps"
                        >
                            {{ ps }}
                        </option>
                    </select>
                    <select
                        v-model="filterForm.sort"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                        @change="applyFilters(1)"
                    >
                        <option value="newest">Sort: Newest First</option>
                        <option value="oldest">Sort: Oldest First</option>
                        <option value="amount_desc">
                            Sort: Highest Amount
                        </option>
                        <option value="amount_asc">Sort: Lowest Amount</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-medium text-muted-foreground"
                            >Date range:</span
                        >
                        <Input
                            v-model="filterForm.date_from"
                            type="date"
                            class="h-8 w-36 text-xs"
                            @change="applyFilters(1)"
                        />
                        <span class="text-muted-foreground">to</span>
                        <Input
                            v-model="filterForm.date_to"
                            type="date"
                            class="h-8 w-36 text-xs"
                            @change="applyFilters(1)"
                        />
                        <Button
                            size="sm"
                            variant="ghost"
                            class="h-8 text-xs"
                            @click="resetFilters"
                        >
                            <RotateCcw class="mr-1.5 size-3.5" /> Reset
                        </Button>
                    </div>

                    <div
                        v-if="selectedIds.length > 0"
                        class="flex items-center gap-2 rounded-lg border bg-muted/40 px-3 py-1.5 text-xs"
                    >
                        <span class="font-semibold"
                            >{{ selectedIds.length }} selected:</span
                        >
                        <select
                            v-model="bulkTargetStatus"
                            class="h-7 rounded border bg-background px-2 text-xs font-medium"
                        >
                            <option
                                v-for="st in statusOptions"
                                :key="st"
                                :value="st"
                            >
                                {{ st }}
                            </option>
                        </select>
                        <Button size="sm" class="h-7" @click="applyBulkStatus">
                            Apply
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Data Table -->
        <Card>
            <CardHeader class="px-4 pt-3.5 pb-2">
                <CardTitle class="text-base">Orders Ledger</CardTitle>
                <CardDescription class="text-xs">
                    Click Invoice to print/download GST invoice.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-3">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="w-10 px-3 py-3">
                                    <Checkbox
                                        :model-value="allOnPageSelected"
                                        @update:model-value="
                                            (v) => toggleAllOnPage(Boolean(v))
                                        "
                                    />
                                </th>
                                <th class="px-3 py-3">Order # &amp; Date</th>
                                <th class="px-3 py-3">Customer</th>
                                <th class="px-3 py-3">Items &amp; Cadence</th>
                                <th class="px-3 py-3">Payment</th>
                                <th class="px-3 py-3 text-right">Total</th>
                                <th class="px-3 py-3">Fulfillment Status</th>
                                <th class="px-3 py-3 text-right">
                                    Invoice / View
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="orders.data.length === 0">
                                <td
                                    colspan="8"
                                    class="py-12 text-center text-sm text-muted-foreground"
                                >
                                    No orders matched your current search or
                                    filter criteria.
                                </td>
                            </tr>
                            <tr
                                v-for="order in orders.data"
                                :key="order.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-3 py-3 align-top">
                                    <Checkbox
                                        :model-value="
                                            selectedIds.includes(order.id)
                                        "
                                        @update:model-value="
                                            (v) =>
                                                toggleOne(order.id, Boolean(v))
                                        "
                                    />
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <p class="font-mono font-bold">
                                        #{{ order.order_number }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-[11px] whitespace-nowrap text-muted-foreground"
                                    >
                                        {{ formatDateTime(order.created_at) }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <p class="font-semibold">
                                        {{ order.customer_name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ order.customer_phone }} &middot;
                                        {{
                                            [order.city, order.state]
                                                .filter(Boolean)
                                                .join(', ')
                                        }}
                                        {{ order.pincode }}
                                    </p>
                                    <p
                                        v-if="order.customer_email"
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ order.customer_email }}
                                    </p>
                                </td>
                                <td class="max-w-xs px-3 py-3 align-top">
                                    <p class="text-xs font-medium">
                                        {{ itemSummary(order.items_json) }}
                                    </p>
                                    <p
                                        v-if="order.items_json[0]?.variant"
                                        class="mt-0.5 line-clamp-1 text-[11px] text-muted-foreground"
                                    >
                                        {{ order.items_json[0].variant }}
                                    </p>
                                    <Badge
                                        v-if="hasSubscription(order.items_json)"
                                        variant="secondary"
                                        class="mt-1 text-[10px]"
                                    >
                                        ⚡ Subscription
                                    </Badge>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <Badge
                                            variant="outline"
                                            class="text-[10px]"
                                        >
                                            {{
                                                order.payment_method.toUpperCase()
                                            }}
                                        </Badge>
                                        <Badge
                                            :variant="
                                                order.payment_status === 'Paid'
                                                    ? 'default'
                                                    : 'secondary'
                                            "
                                            class="text-[10px]"
                                        >
                                            {{ order.payment_status }}
                                        </Badge>
                                    </div>
                                    <p
                                        v-if="order.coupon_code"
                                        class="mt-1 text-[11px] font-medium text-emerald-700"
                                    >
                                        Coupon: {{ order.coupon_code }}
                                    </p>
                                    <p
                                        v-if="order.razorpay_payment_id"
                                        class="mt-0.5 font-mono text-[10px] text-muted-foreground"
                                    >
                                        {{ order.razorpay_payment_id }}
                                    </p>
                                </td>
                                <td
                                    class="px-3 py-3 text-right align-top font-bold whitespace-nowrap"
                                >
                                    {{ formatInr(order.total_amount) }}
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <select
                                        :value="order.status"
                                        class="h-8 rounded-md border bg-background px-2 text-xs font-semibold"
                                        @change="
                                            updateStatus(
                                                order.id,
                                                (
                                                    $event.target as HTMLSelectElement
                                                ).value,
                                            )
                                        "
                                    >
                                        <option
                                            v-for="st in statusOptionsFor(order.status)"
                                            :key="st"
                                            :value="st"
                                        >
                                            {{ st }}
                                        </option>
                                    </select>
                                </td>
                                <td
                                    class="px-3 py-3 text-right align-top whitespace-nowrap"
                                >
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            title="Order Details"
                                            @click="openOrderDetails(order)"
                                        >
                                            <Eye class="size-4" />
                                        </Button>
                                        <Button
                                            as="a"
                                            :href="invoiceRoute.url(order.id)"
                                            target="_blank"
                                            size="sm"
                                            variant="outline"
                                            title="Print / Tax Invoice"
                                        >
                                            <FileText class="mr-1 size-3.5" />
                                            Invoice
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationBar
                    :meta="orders"
                    label="orders"
                    @page="(p) => applyFilters(p)"
                    @per-page="
                        (n) => {
                            filterForm.per_page = n;
                            applyFilters(1);
                        }
                    "
                />
            </CardContent>
        </Card>

        <!-- Order Detail & Notes Dialog -->
        <Dialog v-model:open="detailOpen">
            <DialogContent class="max-h-[90vh] max-w-2xl overflow-y-auto">
                <DialogHeader v-if="activeOrder">
                    <DialogTitle class="flex items-center justify-between pr-6">
                        <span>Order #{{ activeOrder.order_number }}</span>
                        <Badge>{{ formatInr(activeOrder.total_amount) }}</Badge>
                    </DialogTitle>
                </DialogHeader>

                <div v-if="activeOrder" class="space-y-4 text-sm">
                    <div
                        class="grid gap-3 rounded-lg border bg-muted/20 p-3 sm:grid-cols-2"
                    >
                        <div>
                            <p
                                class="text-[11px] font-bold text-muted-foreground uppercase"
                            >
                                Customer &amp; Shipping
                            </p>
                            <p class="mt-1 font-semibold">
                                {{ activeOrder.customer_name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ activeOrder.customer_phone }}
                                <span v-if="activeOrder.customer_email">
                                    &middot; {{ activeOrder.customer_email }}
                                </span>
                            </p>
                            <p class="mt-1 text-xs">
                                {{ activeOrder.shipping_address }},
                                {{ activeOrder.city
                                }}{{
                                    activeOrder.state
                                        ? `, ${activeOrder.state}`
                                        : ''
                                }}
                                -
                                {{ activeOrder.pincode }}
                            </p>
                        </div>
                        <div>
                            <p
                                class="text-[11px] font-bold text-muted-foreground uppercase"
                            >
                                Payment &amp; Timestamps
                            </p>
                            <p class="mt-1 text-xs">
                                Method:
                                <strong>{{
                                    activeOrder.payment_method.toUpperCase()
                                }}</strong>
                                &middot; Status:
                                <strong>{{
                                    activeOrder.payment_status
                                }}</strong>
                            </p>
                            <p
                                v-if="activeOrder.razorpay_payment_id"
                                class="mt-1 font-mono text-[11px] text-muted-foreground"
                            >
                                RZP Payment:
                                {{ activeOrder.razorpay_payment_id }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Placed:
                                {{ formatDateTime(activeOrder.created_at) }}
                            </p>
                            <div
                                v-if="activeOrder.shiprocket_order_id"
                                class="mt-2 rounded-md border bg-muted/30 p-2 text-[11px]"
                            >
                                <p class="font-semibold">
                                    Shiprocket: {{ activeOrder.shiprocket_order_id }}
                                    <span class="ml-1 text-muted-foreground">({{ activeOrder.shiprocket_status }})</span>
                                </p>
                                <p v-if="activeOrder.shiprocket_awb" class="font-mono text-muted-foreground">
                                    AWB: {{ activeOrder.shiprocket_awb }}
                                    <span v-if="activeOrder.shiprocket_courier">• {{ activeOrder.shiprocket_courier }}</span>
                                </p>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="mt-1.5 h-6 text-[11px]"
                                    :disabled="shiprocketBusy"
                                    @click="syncShiprocket(activeOrder.id)"
                                >
                                    Sync Tracking
                                </Button>
                            </div>
                            <div
                                v-else
                                class="mt-2 flex flex-wrap items-center gap-2"
                            >
                                <select
                                    v-if="!activeOrder.state"
                                    v-model="shipState"
                                    aria-label="Delivery state"
                                    class="h-7 w-full min-w-0 rounded-md border bg-background px-2 text-xs"
                                >
                                    <option value="">Select state</option>
                                    <option
                                        v-for="name in states"
                                        :key="name"
                                        :value="name"
                                    >
                                        {{ name }}
                                    </option>
                                </select>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="h-7 text-xs"
                                    :disabled="shiprocketBusy"
                                    @click="pushShiprocket(activeOrder.id)"
                                >
                                    Ship with Shiprocket
                                </Button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b bg-muted/30 uppercase">
                                <tr>
                                    <th class="p-2.5">Item</th>
                                    <th class="p-2.5 text-right">Qty</th>
                                    <th class="p-2.5 text-right">Unit</th>
                                    <th class="p-2.5 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr
                                    v-for="(it, idx) in activeOrder.items_json"
                                    :key="idx"
                                >
                                    <td class="p-2.5">
                                        <p class="font-semibold">
                                            {{ it.title }}
                                        </p>
                                        <p class="text-muted-foreground">
                                            {{ it.variant }}
                                        </p>
                                    </td>
                                    <td class="p-2.5 text-right">
                                        {{ it.qty }}
                                    </td>
                                    <td class="p-2.5 text-right">
                                        {{ formatInr(it.price) }}
                                    </td>
                                    <td class="p-2.5 text-right font-semibold">
                                        {{ formatInr(it.qty * it.price) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="space-y-1 border-t bg-muted/10 p-3 text-xs">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground"
                                    >Subtotal</span
                                >
                                <span>{{
                                    formatInr(activeOrder.subtotal)
                                }}</span>
                            </div>
                            <div
                                v-if="activeOrder.discount_amount > 0"
                                class="flex justify-between text-emerald-700"
                            >
                                <span
                                    >Discount ({{
                                        activeOrder.coupon_code || 'Promo'
                                    }})</span
                                >
                                <span
                                    >-{{
                                        formatInr(activeOrder.discount_amount)
                                    }}</span
                                >
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground"
                                    >Shipping</span
                                >
                                <span>{{
                                    activeOrder.shipping_fee === 0
                                        ? 'FREE'
                                        : formatInr(activeOrder.shipping_fee)
                                }}</span>
                            </div>
                            <div
                                class="flex justify-between border-t pt-1.5 text-sm font-bold"
                            >
                                <span>Grand Total</span>
                                <span>{{
                                    formatInr(activeOrder.total_amount)
                                }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label>Fulfillment Status</Label>
                            <select
                                v-model="modalStatus"
                                class="h-9 w-full rounded-md border bg-background px-3 text-xs font-medium"
                            >
                                <option
                                    v-for="st in statusOptionsFor(modalStatus)"
                                    :key="st"
                                    :value="st"
                                >
                                    {{ st }}
                                </option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <Label>Payment Status</Label>
                            <select
                                v-model="modalPaymentStatus"
                                class="h-9 w-full rounded-md border bg-background px-3 text-xs font-medium"
                            >
                                <option
                                    v-if="
                                        modalPaymentStatus &&
                                        !paymentStatusOptions.includes(
                                            modalPaymentStatus,
                                        )
                                    "
                                    :value="modalPaymentStatus"
                                >
                                    {{ modalPaymentStatus }}
                                </option>
                                <option
                                    v-for="ps in paymentStatusOptions"
                                    :key="ps"
                                    :value="ps"
                                >
                                    {{ ps }}
                                </option>
                            </select>
                        </div>
                        <div class="space-y-1.5 sm:col-span-2">
                            <Label>Order Notes / Tracking Info</Label>
                            <textarea
                                v-model="modalNotes"
                                rows="2"
                                placeholder="Courier tracking #, internal notes..."
                                class="w-full rounded-md border bg-background px-3 py-2 text-xs"
                            />
                        </div>
                    </div>

                    <div
                        v-if="activeOrder.whatsapp_messages?.length"
                        class="space-y-1 rounded-lg border p-3 text-xs"
                    >
                        <p class="font-semibold">WhatsApp messages</p>
                        <p
                            v-for="message in activeOrder.whatsapp_messages"
                            :key="message.id"
                            :class="
                                message.status === 'failed'
                                    ? 'text-destructive'
                                    : 'text-muted-foreground'
                            "
                        >
                            <span class="capitalize">{{
                                message.event.replaceAll('_', ' ')
                            }}</span
                            >: {{ message.status
                            }}<template v-if="message.error">
                                ({{ message.error }})</template
                            >
                        </p>
                    </div>
                </div>

                <DialogFooter class="flex flex-wrap justify-between gap-2">
                    <Button
                        v-if="activeOrder"
                        as="a"
                        :href="invoiceRoute.url(activeOrder.id)"
                        target="_blank"
                        variant="outline"
                    >
                        <FileText class="mr-2 size-4" /> Open / Print Invoice
                    </Button>
                    <div class="flex gap-2">
                        <Button variant="outline" @click="detailOpen = false">
                            Close
                        </Button>
                        <Button @click="saveOrderDetails">
                            Save Changes
                        </Button>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
