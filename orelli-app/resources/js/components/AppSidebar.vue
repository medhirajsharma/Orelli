<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    Coffee,
    ExternalLink,
    Globe,
    HelpCircle,
    LayoutGrid,
    MessageSquare,
    Newspaper,
    PackagePlus,
    RefreshCw,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    SlidersHorizontal,
    Sparkles,
    Ticket,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, home } from '@/routes';
import {
    blends,
    blog,
    coupons,
    faqs,
    inquiries,
    orders,
    origins,
    quiz,
    settings,
    subscriptions,
} from '@/routes/admin';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Products / Blends',
        href: blends(),
        icon: Coffee,
    },
    {
        title: 'Custom Pack Builder',
        href: settings({ query: { tab: 'bundles' } }),
        icon: PackagePlus,
    },
    {
        title: 'Subscribe & Plans',
        href: settings({ query: { tab: 'subscriptions' } }),
        icon: RefreshCw,
    },
    {
        title: 'Cart & Policies',
        href: settings({ query: { tab: 'cart_policies' } }),
        icon: ShieldCheck,
    },
    {
        title: 'Coffee Quiz & Mapping',
        href: quiz(),
        icon: Sparkles,
    },
    {
        title: 'Origins & Map',
        href: origins(),
        icon: Globe,
    },
    {
        title: 'FAQs',
        href: faqs(),
        icon: HelpCircle,
    },
    {
        title: 'Blog',
        href: blog(),
        icon: Newspaper,
    },
    {
        title: 'Coupons',
        href: coupons(),
        icon: Ticket,
    },
    {
        title: 'Orders & Invoices',
        href: orders(),
        icon: ShoppingBag,
    },
    {
        title: 'Active Carts',
        href: '/admin/abandoned-carts',
        icon: ShoppingCart,
    },
    {
        title: 'Dispatch Schedule',
        href: subscriptions(),
        icon: CalendarClock,
    },
    {
        title: 'Inquiries & Leads',
        href: inquiries(),
        icon: MessageSquare,
    },
    {
        title: 'Website CMS (A-Z)',
        href: settings(),
        icon: SlidersHorizontal,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'View Live Storefront',
        href: home(),
        icon: ExternalLink,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
