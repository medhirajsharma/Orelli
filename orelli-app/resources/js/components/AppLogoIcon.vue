<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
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
