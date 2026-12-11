<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    MessageCircle,
    RotateCcw,
    Search,
    ShoppingCart,
    Ticket,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import PaginationBar from '@/components/admin/PaginationBar.vue';
import type { PaginatedResponse } from '@/lib/adminTable';
import { visitAdminTable } from '@/lib/adminTable';
import { abandonedCarts as abandonedCartsRoute } from '@/routes/admin';

interface CartItem {
    title?: string;
    variant?: string;
    price?: number;
    qty?: number;
    isSub?: boolean;
}

interface ActiveCartRow {
    id: number;
    name: string;
    phone: string;
    email: string | null;
    city: string | null;
    items: CartItem[];
    total_qty: number;
    total_amount: number;
    updated_at: string | null;
}

interface CouponRow {
    id: number;
    code: string;
    discount_type: 'percent' | 'fixed' | string | null;
    discount_percent: number;
    max_discount_amount: number | null;
    min_order_amount: number;
}

const props = defineProps<{
    carts: PaginatedResponse<ActiveCartRow>;
    stats: {
        active_carts: number;
        total_value: number;
        total_items: number;
    };
    coupons: CouponRow[];
    filters: {
        search: string;
        per_page?: number;
    };
}>();

const searchInput = ref(props.filters.search ?? '');
const selectedCouponCode = ref(props.coupons[0]?.code ?? '');

let debounceTimer: ReturnType<typeof setTimeout> | null = null;
watch(searchInput, (val) => {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get(
            abandonedCartsRoute().url,
            { search: val || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 300);
});

function goToPage(page: number): void {
    visitAdminTable(abandonedCartsRoute().url, {
        search: searchInput.value,
        per_page: props.filters.per_page,
        page,
    });
}

function changePerPage(perPage: number): void {
    visitAdminTable(abandonedCartsRoute().url, {
        search: searchInput.value,
        per_page: perPage,
    });
}

function couponOfferLabel(c: CouponRow): string {
    if (c.discount_type === 'fixed') {
        return `${formatInr(c.discount_percent)} OFF`;
    }
    const cap =
        c.max_discount_amount && c.max_discount_amount > 0
            ? ` (up to ${formatInr(c.max_discount_amount)})`
            : '';
    return `${c.discount_percent}% OFF${cap}`;
}

function resetSearch(): void {
    searchInput.value = '';
}

function formatInr(amount: number): string {
    return '₹' + Number(amount || 0).toLocaleString('en-IN');
}

function formatDate(iso: string | null): string {
    if (!iso) return '—';
    return new Date(iso).toLocaleString('en-IN', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function buildWhatsAppUrl(cart: ActiveCartRow): string {
    const cleanPhone = String(cart.phone || '').replace(/\D/g, '');
    const waPhone = cleanPhone.length === 10 ? `91${cleanPhone}` : cleanPhone;
    const coupon = props.coupons.find(
        (c) => c.code === selectedCouponCode.value,
    );
    const itemsText = cart.items
        .map((it) => `${it.qty ?? 1}x ${it.title ?? 'Orelli Blend'}`)
        .join(', ');
    const offerText = coupon
        ? `Use code *${coupon.code}* for *${couponOfferLabel(coupon)}* on your order!`
        : `Complete your checkout now!`;

    const msg = `Hi ${cart.name}, your Orelli Coffee capsules (${itemsText} - ${formatInr(cart.total_amount)}) are waiting in your cart. ${offerText} Shop here: https://orellicoffee.com`;
    return `https://wa.me/${waPhone}?text=${encodeURIComponent(msg)}`;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Active Carts', href: '/admin/abandoned-carts' },
        ],
    },
});
</script>

