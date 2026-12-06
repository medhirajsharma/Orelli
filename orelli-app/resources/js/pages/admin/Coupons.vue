<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, RotateCcw, Search, Trash2 } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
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
import { type PaginatedResponse, visitAdminTable } from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { coupons as couponsRoute } from '@/routes/admin';
import { destroy, store, update } from '@/routes/admin/coupons';

type CouponRow = {
    id: number;
    code: string;
    discount_percent: number;
    min_order_amount: number;
    description: string | null;
    is_active: boolean;
};

type CouponFilters = {
    search: string;
    status: string;
    per_page: number;
};

const props = defineProps<{
    coupons: PaginatedResponse<CouponRow>;
    stats: {
        total: number;
        active: number;
    };
    filters: CouponFilters;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Coupons', href: couponsRoute() },
        ],
    },
});

const filterForm = reactive<CouponFilters>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    per_page: props.filters.per_page ?? 15,
});

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    visitAdminTable(couponsRoute.url(), { ...filterForm, page });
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
    filterForm.per_page = 15;
    applyFilters(1);
}

const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    code: '',
    discount_percent: 10,
    min_order_amount: 0,
    description: '',
    is_active: true,
});

function openCreate(): void {
    editingId.value = null;
    form.reset();
    modalOpen.value = true;
}

function openEdit(c: CouponRow): void {
    editingId.value = c.id;
    form.code = c.code;
    form.discount_percent = c.discount_percent;
    form.min_order_amount = c.min_order_amount;
    form.description = c.description ?? '';
    form.is_active = c.is_active;
    modalOpen.value = true;
}

function quickToggleActive(c: CouponRow): void {
    router.put(
        update.url(c.id),
        {
            code: c.code,
            discount_percent: c.discount_percent,
            min_order_amount: c.min_order_amount,
            description: c.description ?? '',
            is_active: !c.is_active,
        },
        { preserveScroll: true },
    );
}

function submitForm(): void {
    if (editingId.value) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

function removeCoupon(c: CouponRow): void {
    if (!confirm(`Delete coupon "${c.code}"?`)) {
        return;
    }
    router.delete(destroy.url(c.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Coupons Manager" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Promo Codes &amp; Coupons ({{ stats.active }} active /
                    {{ stats.total }} total)
                </h1>
                <p class="text-xs text-muted-foreground">
                    Search, filter, and toggle storefront promo codes checked
                    live at checkout.
                </p>
            </div>
            <Button size="sm" @click="openCreate">
                <Plus class="mr-1.5 size-4" /> Create Coupon
            </Button>
        </div>

        <Card>
            <CardContent class="flex flex-wrap items-center gap-2.5 p-3">
                <div class="relative min-w-[240px] flex-1">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                    />
                    <Input
                        v-model="filterForm.search"
                        placeholder="Search coupon code or description..."
                        class="pl-9"
                    />
                </div>
                <select
                    v-model="filterForm.status"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="disabled">Disabled Only</option>
                </select>
                <Button size="sm" variant="ghost" @click="resetFilters">
                    <RotateCcw class="mr-1.5 size-3.5" /> Reset
                </Button>
            </CardContent>
        </Card>

        <Card>
            <CardHeader class="px-4 py-3">
                <CardTitle class="text-base">Promo Codes</CardTitle>
                <CardDescription class="text-xs">
                    Customers enter these in the storefront Slide-Out Cart
                    Drawer.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-3 px-4 pb-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-3 py-3">Code</th>
                                <th class="px-3 py-3">Discount</th>
                                <th class="px-3 py-3">Min Order</th>
                                <th class="px-3 py-3">Description</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="coupons.data.length === 0">
                                <td
                                    colspan="6"
                                    class="py-10 text-center text-sm text-muted-foreground"
                                >
                                    No coupons matched this filter.
                                </td>
                            </tr>
                            <tr
                                v-for="c in coupons.data"
                                :key="c.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-3 py-3 font-mono font-bold">
                                    {{ c.code }}
                                </td>
                                <td class="px-3 py-3 font-semibold">
                                    {{ c.discount_percent }}% OFF
                                </td>
                                <td class="px-3 py-3">
                                    {{
                                        c.min_order_amount > 0
                                            ? '₹' + c.min_order_amount
                                            : 'No minimum'
                                    }}
                                </td>
                                <td class="px-3 py-3 text-muted-foreground">
                                    {{ c.description || '—' }}
                                </td>
                                <td class="px-3 py-3">
                                    <Button
                                        size="sm"
                                        :variant="
                                            c.is_active
                                                ? 'secondary'
                                                : 'outline'
                                        "
                                        @click="quickToggleActive(c)"
                                    >
                                        {{
                                            c.is_active ? 'Active' : 'Disabled'
                                        }}
                                    </Button>
                                </td>
                                <td
                                    class="px-3 py-3 text-right whitespace-nowrap"
                                >
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        @click="openEdit(c)"
                                    >
                                        <Edit class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        @click="removeCoupon(c)"
                                    >
                                        <Trash2
                                            class="size-4 text-destructive"
                                        />
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationBar
                    :meta="coupons"
                    label="coupons"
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

        <Dialog v-model:open="modalOpen">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId ? 'Edit Coupon' : 'Create Coupon'
                    }}</DialogTitle>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <div class="space-y-1.5">
                        <Label>Coupon Code</Label>
                        <Input
                            v-model="form.code"
                            placeholder="WELCOME10"
                            class="uppercase"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label>Discount (%)</Label>
                            <Input
                                v-model.number="form.discount_percent"
                                type="number"
                                min="1"
                                max="90"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Min Order (INR)</Label>
                            <Input
                                v-model.number="form.min_order_amount"
                                type="number"
                                min="0"
                            />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Description</Label>
                        <Input
                            v-model="form.description"
                            placeholder="10% OFF first box"
                        />
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <Checkbox
                            :model-value="form.is_active"
                            @update:model-value="
                                (v) => (form.is_active = Boolean(v))
                            "
                        />
                        Coupon Active
                    </label>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="modalOpen = false">
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" @click="submitForm">
                        Save Coupon
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
