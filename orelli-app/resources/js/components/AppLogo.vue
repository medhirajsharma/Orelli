<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const rawName = String(usePage().props.name || '');
const name = rawName && rawName !== 'Laravel' ? rawName : 'Orelli Coffee';
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-full border border-[#D4AF37] bg-[#154734] text-sm font-bold text-[#F5F2EC]"
    >
        O
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">{{
            name
        }}</span>
        <span class="truncate text-[11px] leading-none text-muted-foreground">
            Storefront Admin
        </span>
    </div>
</template>
