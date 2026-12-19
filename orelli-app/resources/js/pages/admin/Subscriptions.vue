<script setup lang="ts">
import { toast } from 'vue-sonner';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    Download,
    Edit,
    RotateCcw,
    Search,
    SkipForward,
    Truck,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import PaginationBar from '@/components/admin/PaginationBar.vue';
import FormErrors from '@/components/admin/FormErrors.vue';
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
    formatInr,
    type PaginatedResponse,
    visitAdminTable,
} from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { subscriptions as subscriptionsRoute } from '@/routes/admin';
import {
    bulkStatus as bulkStatusRoute,
    dispatch as dispatchCycleRoute,
    exportMethod as exportSubsRoute,
    skip as skipCycleRoute,
    update as updateSubRoute,
} from '@/routes/admin/subscriptions';

type SubRow = {
    id: number;
    subscription_key: string;
    source_order_number: string | null;
    customer_name: string;
    customer_phone: string;
    customer_email: string | null;
    shipping_address: string;
    city: string;
    state: string | null;
    pincode: string;
    title: string;
    variant: string;
    color: string;
    qty: number;
    unit_price: number;
    line_total: number;
    frequency: string;
    interval_days: number;
    status: 'Active' | 'Paused' | 'Cancelled';
    started_at: string;
    started_label: string;
    last_dispatched_at: string | null;
    next_dispatch_date: string;
    next_dispatch_label: string;
    days_until_next: number;
    upcoming_dates: string[];
    total_dispatches: number;
    notes: string | null;
};

type SubFilters = {
    search: string;
    queue: string;
    status: string;
    frequency: string;
    date_from: string;
    date_to: string;
    sort: string;
    per_page: number;
};

type SubStats = {
    total: number;
    active_count: number;
    due_today: number;
    due_7_days: number;
    paused_count: number;
    cancelled_count: number;
    active_value: number;
};

const props = defineProps<{
    subscriptions: PaginatedResponse<SubRow>;
    stats: SubStats;
    /** Server normalises to labels; tolerate legacy {label, days} objects too. */
    frequencies: Array<string | { label?: string; days?: number }>;
    states: string[];
    filters: SubFilters;
}>();

const frequencyLabels = computed<string[]>(() =>
    [
        ...new Set(
            (props.frequencies ?? [])
                .map((f) => (typeof f === 'string' ? f : (f?.label ?? '')))
                .map((f) => f.trim())
                .filter((f) => f !== ''),
        ),
    ],
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Dispatch Schedule', href: subscriptionsRoute() },
        ],
    },
});

const filterForm = reactive<SubFilters>({
    search: props.filters.search ?? '',
    queue: props.filters.queue ?? 'all',
    status: props.filters.status ?? 'all',
    frequency: props.filters.frequency ?? 'all',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    sort: props.filters.sort ?? 'next_dispatch',
    per_page: props.filters.per_page ?? 15,
});

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    // Selection only makes sense for the rows currently shown.
    selectedIds.value = [];
    visitAdminTable(subscriptionsRoute.url(), { ...filterForm, page });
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

function setQueue(q: string): void {
    filterForm.queue = q;
    applyFilters(1);
}

function resetFilters(): void {
    filterForm.search = '';
    filterForm.queue = 'all';
    filterForm.status = 'all';
    filterForm.frequency = 'all';
    filterForm.date_from = '';
    filterForm.date_to = '';
    filterForm.sort = 'next_dispatch';
    filterForm.per_page = 15;
    applyFilters(1);
}

const exportUrl = computed(() =>
    exportSubsRoute.url({
        query: cleanQueryParams({
            search: filterForm.search,
            queue: filterForm.queue,
            status: filterForm.status,
            frequency: filterForm.frequency,
            date_from: filterForm.date_from,
            date_to: filterForm.date_to,
        }),
    }),
);

// Selection & Bulk Actions
const selectedIds = ref<number[]>([]);
const bulkTargetStatus = ref<'Active' | 'Paused' | 'Cancelled'>('Paused');

