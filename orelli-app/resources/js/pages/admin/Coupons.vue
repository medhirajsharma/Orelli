<script setup lang="ts">
import { toast } from 'vue-sonner';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, RotateCcw, Search, Trash2 } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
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
import { type PaginatedResponse, visitAdminTable } from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { coupons as couponsRoute } from '@/routes/admin';
import { destroy, store, update } from '@/routes/admin/coupons';

type CouponRow = {
    id: number;
    code: string;
    discount_type: 'percent' | 'fixed';
    discount_percent: number;
    max_discount_amount: number | null;
    min_order_amount: number;
    usage_limit: number | null;
    used_count: number;
    expires_at: string | null;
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
    discount_type: 'percent' as 'percent' | 'fixed',
    discount_percent: 10,
    max_discount_amount: null as number | null,
    min_order_amount: 0,
    usage_limit: null as number | null,
    expires_at: '',
    description: '',
    is_active: true,
});

function openCreate(): void {
    form.clearErrors();
    editingId.value = null;
    form.reset();
    form.discount_type = 'percent';
    form.max_discount_amount = null;
    form.usage_limit = null;
    form.expires_at = '';
    modalOpen.value = true;
}

function openEdit(c: CouponRow): void {
    form.clearErrors();
    editingId.value = c.id;
    form.code = c.code;
    form.discount_type = c.discount_type || 'percent';
    form.discount_percent = c.discount_percent;
    form.max_discount_amount = c.max_discount_amount;
    form.min_order_amount = c.min_order_amount;
    form.usage_limit = c.usage_limit;
    form.expires_at = c.expires_at ? c.expires_at.slice(0, 10) : '';
    form.description = c.description ?? '';
    form.is_active = c.is_active;
    modalOpen.value = true;
}

function quickToggleActive(c: CouponRow): void {
    router.put(
        update.url(c.id),
        {
            code: c.code,
            discount_type: c.discount_type || 'percent',
            discount_percent: c.discount_percent,
            max_discount_amount: c.max_discount_amount,
            min_order_amount: c.min_order_amount,
            usage_limit: c.usage_limit,
            expires_at: c.expires_at ? c.expires_at.slice(0, 10) : null,
            description: c.description ?? '',
            is_active: !c.is_active,
        },
        { preserveScroll: true, onError: toastFirstError },
    );
}

function submitForm(): void {
    if (editingId.value) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onError: toastFirstError,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
            onError: toastFirstError,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

const deleteTarget = ref<CouponRow | null>(null);

function removeCoupon(c: CouponRow): void {
    deleteTarget.value = c;
}

function confirmDeleteCoupon(): void {
    if (!deleteTarget.value) {
        return;
    }
    router.delete(destroy.url(deleteTarget.value.id), { preserveScroll: true });
    deleteTarget.value = null;
}
function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Please fix the highlighted errors and try again.');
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
            <CardContent class="flex flex-wrap items-center gap-2.5">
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
            <CardHeader>
                <CardTitle class="text-base">Promo Codes</CardTitle>
                <CardDescription class="text-xs">
                    Customers enter these in the storefront Slide-Out Cart
                    Drawer.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-3">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-3 py-3">Code</th>
                                <th class="px-3 py-3">Discount</th>
                                <th class="px-3 py-3">Min Order</th>
                                <th class="px-3 py-3">Usage</th>
                                <th class="px-3 py-3">Expires</th>
                                <th class="px-3 py-3">Description</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="coupons.data.length === 0">
                                <td
                                    colspan="8"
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
                                    <span v-if="c.discount_type === 'fixed'">
                                        ₹{{ c.discount_percent }} OFF
                                    </span>
                                    <span v-else>
                                        {{ c.discount_percent }}% OFF
                                        <span
                                            v-if="c.max_discount_amount"
                                            class="block text-xs font-normal text-muted-foreground"
                                        >
                                            up to ₹{{ c.max_discount_amount }}
                                        </span>
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    {{
                                        c.min_order_amount > 0
                                            ? '₹' + c.min_order_amount
                                            : 'No minimum'
                                    }}
                                </td>
                                <td class="px-3 py-3 text-xs text-muted-foreground">
                                    {{ c.used_count }}
                                    {{ c.usage_limit ? '/ ' + c.usage_limit : '/ ∞' }}
                                </td>
                                <td class="px-3 py-3 text-xs text-muted-foreground">
                                    {{
                                        c.expires_at
                                            ? new Date(c.expires_at).toLocaleDateString('en-IN')
                                            : 'Never'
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
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label>Coupon Code</Label>
                            <Input
                                v-model="form.code"
                                placeholder="WELCOME10"
                                class="uppercase"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Discount Type</Label>
                            <select
                                v-model="form.discount_type"
                                class="h-9 w-full rounded-md border bg-background px-3 text-sm"
                            >
                                <option value="percent">Percentage (%)</option>
                                <option value="fixed">Flat Amount (₹)</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label>{{
                                form.discount_type === 'fixed'
                                    ? 'Discount Amount (₹)'
                                    : 'Discount (%)'
                            }}</Label>
                            <Input
                                v-model.number="form.discount_percent"
                                type="number"
                                min="1"
                                :max="form.discount_type === 'fixed' ? 50000 : 90"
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
                    <div class="grid grid-cols-2 gap-3">
                        <div
                            v-if="form.discount_type === 'percent'"
                            class="space-y-1.5"
                        >
                            <Label>Max Discount Cap (₹)</Label>
                            <Input
                                :model-value="form.max_discount_amount ?? ''"
                                type="number"
                                min="0"
                                placeholder="Optional (e.g. 200)"
                                @update:model-value="
                                    (v) =>
                                        (form.max_discount_amount =
                                            v === '' || v === null
                                                ? null
                                                : Number(v))
                                "
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Usage Limit</Label>
                            <Input
                                :model-value="form.usage_limit ?? ''"
                                type="number"
                                min="1"
                                placeholder="Unlimited"
                                @update:model-value="
                                    (v) =>
                                        (form.usage_limit =
                                            v === '' || v === null
                                                ? null
                                                : Number(v))
                                "
                            />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label>Expiry Date</Label>
                            <Input
                                v-model="form.expires_at"
                                type="date"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Description</Label>
                            <Input
                                v-model="form.description"
                                placeholder="10% OFF first box"
                            />
                        </div>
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

                <FormErrors :errors="form.errors" class="mb-2" />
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

        <ConfirmDialog
            :open="deleteTarget !== null"
            title="Delete Coupon"
            :description="`Are you sure you want to delete coupon &quot;${deleteTarget?.code ?? ''}&quot;?`"
            confirm-text="Delete"
            @update:open="(v) => { if (!v) deleteTarget = null; }"
            @confirm="confirmDeleteCoupon"
        />
    </div>
</template>
