<script setup lang="ts">
import { toast } from 'vue-sonner';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, MapPin, Plus, RotateCcw, Search, Trash2 } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import PaginationBar from '@/components/admin/PaginationBar.vue';
import FormErrors from '@/components/admin/FormErrors.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type PaginatedResponse, visitAdminTable } from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { origins as originsRoute } from '@/routes/admin';
import { destroy, store, update } from '@/routes/admin/origins';

type OriginRow = {
    id: number;
    country: string;
    flag: string;
    region: string;
    elevation: string;
    soil: string;
    character: string;
    blends_used: string;
    badge: string;
    pin_x: number;
    pin_y: number;
    pin_label: string | null;
    sort_order: number;
    is_active: boolean;
};

type OriginFilters = {
    search: string;
    status: string;
    per_page: number;
};

const props = defineProps<{
    origins: PaginatedResponse<OriginRow>;
    stats: {
        total: number;
        active: number;
    };
    filters: OriginFilters;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Origins & Map', href: originsRoute() },
        ],
    },
});

const filterForm = reactive<OriginFilters>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    per_page: props.filters.per_page ?? 15,
});

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    visitAdminTable(originsRoute.url(), { ...filterForm, page });
}

watch(
    () => filterForm.search,
    () => {
        if (searchTimer) {
            clearTimeout(searchTimer);
        }
        searchTimer = setTimeout(() => applyFilters(1), 320);
    },
);

function resetFilters(): void {
    filterForm.search = '';
    filterForm.status = 'all';
    filterForm.per_page = 15;
    applyFilters(1);
}

const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    country: '',
    flag: '🌍',
    region: '',
    elevation: '',
    soil: '',
    character: '',
    blends_used: '',
    badge: 'Single Origin Lot',
    pin_x: 500,
    pin_y: 250,
    pin_label: '',
    sort_order: 1,
    is_active: true,
});

function openCreate(): void {
    form.clearErrors();
    editingId.value = null;
    form.reset();
    modalOpen.value = true;
}

function openEdit(origin: OriginRow): void {
    form.clearErrors();
    editingId.value = origin.id;
    form.country = origin.country;
    form.flag = origin.flag;
    form.region = origin.region;
    form.elevation = origin.elevation;
    form.soil = origin.soil;
    form.character = origin.character;
    form.blends_used = origin.blends_used;
    form.badge = origin.badge;
    form.pin_x = origin.pin_x;
    form.pin_y = origin.pin_y;
    form.pin_label = origin.pin_label ?? '';
    form.sort_order = origin.sort_order;
    form.is_active = origin.is_active;
    modalOpen.value = true;
}

function submitForm(): void {
    if (editingId.value) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onError: toastFirstError,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
            onError: toastFirstError,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

function removeOrigin(origin: OriginRow): void {
    if (!confirm(`Delete origin "${origin.country}"?`)) {
        return;
    }
    router.delete(destroy.url(origin.id), { preserveScroll: true });
}
function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Please fix the highlighted errors and try again.');
}
</script>

