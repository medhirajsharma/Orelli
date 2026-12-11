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

    <div class="flex flex-1 flex-col gap-3.5 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Orelli Storefront Control Center
                </h1>
                <p class="text-xs text-muted-foreground">
                    Live overview of orders, blends, origins, quiz, pricing
                    &amp; customer inquiries.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button size="sm" variant="outline" as-child>
                    <a :href="home.url()" target="_blank" rel="noopener">
                        <ExternalLink class="mr-1.5 size-3.5" />
                        Live Site
                    </a>
                </Button>
                <Button size="sm" as-child>
                    <Link :href="settings()">
                        <SlidersHorizontal class="mr-1.5 size-3.5" />
                        Website CMS
                    </Link>
                </Button>
            </div>
        </div>

        <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
            <Card class="gap-0.5 border-emerald-500/30 bg-emerald-500/5 px-3.5 py-2.5 dark:bg-emerald-500/10">
                <div
                    class="flex items-center justify-between text-xs font-medium text-emerald-700 dark:text-emerald-300"
                >
                    <span>Total Revenue</span>
                    <span class="rounded-md bg-emerald-500/15 p-1">
                        <IndianRupee class="size-3.5" />
                    </span>
                </div>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ formatInr(stats.totalRevenue) }}
                </p>
                <p class="text-[11px] text-muted-foreground">
                    Paid &amp; COD only · {{ stats.totalOrders }} order(s) total
                </p>
            </Card>

            <Card class="gap-0.5 border-blue-500/30 bg-blue-500/5 px-3.5 py-2.5 dark:bg-blue-500/10">
                <div
                    class="flex items-center justify-between text-xs font-medium text-blue-700 dark:text-blue-300"
                >
                    <span>Orders</span>
                    <span class="rounded-md bg-blue-500/15 p-1">
                        <ShoppingBag class="size-3.5" />
                    </span>
                </div>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.totalOrders }}
                </p>
                <Link
                    :href="orders()"
                    class="text-[11px] text-primary hover:underline"
                >
                    Manage &amp; invoices &rarr;
                </Link>
            </Card>

            <Card class="gap-0.5 border-amber-500/30 bg-amber-500/5 px-3.5 py-2.5 dark:bg-amber-500/10">
                <div
                    class="flex items-center justify-between text-xs font-medium text-amber-700 dark:text-amber-300"
                >
                    <span>Coffee Blends</span>
                    <span class="rounded-md bg-amber-500/15 p-1">
                        <Coffee class="size-3.5" />
                    </span>
                </div>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.activeBlends }}
                </p>
                <p class="text-[11px] text-muted-foreground">
                    {{ stats.inStockBlends }} in stock
                </p>
            </Card>

            <Card class="gap-0.5 border-rose-500/30 bg-rose-500/5 px-3.5 py-2.5 dark:bg-rose-500/10">
                <div
                    class="flex items-center justify-between text-xs font-medium text-rose-700 dark:text-rose-300"
                >
                    <span>Open Inquiries</span>
                    <span class="rounded-md bg-rose-500/15 p-1">
                        <MessageSquare class="size-3.5" />
                    </span>
                </div>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.openInquiries }}
                </p>
                <Link
                    :href="inquiries()"
                    class="text-[11px] text-primary hover:underline"
                >
                    Review tickets &rarr;
                </Link>
            </Card>

            <Card class="gap-0.5 border-violet-500/30 bg-violet-500/5 px-3.5 py-2.5 dark:bg-violet-500/10">
                <div
                    class="flex items-center justify-between text-xs font-medium text-violet-700 dark:text-violet-300"
                >
                    <span>Coffee Club</span>
                    <span class="rounded-md bg-violet-500/15 p-1">
                        <Users class="size-3.5" />
                    </span>
                </div>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.newsletterSubscribers }}
                </p>
                <p class="text-[11px] text-muted-foreground">
                    {{ stats.totalOrigins }} origins &middot;
                    {{ stats.totalFaqs }} FAQs
                </p>
            </Card>
        </div>

        <div class="grid gap-2.5 md:grid-cols-4">
            <Link
                :href="blends()"
                class="flex items-center gap-2.5 rounded-xl border bg-card px-3.5 py-2.5 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2 text-primary">
                    <Coffee class="size-4" />
                </div>
                <div>
                    <p class="text-xs font-semibold">Products &amp; Blends</p>
                    <p class="text-[11px] text-muted-foreground">
                        Prices, stock &amp; gallery
                    </p>
                </div>
            </Link>
            <Link
                :href="settings({ query: { tab: 'bundles' } })"
                class="flex items-center gap-2.5 rounded-xl border bg-card px-3.5 py-2.5 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2 text-primary">
                    <PackagePlus class="size-4" />
                </div>
                <div>
                    <p class="text-xs font-semibold">Bundles &amp; Slabs</p>
                    <p class="text-[11px] text-muted-foreground">
                        Pack &amp; custom box tiers
                    </p>
                </div>
            </Link>
            <Link
                :href="quiz()"
                class="flex items-center gap-2.5 rounded-xl border bg-card px-3.5 py-2.5 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2 text-primary">
                    <Sparkles class="size-4" />
                </div>
                <div>
                    <p class="text-xs font-semibold">Quiz &amp; Mapping</p>
                    <p class="text-[11px] text-muted-foreground">
                        Product score weights
                    </p>
                </div>
            </Link>
            <Link
                :href="settings({ query: { tab: 'cart_policies' } })"
                class="flex items-center gap-2.5 rounded-xl border bg-card px-3.5 py-2.5 transition hover:border-primary"
            >
                <div class="rounded-lg bg-primary/10 p-2 text-primary">
                    <ShieldCheck class="size-4" />
                </div>
                <div>
                    <p class="text-xs font-semibold">Cart &amp; Razorpay</p>
                    <p class="text-[11px] text-muted-foreground">
                        Shipping, Razorpay &amp; policies
                    </p>
                </div>
            </Link>
        </div>

        <div class="grid gap-3.5 lg:grid-cols-2">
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
