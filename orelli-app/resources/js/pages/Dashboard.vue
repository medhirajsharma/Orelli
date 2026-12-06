<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Coffee,
    ExternalLink,
    IndianRupee,
    MessageSquare,
    PackagePlus,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Sparkles,
    Users,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard, home } from '@/routes';
import { blends, inquiries, orders, quiz, settings } from '@/routes/admin';

type RecentOrder = {
    id: number;
    order_number: string;
    customer_name: string;
    customer_phone: string;
    total_amount: number;
    status: string;
    created_at: string;
};

type RecentInquiry = {
    id: number;
    type: string;
    ticket_no: string | null;
    name: string | null;
    email: string | null;
    company: string | null;
    status: string;
    created_at: string;
};

defineProps<{
    stats: {
        totalRevenue: number;
        totalOrders: number;
        activeBlends: number;
        inStockBlends: number;
        openInquiries: number;
        newsletterSubscribers: number;
        totalOrigins: number;
        totalFaqs: number;
    };
    recentOrders: RecentOrder[];
    recentInquiries: RecentInquiry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

function formatInr(amount: number): string {
    return '₹' + Math.round(amount).toLocaleString('en-IN');
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}
</script>

<template>
    <Head title="Orelli Admin Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Orelli Storefront Control Center
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Manage website copy, blends, origins, quiz, pricing,
                    coupons, orders, and customer inquiries — all synced live to
                    the Blade storefront.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" as-child>
                    <a :href="home.url()" target="_blank" rel="noopener">
                        <ExternalLink class="mr-2 size-4" />
                        View Live Site
                    </a>
                </Button>
                <Button as-child>
                    <Link :href="settings()">
                        <SlidersHorizontal class="mr-2 size-4" />
                        Edit Website (A-Z)
                    </Link>
                </Button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <Card>
                <CardHeader class="pb-2">
                    <CardDescription class="flex items-center justify-between">
                        <span>Total Revenue</span>
                        <IndianRupee class="size-4 text-muted-foreground" />
                    </CardDescription>
                    <CardTitle class="text-2xl">{{
                        formatInr(stats.totalRevenue)
                    }}</CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-muted-foreground">
                    Across {{ stats.totalOrders }} storefront order(s)
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardDescription class="flex items-center justify-between">
                        <span>Orders</span>
                        <ShoppingBag class="size-4 text-muted-foreground" />
                    </CardDescription>
                    <CardTitle class="text-2xl">{{
                        stats.totalOrders
                    }}</CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-muted-foreground">
                    <Link :href="orders()" class="text-primary hover:underline">
                        Manage & fulfill orders &rarr;
                    </Link>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardDescription class="flex items-center justify-between">
                        <span>Coffee Blends</span>
                        <Coffee class="size-4 text-muted-foreground" />
                    </CardDescription>
                    <CardTitle class="text-2xl">{{
                        stats.activeBlends
                    }}</CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-muted-foreground">
                    {{ stats.inStockBlends }} currently in stock
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardDescription class="flex items-center justify-between">
                        <span>Open Inquiries</span>
                        <MessageSquare class="size-4 text-muted-foreground" />
                    </CardDescription>
                    <CardTitle class="text-2xl">{{
                        stats.openInquiries
                    }}</CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-muted-foreground">
                    <Link
                        :href="inquiries()"
                        class="text-primary hover:underline"
                    >
                        Review leads & tickets &rarr;
                    </Link>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardDescription class="flex items-center justify-between">
                        <span>Coffee Club</span>
                        <Users class="size-4 text-muted-foreground" />
                    </CardDescription>
                    <CardTitle class="text-2xl">{{
                        stats.newsletterSubscribers
                    }}</CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-muted-foreground">
                    {{ stats.totalOrigins }} origins &middot;
                    {{ stats.totalFaqs }} FAQs live
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <Link
                :href="blends()"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2.5 text-primary">
                    <Coffee class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold">Products & Blends</p>
                    <p class="text-xs text-muted-foreground">
                        Add products, prices, stock & images
                    </p>
                </div>
            </Link>
            <Link
                :href="settings({ query: { tab: 'bundles' } })"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2.5 text-primary">
                    <PackagePlus class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold">Bundles Customizer</p>
                    <p class="text-xs text-muted-foreground">
                        Custom pack tiers & discount slabs
                    </p>
                </div>
            </Link>
            <Link
                :href="quiz()"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2.5 text-primary">
                    <Sparkles class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold">Coffee Quiz & Mapping</p>
                    <p class="text-xs text-muted-foreground">
                        Map products & quiz score matrix
                    </p>
                </div>
            </Link>
            <Link
                :href="settings({ query: { tab: 'cart_policies' } })"
                class="flex items-center gap-3 rounded-xl border bg-card p-4 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2.5 text-primary">
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold">
                        Cart, Subscribe & Policy
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Free shipping, COD/UPI & policies
                    </p>
                </div>
            </Link>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle>Recent Orders</CardTitle>
                        <CardDescription
                            >Latest customer orders placed from the
                            storefront</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="orders()">View All</Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="recentOrders.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No orders received yet. Storefront orders will appear
                        here immediately.
                    </div>
                    <div v-else class="divide-y">
                        <div
                            v-for="order in recentOrders"
                            :key="order.id"
                            class="flex items-center justify-between py-3 text-sm"
                        >
                            <div>
                                <p class="font-semibold">
                                    #{{ order.order_number }} &middot;
                                    {{ order.customer_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ order.customer_phone }} &middot;
                                    {{ formatDate(order.created_at) }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold">
                                    {{ formatInr(order.total_amount) }}
                                </p>
                                <Badge variant="secondary" class="mt-0.5">{{
                                    order.status
                                }}</Badge>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle>Recent Inquiries & Leads</CardTitle>
                        <CardDescription
                            >Contact tickets, B2B quotes & stock
                            requests</CardDescription
                        >
                    </div>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="inquiries()">View All</Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="recentInquiries.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No inquiries submitted yet.
                    </div>
                    <div v-else class="divide-y">
                        <div
                            v-for="inq in recentInquiries"
                            :key="inq.id"
                            class="flex items-center justify-between py-3 text-sm"
                        >
                            <div>
                                <p class="font-semibold">
                                    {{
                                        inq.name ||
                                        inq.company ||
                                        inq.email ||
                                        'Subscriber'
                                    }}
                                    <span
                                        v-if="inq.ticket_no"
                                        class="ml-1 font-mono text-xs text-muted-foreground"
                                    >
                                        {{ inq.ticket_no }}
                                    </span>
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ inq.type.toUpperCase() }} &middot;
                                    {{ inq.email || '—' }} &middot;
                                    {{ formatDate(inq.created_at) }}
                                </p>
                            </div>
                            <Badge variant="outline">{{ inq.status }}</Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