<template>
    <Head title="Origins & Map" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-2.5 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Coffee Origins &amp; Interactive Map ({{
                        stats.active
                    }}
                    live / {{ stats.total }} total)
                </h1>
                <p class="text-xs text-muted-foreground">
                    Terroir records &amp; SVG map pin coordinates (0-1000 X,
                    0-500 Y).
                </p>
            </div>
            <Button size="sm" @click="openCreate">
                <Plus class="mr-1.5 size-3.5" />
                Add Origin
            </Button>
        </div>

        <Card>
            <CardContent class="flex flex-wrap items-center gap-2.5">
                <div class="relative min-w-[240px] flex-1">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                    />
                    <Input
                        v-model="filterForm.search"
                        placeholder="Search country, region, blends, soil, badge..."
                        class="pl-9"
                    />
                </div>
                <select
                    v-model="filterForm.status"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Statuses</option>
                    <option value="active">Live on Storefront</option>
                    <option value="hidden">Hidden</option>
                </select>
                <Button size="sm" variant="ghost" @click="resetFilters">
                    <RotateCcw class="mr-1.5 size-3.5" /> Reset
                </Button>
            </CardContent>
        </Card>

        <Card>
            <CardHeader class="pb-3">
                <CardTitle>Origin Regions</CardTitle>
                <CardDescription>
                    Sorted by display order on the Origins showcase &amp; map.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-3 py-3">Order</th>
                                <th class="px-3 py-3">Country &amp; Region</th>
                                <th class="px-3 py-3">Elevation &amp; Soil</th>
                                <th class="px-3 py-3">Used In Blends</th>
                                <th class="px-3 py-3">Map Coords</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="origins.data.length === 0">
                                <td
                                    colspan="7"
                                    class="py-10 text-center text-sm text-muted-foreground"
                                >
                                    No origins matched your filter.
                                </td>
                            </tr>
                            <tr
                                v-for="origin in origins.data"
                                :key="origin.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-3 py-3 font-mono">
                                    {{ origin.sort_order }}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="text-lg">{{
                                            origin.flag
                                        }}</span>
                                        <div>
                                            <p class="font-semibold">
                                                {{ origin.country }}
                                                <Badge
                                                    variant="secondary"
                                                    class="ml-1 text-[10px]"
                                                    >{{ origin.badge }}</Badge
                                                >
                                            </p>
                                            <p
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{ origin.region }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="max-w-xs px-3 py-3 text-xs">
                                    <p class="font-medium">
                                        {{ origin.elevation }}
                                    </p>
                                    <p
                                        class="line-clamp-1 text-muted-foreground"
                                    >
                                        {{ origin.soil }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 text-xs">
                                    {{ origin.blends_used }}
                                </td>
                                <td
                                    class="px-3 py-3 font-mono text-xs whitespace-nowrap"
                                >
                                    <span
                                        class="inline-flex items-center gap-1"
                                    >
                                        <MapPin class="size-3" />
                                        {{ origin.pin_x }}, {{ origin.pin_y }}
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <Badge
                                        :variant="
                                            origin.is_active
                                                ? 'secondary'
                                                : 'outline'
                                        "
                                    >
                                        {{
                                            origin.is_active ? 'Live' : 'Hidden'
                                        }}
                                    </Badge>
                                </td>
                                <td
                                    class="px-3 py-3 text-right whitespace-nowrap"
                                >
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        @click="openEdit(origin)"
                                    >
                                        <Edit class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        @click="removeOrigin(origin)"
                                    >
                                        <Trash2
                                            class="size-4 text-destructive"
                                        />
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationBar
                    :meta="origins"
                    label="origins"
                    @page="(p) => applyFilters(p)"
                    @per-page="
                        (n) => {
                            filterForm.per_page = n;
                            applyFilters(1);
                        }
                    "
                />
            </CardContent>
        </Card>

        <Dialog v-model:open="modalOpen">
            <DialogContent class="max-h-[90vh] max-w-xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId ? 'Edit Coffee Origin' : 'Add Coffee Origin'
                    }}</DialogTitle>
                </DialogHeader>

                <div class="grid gap-4 py-2 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label>Country</Label>
                        <Input v-model="form.country" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Flag Emoji</Label>
                        <Input v-model="form.flag" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Region</Label>
                        <Input v-model="form.region" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Elevation</Label>
                        <Input v-model="form.elevation" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Soil</Label>
                        <Input v-model="form.soil" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Cup Character</Label>
                        <textarea
                            v-model="form.character"
                            rows="3"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Used In Blends</Label>
                        <Input v-model="form.blends_used" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Badge Label</Label>
                        <Input v-model="form.badge" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Map Pin X (0-1000)</Label>
                        <Input v-model.number="form.pin_x" type="number" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Map Pin Y (0-500)</Label>
                        <Input v-model.number="form.pin_y" type="number" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Pin Label</Label>
                        <Input v-model="form.pin_label" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Sort Order</Label>
                        <Input v-model.number="form.sort_order" type="number" />
                    </div>
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <Checkbox
                            :model-value="form.is_active"
                            @update:model-value="
                                (v) => (form.is_active = Boolean(v))
                            "
                        />
                        <Label>Active on Storefront</Label>
                    </div>
                </div>

                <FormErrors :errors="form.errors" class="mb-2" />
                <DialogFooter>
                    <Button variant="outline" @click="modalOpen = false">
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" @click="submitForm">
                        {{ form.processing ? 'Saving...' : 'Save Origin' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
