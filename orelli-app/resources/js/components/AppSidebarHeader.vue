<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/composables/useAppearance';
import type { Appearance, BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const { appearance, updateAppearance } = useAppearance();

const themes: { value: Appearance; label: string; icon: typeof Sun }[] = [
    { value: 'light', label: 'Day', icon: Sun },
    { value: 'dark', label: 'Night', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
];
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div
            class="inline-flex items-center gap-0.5 rounded-lg border bg-muted/40 p-0.5"
            role="group"
            aria-label="Theme switcher"
        >
            <button
                v-for="t in themes"
                :key="t.value"
                type="button"
                :title="t.label"
                class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium transition"
                :class="
                    appearance === t.value
                        ? 'bg-background text-foreground shadow-xs'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="updateAppearance(t.value)"
            >
                <component :is="t.icon" class="size-3.5" />
                <span class="hidden sm:inline">{{ t.label }}</span>
            </button>
        </div>
    </header>
</template>