const allOnPageSelected = computed(
    () =>
        props.subscriptions.data.length > 0 &&
        props.subscriptions.data.every((s) => selectedIds.value.includes(s.id)),
);

function toggleAll(checked: boolean): void {
    selectedIds.value = checked
        ? props.subscriptions.data.map((s) => s.id)
        : [];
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

function dispatchNow(sub: SubRow): void {
    if (
        !confirm(
            `Create refill dispatch order for ${sub.customer_name} (${sub.qty} × ${sub.title}) and advance schedule by ${sub.interval_days} days?`,
        )
    ) {
        return;
    }
    router.post(dispatchCycleRoute.url(sub.id), {}, { preserveScroll: true });
}

function skipNext(sub: SubRow): void {
    router.patch(skipCycleRoute.url(sub.id), {}, { preserveScroll: true });
}

// Edit Modal
const editOpen = ref(false);
const editingSub = ref<SubRow | null>(null);
const editForm = useForm({
    status: 'Active' as 'Active' | 'Paused' | 'Cancelled',
    frequency: 'Every 4 weeks (Most Popular)',
    next_dispatch_date: '',
    shipping_address: '',
    city: '',
    state: '',
    pincode: '',
    notes: '',
});

function openEdit(sub: SubRow): void {
    editForm.clearErrors();
    editingSub.value = sub;
    editForm.status = sub.status;
    editForm.frequency = sub.frequency;
    editForm.next_dispatch_date = sub.next_dispatch_date;
    editForm.shipping_address = sub.shipping_address;
    editForm.city = sub.city;
    editForm.state = sub.state ?? '';
    editForm.pincode = sub.pincode;
    editForm.notes = sub.notes ?? '';
    editOpen.value = true;
}

function saveEdit(): void {
    if (!editingSub.value) {
        return;
    }
    editForm.patch(updateSubRoute.url(editingSub.value.id), {
        preserveScroll: true,
        onError: toastFirstError,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function dueBadgeText(sub: SubRow): string {
    if (sub.status === 'Cancelled') {
        return 'Cancelled';
    }
    if (sub.status === 'Paused') {
        return 'Paused';
    }
    if (sub.days_until_next < 0) {
        return `Overdue ${Math.abs(sub.days_until_next)}d`;
    }
    if (sub.days_until_next === 0) {
        return 'Due Today';
    }
    if (sub.days_until_next === 1) {
        return 'Tomorrow';
    }
    return `In ${sub.days_until_next} days`;
}

function dueBadgeClass(sub: SubRow): string {
    if (sub.status !== 'Active') {
        return 'bg-muted text-muted-foreground';
    }
    if (sub.days_until_next <= 0) {
        return 'bg-rose-600 text-white';
    }
    if (sub.days_until_next <= 7) {
        return 'bg-amber-500 text-black';
    }
    return 'bg-emerald-600/15 text-emerald-700';
}
function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Please fix the highlighted errors and try again.');
}
</script>

<template>
    <Head title="Subscriptions & Dispatch Schedule" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <!-- Header -->
        <div
            class="flex flex-col justify-between gap-2.5 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1
                    class="flex items-center gap-2 text-xl font-bold tracking-tight"
                >
                    <CalendarClock class="size-5" />
                    Subscriptions &amp; Dispatch Schedule
                </h1>
                <p class="text-xs text-muted-foreground">
                    Daily packing calendar, due dispatches, cycle skips &amp;
                    1-click refill orders.
                </p>
            </div>
            <Button size="sm" as="a" :href="exportUrl" variant="outline">
                <Download class="mr-1.5 size-3.5" /> Export Packing CSV
            </Button>
        </div>

        <!-- KPI Strip -->
        <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
            <Card
                class="cursor-pointer gap-0.5 px-3.5 py-2.5 transition hover:border-primary"
                @click="setQueue('due_today')"
            >
                <p class="text-[11px] font-medium text-muted-foreground">
                    Due Today / Overdue
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold text-rose-600">
                    {{ stats.due_today.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">Pack &amp; ship</p>
            </Card>
            <Card
                class="cursor-pointer gap-0.5 px-3.5 py-2.5 transition hover:border-primary"
                @click="setQueue('next_7_days')"
            >
                <p class="text-[11px] font-medium text-muted-foreground">
                    Due Next 7 Days
                </p>
                <p
                    class="mt-0.5 text-xl leading-tight font-bold text-amber-600"
                >
                    {{ stats.due_7_days.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">7-day forecast</p>
            </Card>
            <Card
                class="cursor-pointer gap-0.5 px-3.5 py-2.5 transition hover:border-primary"
                @click="setQueue('all')"
            >
                <p class="text-[11px] font-medium text-muted-foreground">
                    Active Plans
                </p>
                <p
                    class="mt-0.5 text-xl leading-tight font-bold text-emerald-600"
                >
                    {{ stats.active_count.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">
                    {{ formatInr(stats.active_value) }} / cycle
                </p>
            </Card>
            <Card
                class="cursor-pointer gap-0.5 px-3.5 py-2.5 transition hover:border-primary"
                @click="setQueue('paused')"
            >
                <p class="text-[11px] font-medium text-muted-foreground">
                    Paused
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.paused_count.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">On hold</p>
            </Card>
            <Card
                class="cursor-pointer gap-0.5 px-3.5 py-2.5 transition hover:border-primary"
                @click="setQueue('cancelled')"
            >
                <p class="text-[11px] font-medium text-muted-foreground">
                    Cancelled
                </p>
                <p
                    class="mt-0.5 text-xl leading-tight font-bold text-muted-foreground"
                >
                    {{ stats.cancelled_count.toLocaleString('en-IN') }}
                </p>
                <p class="text-[10px] text-muted-foreground">Stopped</p>
            </Card>
        </div>

        <!-- Queue Tabs -->
        <div class="flex flex-wrap gap-1.5">
            <Button
                size="sm"
                :variant="filterForm.queue === 'all' ? 'default' : 'outline'"
                @click="setQueue('all')"
            >
                All Plans ({{ stats.total }})
            </Button>
            <Button
                size="sm"
                :variant="
                    filterForm.queue === 'due_today' ? 'default' : 'outline'
                "
                @click="setQueue('due_today')"
            >
                Due Today &amp; Overdue ({{ stats.due_today }})
            </Button>
            <Button
                size="sm"
                :variant="
                    filterForm.queue === 'next_7_days' ? 'default' : 'outline'
                "
                @click="setQueue('next_7_days')"
            >
                Next 7 Days ({{ stats.due_7_days }})
            </Button>
            <Button
                size="sm"
                :variant="
                    filterForm.queue === 'next_30_days' ? 'default' : 'outline'
                "
                @click="setQueue('next_30_days')"
            >
                Next 30 Days
            </Button>
            <Button
                size="sm"
                :variant="filterForm.queue === 'paused' ? 'default' : 'outline'"
                @click="setQueue('paused')"
            >
                Paused ({{ stats.paused_count }})
            </Button>
            <Button
                size="sm"
                :variant="
                    filterForm.queue === 'cancelled' ? 'default' : 'outline'
                "
                @click="setQueue('cancelled')"
            >
                Cancelled ({{ stats.cancelled_count }})
            </Button>
        </div>

        <!-- Filter Toolbar -->
        <Card>
            <CardContent class="space-y-2.5">
                <div class="grid gap-3 md:grid-cols-12">
                    <div class="relative md:col-span-4">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="filterForm.search"
                            placeholder="Search customer, phone, city, blend, order #..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        v-model="filterForm.status"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                        @change="applyFilters(1)"
                    >
                        <option value="all">All Statuses</option>
                        <option value="Active">Active</option>
                        <option value="Paused">Paused</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                    <select
                        v-model="filterForm.frequency"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-3"
                        @change="applyFilters(1)"
                    >
                        <option value="all">All Frequencies</option>
                        <option v-for="f in frequencyLabels" :key="f" :value="f">
                            {{ f }}
                        </option>
                    </select>
                    <select
                        v-model="filterForm.sort"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-3"
                        @change="applyFilters(1)"
                    >
                        <option value="next_dispatch">
                            Sort: Next Dispatch Earliest
                        </option>
                        <option value="value_desc">Sort: Highest Value</option>
                        <option value="newest">Sort: Newest Started</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-medium text-muted-foreground"
                            >Next dispatch date:</span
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
                            <option value="Active">Resume (Active)</option>
                            <option value="Paused">Pause</option>
                            <option value="Cancelled">Cancel</option>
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
            <CardHeader class="pb-3">
                <CardTitle>Dispatch Queue</CardTitle>
                <CardDescription>
                    Sorted by earliest upcoming dispatch date so your
                    fulfillment team always knows what to roast, pack, and ship
                    next.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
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
                                            (v) => toggleAll(Boolean(v))
                                        "
                                    />
                                </th>
                                <th class="px-3 py-3">
                                    Next Dispatch &amp; Schedule
                                </th>
                                <th class="px-3 py-3">
                                    Customer &amp; Address
                                </th>
                                <th class="px-3 py-3">What to Pack</th>
                                <th class="px-3 py-3">Cadence &amp; History</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">
                                    Dispatch / Manage
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="subscriptions.data.length === 0">
                                <td
                                    colspan="7"
                                    class="py-12 text-center text-sm text-muted-foreground"
                                >
                                    No subscription dispatches matched your
                                    current filter.
                                </td>
                            </tr>
                            <tr
                                v-for="sub in subscriptions.data"
                                :key="sub.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-3 py-3 align-top">
                                    <Checkbox
                                        :model-value="
                                            selectedIds.includes(sub.id)
                                        "
                                        @update:model-value="
                                            (v) => toggleOne(sub.id, Boolean(v))
                                        "
                                    />
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            class="font-bold whitespace-nowrap"
                                            >{{ sub.next_dispatch_label }}</span
                                        >
                                        <span
                                            class="rounded-full px-2 py-0.5 text-[10px] font-bold whitespace-nowrap"
                                            :class="dueBadgeClass(sub)"
                                        >
                                            {{ dueBadgeText(sub) }}
                                        </span>
                                    </div>
                                    <p
                                        v-if="sub.upcoming_dates.length > 1"
                                        class="mt-1 text-[11px] text-muted-foreground"
                                    >
                                        Next:
                                        {{
                                            sub.upcoming_dates
                                                .slice(1, 3)
                                                .join(', ')
                                        }}
                                    </p>
                                </td>
                                <td class="max-w-xs px-3 py-3 align-top">
                                    <p class="font-semibold">
                                        {{ sub.customer_name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ sub.customer_phone }}
                                    </p>
                                    <p
                                        class="mt-0.5 line-clamp-2 text-[11px] text-muted-foreground"
                                    >
                                        {{ sub.shipping_address }},
                                        {{ sub.city
                                        }}{{ sub.state ? `, ${sub.state}` : '' }}
                                        - {{ sub.pincode }}
                                    </p>
                                </td>
                                <td class="max-w-xs px-3 py-3 align-top">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="size-3 shrink-0 rounded-full border"
                                            :style="{
                                                backgroundColor: sub.color,
                                            }"
                                        />
                                        <span class="font-semibold">{{
                                            sub.title
                                        }}</span>
                                    </div>
                                    <p
                                        class="mt-0.5 line-clamp-1 text-xs text-muted-foreground"
                                    >
                                        {{ sub.variant }}
                                    </p>
                                    <p class="mt-0.5 text-xs font-bold">
                                        Qty {{ sub.qty }} &times;
                                        {{ formatInr(sub.unit_price) }} =
                                        {{ formatInr(sub.line_total) }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 align-top text-xs">
                                    <p class="font-semibold">
                                        {{ sub.frequency }}
                                    </p>
                                    <p class="text-muted-foreground">
                                        Every {{ sub.interval_days }} days
                                        &middot; Cycles sent:
                                        <strong>{{
                                            sub.total_dispatches
                                        }}</strong>
                                    </p>
                                    <p
                                        v-if="sub.source_order_number"
                                        class="font-mono text-[10px] text-muted-foreground"
                                    >
                                        Orig: #{{ sub.source_order_number }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <Badge
                                        :variant="
                                            sub.status === 'Active'
                                                ? 'default'
                                                : sub.status === 'Paused'
                                                  ? 'secondary'
                                                  : 'outline'
                                        "
                                    >
                                        {{ sub.status }}
                                    </Badge>
                                </td>
                                <td
                                    class="px-3 py-3 text-right align-top whitespace-nowrap"
                                >
                                    <div
                                        class="inline-flex flex-wrap justify-end gap-1"
                                    >
                                        <Button
                                            v-if="sub.status !== 'Cancelled'"
                                            size="sm"
                                            variant="default"
                                            title="Create Refill Dispatch Order & Schedule Next"
                                            @click="dispatchNow(sub)"
                                        >
                                            <Truck class="mr-1 size-3.5" />
                                            Dispatch
                                        </Button>
                                        <Button
                                            v-if="sub.status !== 'Cancelled'"
                                            size="sm"
                                            variant="outline"
                                            title="Skip This Cycle"
                                            @click="skipNext(sub)"
                                        >
                                            <SkipForward class="size-3.5" />
                                        </Button>
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            title="Edit Schedule / Status / Address"
                                            @click="openEdit(sub)"
                                        >
                                            <Edit class="size-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationBar
                    :meta="subscriptions"
                    label="subscriptions"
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

        <!-- Edit Schedule Modal -->
        <Dialog v-model:open="editOpen">
            <DialogContent class="max-w-lg">
                <DialogHeader v-if="editingSub">
                    <DialogTitle>
                        Edit Dispatch Plan &middot;
                        {{ editingSub.customer_name }}
                    </DialogTitle>
                </DialogHeader>

                <div v-if="editingSub" class="space-y-3 text-xs">
                    <div class="space-y-1 rounded-lg border bg-muted/20 p-3">
                        <p class="text-sm font-bold">
                            {{ editingSub.qty }} &times; {{ editingSub.title }}
                        </p>
                        <p class="text-muted-foreground">
                            {{ editingSub.variant }}
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <Label>Plan Status</Label>
                            <select
                                v-model="editForm.status"
                                class="h-9 w-full rounded-md border bg-background px-3 text-xs font-medium"
                            >
                                <option value="Active">Active</option>
                                <option value="Paused">Paused</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <Label>Next Dispatch Date</Label>
                            <Input
                                v-model="editForm.next_dispatch_date"
                                type="date"
                                class="h-9 text-xs"
                            />
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <Label>Delivery Frequency</Label>
                            <select
                                v-model="editForm.frequency"
                                class="h-9 w-full rounded-md border bg-background px-3 text-xs font-medium"
                            >
                                <option
                                    v-for="f in frequencyLabels"
                                    :key="f"
                                    :value="f"
                                >
                                    {{ f }}
                                </option>
                            </select>
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <Label>Shipping Address</Label>
                            <textarea
                                v-model="editForm.shipping_address"
                                rows="2"
                                class="w-full rounded-md border bg-background px-3 py-2 text-xs"
                            />
                        </div>
                        <div class="space-y-1">
                            <Label>City</Label>
                            <Input
                                v-model="editForm.city"
                                class="h-9 text-xs"
                            />
                        </div>
                        <div class="space-y-1">
                            <Label>Pincode</Label>
                            <Input
                                v-model="editForm.pincode"
                                class="h-9 text-xs"
                            />
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <Label for="sub-state">State</Label>
                            <select
                                id="sub-state"
                                v-model="editForm.state"
                                class="h-9 w-full rounded-md border bg-background px-3 text-xs"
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
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <Label>Dispatch / Roasting Notes</Label>
                            <Input
                                v-model="editForm.notes"
                                placeholder="Internal packing instructions..."
                                class="h-9 text-xs"
                            />
                        </div>
                    </div>
                </div>

                <FormErrors :errors="editForm.errors" class="mb-2" />
                <DialogFooter>
                    <Button variant="outline" @click="editOpen = false">
                        Cancel
                    </Button>
                    <Button :disabled="editForm.processing" @click="saveEdit">
                        Save Schedule
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
