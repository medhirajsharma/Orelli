<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, X, XCircle } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();
const flashSuccess = computed(
    () => (page.props.flash as { success?: string } | undefined)?.success,
);
const flashError = computed(
    () => (page.props.flash as { error?: string } | undefined)?.error,
);

const toast = ref<{ type: 'success' | 'error'; message: string } | null>(null);
let hideTimer: ReturnType<typeof setTimeout> | null = null;

function showToast(type: 'success' | 'error', message: string): void {
    toast.value = { type, message };
    if (hideTimer) clearTimeout(hideTimer);
    hideTimer = setTimeout(() => {
        toast.value = null;
    }, 3500);
}

watch(
    flashSuccess,
    (msg) => {
        if (msg) showToast('success', msg);
    },
    { immediate: true },
);

watch(
    flashError,
    (msg) => {
        if (msg) showToast('error', msg);
    },
    { immediate: true },
);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
    </AppLayout>

    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="toast"
            role="status"
            class="fixed right-4 bottom-4 z-50 flex max-w-sm items-center gap-2.5 rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"
            :class="
                toast.type === 'success'
                    ? 'border-emerald-500/30 bg-emerald-950 text-emerald-50'
                    : 'border-rose-500/30 bg-rose-950 text-rose-50'
            "
        >
            <CheckCircle2
                v-if="toast.type === 'success'"
                class="size-4 shrink-0 text-emerald-400"
            />
            <XCircle v-else class="size-4 shrink-0 text-rose-400" />
            <span class="flex-1">{{ toast.message }}</span>
            <button
                type="button"
                class="rounded p-0.5 opacity-70 hover:opacity-100"
                @click="toast = null"
            >
                <X class="size-3.5" />
            </button>
        </div>
    </Transition>
</template>
