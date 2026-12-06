<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { PaginatedResponse } from '@/lib/adminTable';

const props = withDefaults(
    defineProps<{
        meta: PaginatedResponse<unknown>;
        label?: string;
    }>(),
    {
        label: 'records',
    },
);

const emit = defineEmits<{
    (e: 'page', page: number): void;
    (e: 'per-page', perPage: number): void;
}>();

const pages = computed<Array<number | '...'>>(() => {
    const cur = props.meta.current_page;
    const last = props.meta.last_page;
    if (last <= 7) {
        return Array.from({ length: last }, (_, i) => i + 1);
    }

    const result: Array<number | '...'> = [1];
    if (cur > 3) {
        result.push('...');
    }
    const start = Math.max(2, cur - 1);
    const end = Math.min(last - 1, cur + 1);
    for (let p = start; p <= end; p++) {
        result.push(p);
    }
    if (cur < last - 2) {
        result.push('...');
    }
    result.push(last);
    return result;
});
</script>

<template>
    <div
        class="flex flex-col items-start justify-between gap-3 border-t pt-4 text-xs text-muted-foreground sm:flex-row sm:items-center"
    >
        <div class="flex flex-wrap items-center gap-3">
            <span>
                Showing
                <strong class="text-foreground">{{ meta.from ?? 0 }}</strong
                >&ndash;<strong class="text-foreground">{{
                    meta.to ?? 0
                }}</strong>
                of
                <strong class="text-foreground">{{
                    meta.total.toLocaleString('en-IN')
                }}</strong>
                {{ label }}
            </span>

            <label class="flex items-center gap-1.5">
                <span>Rows:</span>
                <select
                    :value="meta.per_page"
                    class="h-8 rounded-md border bg-background px-2 text-xs font-medium text-foreground"
                    @change="
                        emit(
                            'per-page',
                            Number(($event.target as HTMLSelectElement).value),
                        )
                    "
                >
                    <option :value="15">15</option>
                    <option :value="25">25</option>
                    <option :value="50">50</option>
                    <option :value="100">100</option>
                </select>
            </label>
        </div>

        <div
            v-if="meta.last_page > 1"
            class="flex flex-wrap items-center gap-1"
        >
            <Button
                size="sm"
                variant="outline"
                :disabled="meta.current_page <= 1"
                @click="emit('page', meta.current_page - 1)"
            >
                <ChevronLeft class="size-3.5" />
                Prev
            </Button>

            <template v-for="(p, idx) in pages" :key="idx">
                <span v-if="p === '...'" class="px-1.5">...</span>
                <Button
                    v-else
                    size="sm"
                    :variant="p === meta.current_page ? 'default' : 'outline'"
                    class="min-w-8 px-2"
                    @click="emit('page', p)"
                >
                    {{ p }}
                </Button>
            </template>

            <Button
                size="sm"
                variant="outline"
                :disabled="meta.current_page >= meta.last_page"
                @click="emit('page', meta.current_page + 1)"
            >
                Next
                <ChevronRight class="size-3.5" />
            </Button>
        </div>
    </div>
</template>
