<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, type HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();

const page = usePage();
const brandLogo = computed(() => (page.props.brandLogo as string | null) || null);
</script>

<template>
    <img
        v-if="brandLogo"
        :src="brandLogo"
        alt="Orelli Coffee"
        class="object-contain"
        :class="className"
        v-bind="$attrs"
    />
    <svg
        v-else
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
    >
        <circle cx="20" cy="20" r="18" fill="none" stroke="currentColor" stroke-width="2.5" />
        <text
            x="20"
            y="25.5"
            text-anchor="middle"
            fill="currentColor"
            font-family="Georgia, serif"
            font-weight="700"
            font-size="18"
        >
            O
        </text>
    </svg>
</template>
