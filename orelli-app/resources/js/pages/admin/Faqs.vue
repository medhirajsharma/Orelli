<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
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
import { faqs as faqsRoute } from '@/routes/admin';
import { destroy, store, update } from '@/routes/admin/faqs';

type FaqRow = {
    id: number;
    question: string;
    answer: string;
    category: 'coffee' | 'orders' | 'subs';
    show_on_home: boolean;
    is_default_open: boolean;
    sort_order: number;
    is_active: boolean;
};

const props = defineProps<{
    faqs: FaqRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'FAQs', href: faqsRoute() },
        ],
    },
});

const categoryLabels: Record<string, string> = {
    coffee: 'Coffee & Brewing',
    orders: 'Orders & Delivery',
    subs: 'Subscriptions',
};

const filterCat = ref<string>('all');
const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const filteredFaqs = computed(() =>
    filterCat.value === 'all'
        ? props.faqs
        : props.faqs.filter((f) => f.category === filterCat.value),
);

const form = useForm<{
    question: string;
    answer: string;
    category: 'coffee' | 'orders' | 'subs';
    show_on_home: boolean;
    is_default_open: boolean;
    sort_order: number;
    is_active: boolean;
}>({
    question: '',
    answer: '',
    category: 'coffee',
    show_on_home: true,
    is_default_open: false,
    sort_order: 1,
    is_active: true,
});

function openCreate(): void {
    editingId.value = null;
    form.reset();
    form.sort_order = props.faqs.length + 1;
    modalOpen.value = true;
}

function openEdit(faq: FaqRow): void {
    editingId.value = faq.id;
    form.question = faq.question;
    form.answer = faq.answer;
    form.category = faq.category;
    form.show_on_home = faq.show_on_home;
    form.is_default_open = faq.is_default_open;
    form.sort_order = faq.sort_order;
    form.is_active = faq.is_active;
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

function removeFaq(faq: FaqRow): void {
    if (!confirm(`Delete FAQ "${faq.question}"?`)) {
        return;
    }
    router.delete(destroy.url(faq.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="FAQs Manager" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">FAQs Manager</h1>
                <p class="text-sm text-muted-foreground">
                    Manage homepage preview questions and categorized full FAQ
                    accordion items.
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 size-4" /> Add FAQ
            </Button>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                size="sm"
                :variant="filterCat === 'all' ? 'default' : 'outline'"
                @click="filterCat = 'all'"
            >
                All ({{ faqs.length }})
            </Button>
            <Button
                v-for="(label, key) in categoryLabels"
                :key="key"
                size="sm"
                :variant="filterCat === key ? 'default' : 'outline'"
                @click="filterCat = key"
            >
                {{ label }}
            </Button>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Questions List</CardTitle>
                <CardDescription>
                    Items marked "Show on Home" appear in the homepage FAQ
                    strip.
                </CardDescription>
            </CardHeader>
            <CardContent class="divide-y">
                <div
                    v-for="faq in filteredFaqs"
                    :key="faq.id"
                    class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-start"
                >
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >#{{ faq.sort_order }}</span
                            >
                            <p class="font-semibold">{{ faq.question }}</p>
                            <Badge variant="outline">{{
                                categoryLabels[faq.category]
                            }}</Badge>
                            <Badge v-if="faq.show_on_home" variant="secondary"
                                >Home</Badge
                            >
                            <Badge v-if="!faq.is_active" variant="destructive"
                                >Hidden</Badge
                            >
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ faq.answer }}
                        </p>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <Button
                            size="icon-sm"
                            variant="ghost"
                            @click="openEdit(faq)"
                        >
                            <Edit class="size-4" />
                        </Button>
                        <Button
                            size="icon-sm"
                            variant="ghost"
                            @click="removeFaq(faq)"
                        >
                            <Trash2 class="size-4 text-destructive" />
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Dialog v-model:open="modalOpen">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId ? 'Edit FAQ' : 'Add FAQ'
                    }}</DialogTitle>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <div class="space-y-1.5">
                        <Label>Question</Label>
                        <Input v-model="form.question" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Answer</Label>
                        <textarea
                            v-model="form.answer"
                            rows="4"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label>Category</Label>
                            <select
                                v-model="form.category"
                                class="h-9 w-full rounded-md border bg-background px-3 text-sm"
                            >
                                <option value="coffee">Coffee & Brewing</option>
                                <option value="orders">
                                    Orders & Delivery
                                </option>
                                <option value="subs">Subscriptions</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <Label>Sort Order</Label>
                            <Input
                                v-model.number="form.sort_order"
                                type="number"
                            />
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-4 pt-1">
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="form.show_on_home"
                                @update:model-value="
                                    (v) => (form.show_on_home = Boolean(v))
                                "
                            />
                            Show on Home
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="form.is_default_open"
                                @update:model-value="
                                    (v) => (form.is_default_open = Boolean(v))
                                "
                            />
                            Open by Default
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="form.is_active"
                                @update:model-value="
                                    (v) => (form.is_active = Boolean(v))
                                "
                            />
                            Active
                        </label>
                    </div>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="modalOpen = false">
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" @click="submitForm">
                        {{ form.processing ? 'Saving...' : 'Save FAQ' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
