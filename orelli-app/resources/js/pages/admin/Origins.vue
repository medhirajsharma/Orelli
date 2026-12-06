<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, MapPin, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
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

defineProps<{
    origins: OriginRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Origins & Map', href: originsRoute() },
        ],
    },
});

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
    editingId.value = null;
    form.reset();
    modalOpen.value = true;
}

function openEdit(origin: OriginRow): void {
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
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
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
</script>

<template>
    <Head title="Origins & Map" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Coffee Origins & Interactive World Map
                </h1>
                <p class="text-sm text-muted-foreground">
                    Manage terroir cards and exact SVG map pin coordinates
                    (viewBox 0-1000 X, 0-500 Y).
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 size-4" />
                Add Origin
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            <Card v-for="origin in origins" :key="origin.id">
                <CardHeader class="flex flex-row items-start justify-between">
                    <div>
                        <CardTitle class="flex items-center gap-2 text-lg">
                            <span>{{ origin.flag }}</span>
                            <span>{{ origin.country }}</span>
                        </CardTitle>
                        <CardDescription>{{ origin.region }}</CardDescription>
                    </div>
                    <Badge
                        :variant="origin.is_active ? 'secondary' : 'outline'"
                    >
                        {{ origin.is_active ? 'Live' : 'Hidden' }}
                    </Badge>
                </CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-muted-foreground"
                                >Elevation:</span
                            >
                            <p class="font-medium">{{ origin.elevation }}</p>
                        </div>
                        <div>
                            <span class="text-muted-foreground"
                                >Map Coordinates:</span
                            >
                            <p class="flex items-center gap-1 font-mono">
                                <MapPin class="size-3" />
                                {{ origin.pin_x }}, {{ origin.pin_y }}
                            </p>
                        </div>
                    </div>
                    <p class="line-clamp-2 text-xs text-muted-foreground">
                        {{ origin.character }}
                    </p>
                    <p class="text-xs font-medium">
                        Blends: {{ origin.blends_used }}
                    </p>
                    <div class="flex justify-end gap-1 border-t pt-2">
                        <Button
                            size="sm"
                            variant="outline"
                            @click="openEdit(origin)"
                        >
                            <Edit class="mr-1.5 size-3.5" /> Edit
                        </Button>
                        <Button
                            size="icon-sm"
                            variant="ghost"
                            @click="removeOrigin(origin)"
                        >
                            <Trash2 class="size-4 text-destructive" />
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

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