<template>
    <Head title="Active & Abandoned Carts" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
            <div
                class="flex flex-col justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
            >
                <div>
                    <h1
                        class="flex items-center gap-2 text-xl font-bold tracking-tight"
                    >
                        <ShoppingCart class="size-5" />
                        Active &amp; Abandoned Carts
                    </h1>
                    <p class="text-xs text-muted-foreground">
                        Logged-in customers with items in cart — send 1-click
                        WhatsApp coupon offers.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Ticket class="size-4 text-muted-foreground" />
                    <select
                        v-model="selectedCouponCode"
                        class="h-8 rounded-md border bg-background px-2.5 text-xs font-semibold"
                    >
                        <option
                            v-for="c in coupons"
                            :key="c.id"
                            :value="c.code"
                        >
                            {{ c.code }} ({{ couponOfferLabel(c) }})
                        </option>
                    </select>
                </div>
            </div>

            <div class="grid gap-2.5 sm:grid-cols-3">
                <Card class="gap-0.5 px-3.5 py-2.5">
                    <p class="text-[11px] font-medium text-muted-foreground">
                        Active Customer Carts
                    </p>
                    <p class="mt-0.5 text-xl leading-tight font-bold">
                        {{ stats.active_carts }}
                    </p>
                </Card>
                <Card class="gap-0.5 px-3.5 py-2.5">
                    <p class="text-[11px] font-medium text-muted-foreground">
                        Potential Revenue
                    </p>
                    <p
                        class="mt-0.5 text-xl leading-tight font-bold text-emerald-600"
                    >
                        {{ formatInr(stats.total_value) }}
                    </p>
                </Card>
                <Card class="gap-0.5 px-3.5 py-2.5">
                    <p class="text-[11px] font-medium text-muted-foreground">
                        Total Packs in Carts
                    </p>
                    <p class="mt-0.5 text-xl leading-tight font-bold">
                        {{ stats.total_items }}
                    </p>
                </Card>
            </div>

            <Card>
                <CardContent class="flex flex-wrap items-center gap-2.5">
                    <div class="relative min-w-[240px] flex-1">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="searchInput"
                            placeholder="Search customer name, phone, email, or city..."
                            class="pl-9"
                        />
                    </div>
                    <Button size="sm" variant="ghost" @click="resetSearch">
                        <RotateCcw class="mr-1.5 size-3.5" /> Reset
                    </Button>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Cart Items</th>
                                <th class="px-3 py-2.5">Value</th>
                                <th class="px-3 py-2.5">Last Updated</th>
                                <th class="px-3 py-2.5 text-right">
                                    Send Offer
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="carts.data.length === 0">
                                <td
                                    colspan="5"
                                    class="py-8 text-center text-sm text-muted-foreground"
                                >
                                    No active logged-in customer carts found.
                                </td>
                            </tr>
                            <tr
                                v-for="cart in carts.data"
                                :key="cart.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-3 py-2.5">
                                    <p class="font-semibold">{{ cart.name }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        +91 {{ cart.phone }}
                                        <span v-if="cart.city">
                                            &middot; {{ cart.city }}
                                        </span>
                                    </p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex flex-wrap gap-1">
                                        <Badge
                                            v-for="(it, idx) in cart.items"
                                            :key="idx"
                                            variant="secondary"
                                            class="text-[11px]"
                                        >
                                            {{ it.qty ?? 1 }}&times;
                                            {{ it.title ?? 'Blend' }}
                                        </Badge>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 font-bold">
                                    {{ formatInr(cart.total_amount) }}
                                </td>
                                <td
                                    class="px-3 py-2.5 text-xs text-muted-foreground"
                                >
                                    {{ formatDate(cart.updated_at) }}
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        as="a"
                                        :href="buildWhatsAppUrl(cart)"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <MessageCircle
                                            class="mr-1.5 size-3.5 text-emerald-600"
                                        />
                                        Send {{ selectedCouponCode || 'Reminder' }}
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <PaginationBar
                        v-if="carts.total > 0"
                        :meta="carts"
                        label="carts"
                        class="mt-3"
                        @page="goToPage"
                        @per-page="changePerPage"
                    />
                </CardContent>
            </Card>
    </div>
</template>
