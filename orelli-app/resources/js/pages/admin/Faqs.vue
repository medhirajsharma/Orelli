<script setup lang="ts">
import { toast } from 'vue-sonner';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, RotateCcw, Search, Trash2 } from '@lucide/vue';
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

type FaqFilters = {
    search: string;
    category: string;
    status: string;
    placement: string;
    per_page: number;
};

const props = defineProps<{
    faqs: PaginatedResponse<FaqRow>;
    counts: {
        all: number;
        coffee: number;
        orders: number;
        subs: number;
    };
    filters: FaqFilters;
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

const filterForm = reactive<FaqFilters>({
    search: props.filters.search ?? '',
    category: props.filters.category ?? 'all',
    status: props.filters.status ?? 'all',
    placement: props.filters.placement ?? 'all',
    per_page: props.filters.per_page ?? 15,
});

const modalOpen = ref(false);
const editingId = ref<number | null>(null);

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    visitAdminTable(faqsRoute.url(), { ...filterForm, page });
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

function setCategory(cat: string): void {
    filterForm.category = cat;
    applyFilters(1);
}

function resetFilters(): void {
    filterForm.search = '';
    filterForm.category = 'all';
    filterForm.status = 'all';
    filterForm.placement = 'all';
    filterForm.per_page = 15;
    applyFilters(1);
}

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
    form.clearErrors();
    editingId.value = null;
    form.reset();
    form.sort_order = props.counts.all + 1;
    modalOpen.value = true;
}

function openEdit(faq: FaqRow): void {
    form.clearErrors();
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

function removeFaq(faq: FaqRow): void {
    if (!confirm(`Delete FAQ "${faq.question}"?`)) {
        return;
    }
    router.delete(destroy.url(faq.id), { preserveScroll: true });
}
function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Please fix the highlighted errors and try again.');
}
</script>

<template>
    <Head title="FAQs Manager" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">FAQs Manager</h1>
                <p class="text-xs text-muted-foreground">
                    Manage homepage preview questions and categorized full FAQ
                    accordion items.
                </p>
            </div>
            <Button size="sm" @click="openCreate">
                <Plus class="mr-1.5 size-4" /> Add FAQ
            </Button>
        </div>

        <div class="flex flex-wrap gap-1.5">
            <Button
                size="sm"
                :variant="filterForm.category === 'all' ? 'default' : 'outline'"
                @click="setCategory('all')"
            >
                All ({{ counts.all }})
            </Button>
            <Button
                v-for="(label, key) in categoryLabels"
                :key="key"
                size="sm"
                :variant="filterForm.category === key ? 'default' : 'outline'"
                @click="setCategory(key)"
            >
                {{ label }} ({{ counts[key as keyof typeof counts] ?? 0 }})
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
                        placeholder="Search FAQ question or answer..."
                        class="pl-9"
                    />
                </div>
                <select
                    v-model="filterForm.placement"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Placements</option>
                    <option value="home">Shown on Home Only</option>
                </select>
                <select
                    v-model="filterForm.status"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="hidden">Hidden Only</option>
                </select>
                <Button size="sm" variant="ghost" @click="resetFilters">
                    <RotateCcw class="mr-1.5 size-3.5" /> Reset
                </Button>
            </CardContent>
        </Card>

        <Card>
            <CardHeader class="pb-3">
                <CardTitle>Questions Table</CardTitle>
                <CardDescription>
                    Items marked "Home" appear in the homepage FAQ strip.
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
                                <th class="px-3 py-3">Question &amp; Answer</th>
                                <th class="px-3 py-3">Category</th>
                                <th class="px-3 py-3">Flags</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="faqs.data.length === 0">
                                <td
                                    colspan="6"
                                    class="py-10 text-center text-sm text-muted-foreground"
                                >
                                    No FAQs matched your filter.
                                </td>
                            </tr>
                            <tr
                                v-for="faq in faqs.data"
                                :key="faq.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-3 py-3 align-top font-mono">
                                    #{{ faq.sort_order }}
                                </td>
                                <td class="max-w-lg px-3 py-3 align-top">
                                    <p class="font-semibold">
                                        {{ faq.question }}
                                    </p>
                                    <p
                                        class="mt-1 line-clamp-2 text-xs text-muted-foreground"
                                    >
                                        {{ faq.answer }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <Badge variant="outline">{{
                                        categoryLabels[faq.category]
                                    }}</Badge>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <Badge
                                            v-if="faq.show_on_home"
                                            variant="secondary"
                                            class="text-[10px]"
                                        >
                                            Home
                                        </Badge>
                                        <Badge
                                            v-if="faq.is_default_open"
                                            variant="outline"
                                            class="text-[10px]"
                                        >
                                            Default Open
                                        </Badge>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <Badge
                                        :variant="
                                            faq.is_active
                                                ? 'secondary'
                                                : 'destructive'
                                        "
                                    >
                                        {{
                                            faq.is_active ? 'Active' : 'Hidden'
                                        }}
                                    </Badge>
                                </td>
                                <td
                                    class="px-3 py-3 text-right align-top whitespace-nowrap"
                                >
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
                    :meta="faqs"
                    label="FAQs"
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

                <FormErrors :errors="form.errors" class="mb-2" />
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
