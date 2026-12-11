<script setup lang="ts">
import { AlertCircle } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        errors: Partial<Record<string, string | undefined>>;
        title?: string;
    }>(),
    {
        title: 'Please fix the following:',
    },
);

const messages = computed<string[]>(() => {
    const unique = new Set<string>();
    for (const msg of Object.values(props.errors)) {
        if (typeof msg === 'string' && msg.trim() !== '') {
            unique.add(msg);
        }
    }
    return [...unique];
});
</script>

<template>
    <div
        v-if="messages.length > 0"
        role="alert"
        class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-xs text-destructive"
    >
        <p class="mb-1 flex items-center gap-1.5 font-semibold">
            <AlertCircle class="size-3.5" />
            {{ title }}
        </p>
        <ul class="list-disc space-y-0.5 pl-5">
            <li v-for="msg in messages" :key="msg">{{ msg }}</li>
        </ul>
    </div>
</template>
