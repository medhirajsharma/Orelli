<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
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

defineProps<{
    coupons: CouponRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Coupons', href: couponsRoute() },
        ],
    },
});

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

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Promo Codes & Coupons
                </h1>
                <p class="text-sm text-muted-foreground">
                    Create and toggle storefront cart promo codes checked live
                    at checkout.
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 size-4" /> Create Coupon
            </Button>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Active & Inactive Coupons</CardTitle>
                <CardDescription>
                    Customers enter these in the storefront Slide-Out Cart
                    Drawer.
                </CardDescription>
            </CardHeader>
            <CardContent class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b text-xs text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="py-3 pr-4">Code</th>
                            <th class="py-3 pr-4">Discount</th>
                            <th class="py-3 pr-4">Min Order</th>
                            <th class="py-3 pr-4">Description</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="c in coupons" :key="c.id">
                            <td class="py-3 pr-4 font-mono font-bold">
                                {{ c.code }}
                            </td>
                            <td class="py-3 pr-4 font-semibold">
                                {{ c.discount_percent }}% OFF
                            </td>
                            <td class="py-3 pr-4">
                                {{
                                    c.min_order_amount > 0
                                        ? '₹' + c.min_order_amount
                                        : 'No minimum'
                                }}
                            </td>
                            <td class="py-3 pr-4 text-muted-foreground">
                                {{ c.description || '—' }}
                            </td>
                            <td class="py-3 pr-4">
                                <Badge
                                    :variant="
                                        c.is_active ? 'secondary' : 'outline'
                                    "
                                >
                                    {{ c.is_active ? 'Active' : 'Disabled' }}
                                </Badge>
                            </td>
                            <td class="py-3 text-right">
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
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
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
                        {{ form.processing ? 'Saving...' : 'Save Coupon' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
