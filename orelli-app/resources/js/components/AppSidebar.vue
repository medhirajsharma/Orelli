<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Coffee,
    ExternalLink,
    Globe,
    HelpCircle,
    LayoutGrid,
    MessageSquare,
    ShoppingBag,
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
    coupons,
    faqs,
    inquiries,
    orders,
    origins,
    quiz,
    settings,
} from '@/routes/admin';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Website CMS (A-Z)',
        href: settings(),
        icon: SlidersHorizontal,
    },
    {
        title: 'Coffee Blends',
        href: blends(),
        icon: Coffee,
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
        title: 'Coffee Quiz',
        href: quiz(),
        icon: Sparkles,
    },
    {
        title: 'Coupons',
        href: coupons(),
        icon: Ticket,
    },
    {
        title: 'Orders',
        href: orders(),
        icon: ShoppingBag,
    },
    {
        title: 'Inquiries & Leads',
        href: inquiries(),
        icon: MessageSquare,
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
