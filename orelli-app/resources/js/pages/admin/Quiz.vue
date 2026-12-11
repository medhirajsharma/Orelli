<script setup lang="ts">
import { toast } from 'vue-sonner';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Edit,
    Link2,
    Plus,
    RotateCcw,
    Save,
    Search,
    Trash2,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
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
import { quiz as quizRoute } from '@/routes/admin';
import { destroy, mapping, store, update } from '@/routes/admin/quiz';

type QuizOption = {
    code: string;
    title: string;
    subtitle: string;
    scores: Record<string, number>;
};

type QuizQuestionRow = {
    id: number;
    question_key: string;
    topic: string;
    category_label: string;
    question_text: string;
    options_json: QuizOption[];
    sort_order: number;
    is_active: boolean;
};

type BlendMappingRow = {
    id: number;
    name: string;
    slug: string;
    color: string;
    intensity: number;
    roast: string;
    tasting_notes: string;
    tag: string;
    quiz_key: string | null;
    quiz_badge: string | null;
    quiz_notes: string | null;
    quiz_desc: string | null;
    is_active: boolean;
    in_stock: boolean;
};

type QuizFilters = {
    search: string;
    status: string;
    per_page: number;
};

const props = defineProps<{
    questions: PaginatedResponse<QuizQuestionRow>;
    blends: BlendMappingRow[];
    questionKeys?: string[];
    filters: QuizFilters;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Coffee Quiz & Mapping', href: quizRoute() },
        ],
    },
});

const filterForm = reactive<QuizFilters>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    per_page: props.filters.per_page ?? 15,
});

const blendSearch = ref('');

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    visitAdminTable(quizRoute.url(), { ...filterForm, page });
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

const filteredMappingBlends = computed(() => {
    const q = blendSearch.value.trim().toLowerCase();
    if (!q) {
        return props.blends;
    }
    return props.blends.filter(
        (b) =>
            b.name.toLowerCase().includes(q) ||
            (b.quiz_key || '').toLowerCase().includes(q) ||
            b.roast.toLowerCase().includes(q),
    );
});

const mappedBlends = computed(() =>
    props.blends.filter((b) => Boolean(b.quiz_key && b.quiz_key.trim())),
);

const blendMapForms = reactive<
    Record<
        number,
        {
            quiz_key: string;
            quiz_badge: string;
            quiz_notes: string;
            quiz_desc: string;
            saving: boolean;
        }
    >
>(
    Object.fromEntries(
        props.blends.map((b) => [
            b.id,
            {
                quiz_key: b.quiz_key ?? '',
                quiz_badge: b.quiz_badge ?? b.tag,
                quiz_notes: b.quiz_notes ?? '',
                quiz_desc: b.quiz_desc ?? '',
                saving: false,
            },
        ]),
    ),
);

function saveBlendMapping(blendId: number): void {
    const entry = blendMapForms[blendId];
    if (!entry) {
        return;
    }
    entry.saving = true;
    router.patch(
        mapping.url(blendId),
        {
            quiz_key: entry.quiz_key,
            quiz_badge: entry.quiz_badge,
            quiz_notes: entry.quiz_notes,
            quiz_desc: entry.quiz_desc,
        },
        {
            preserveScroll: true,
            onError: toastFirstError,
            onFinish: () => {
                entry.saving = false;
            },
        },
    );
}

const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm<{
    question_key: string;
    topic: string;
    category_label: string;
    question_text: string;
    options_json: QuizOption[];
    sort_order: number;
    is_active: boolean;
}>({
    question_key: '',
    topic: '',
    category_label: '',
    question_text: '',
    options_json: [],
    sort_order: 1,
    is_active: true,
});

function buildDefaultScores(): Record<string, number> {
    return Object.fromEntries(
        mappedBlends.value.map((b) => [b.quiz_key as string, 1]),
    );
}

function nextQuestionKey(): string {
    const keys = [
        ...(props.questionKeys ?? []),
        ...props.questions.data.map((q) => q.question_key),
    ];
    let max = 0;
    for (const key of keys) {
        const m = /(\d+)$/.exec(String(key ?? ''));
        if (m) {
            max = Math.max(max, Number(m[1]));
        }
    }
    return `q${max + 1}`;
}

function openCreate(): void {
    editingId.value = null;
    form.clearErrors();
    form.question_key = nextQuestionKey();
    form.topic = 'Taste Preference';
    form.category_label = 'Flavor Note • Step';
    form.question_text = 'New question?';
    form.options_json = [
        {
            code: 'A',
            title: 'Option A',
            subtitle: 'Describe this flavor preference',
            scores: buildDefaultScores(),
        },
        {
            code: 'B',
            title: 'Option B',
            subtitle: 'Describe alternate flavor',
            scores: buildDefaultScores(),
        },
    ];
    form.sort_order = props.questions.total + 1;
    form.is_active = true;
    modalOpen.value = true;
}

function openEdit(q: QuizQuestionRow): void {
    editingId.value = q.id;
    form.clearErrors();
    form.question_key = q.question_key;
    form.topic = q.topic;
    form.category_label = q.category_label;
    form.question_text = q.question_text;
    const cloned = JSON.parse(JSON.stringify(q.options_json)) as QuizOption[];
    // Ensure newly mapped blends appear in every option's scoring object
    for (const opt of cloned) {
        for (const b of mappedBlends.value) {
            const k = b.quiz_key as string;
            if (opt.scores[k] === undefined) {
                opt.scores[k] = 0;
            }
        }
    }
    form.options_json = cloned;
    form.sort_order = q.sort_order;
    form.is_active = q.is_active;
    modalOpen.value = true;
}

function addOption(): void {
    const code = String.fromCharCode(65 + form.options_json.length);
    form.options_json.push({
        code,
        title: `Option ${code}`,
        subtitle: 'Description',
        scores: buildDefaultScores(),
    });
}

function removeOption(idx: number): void {
    if (form.options_json.length > 1) {
        form.options_json.splice(idx, 1);
    }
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

function removeQuestion(q: QuizQuestionRow): void {
    if (!confirm(`Delete quiz question "${q.question_text}"?`)) {
        return;
    }
    router.delete(destroy.url(q.id), { preserveScroll: true });
}
function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Please fix the highlighted errors and try again.');
}
</script>

<template>
    <Head title="Coffee Quiz & Product Mapping" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Coffee Quiz Builder &amp; Product Mapping
                </h1>
                <p class="text-xs text-muted-foreground">
                    Link any product/blend to the Quiz using a Quiz Key,
                    customize its match card text, and assign option scores.
                </p>
            </div>
            <Button size="sm" @click="openCreate">
                <Plus class="mr-1.5 size-4" /> Add Quiz Question
            </Button>
        </div>

        <!-- Product Mapping Table -->
        <Card>
            <CardHeader
                class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
            >
                <div>
                    <CardTitle class="flex items-center gap-2">
                        <Link2 class="size-5" />
                        Product-to-Quiz Mapping ({{ mappedBlends.length }} of
                        {{ blends.length }} Products Mapped)
                    </CardTitle>
                    <CardDescription>
                        Assign a lowercase Quiz Key (e.g. <code>torino</code>,
                        <code>malabar</code>) to include products in quiz
                        scoring and results.
                    </CardDescription>
                </div>
                <Input
                    v-model="blendSearch"
                    placeholder="Filter blends..."
                    class="h-8 w-full sm:w-56"
                />
            </CardHeader>
            <CardContent class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-3 py-2.5">Blend</th>
                            <th class="px-3 py-2.5">Quiz Key</th>
                            <th class="px-3 py-2.5">Result Badge</th>
                            <th class="px-3 py-2.5">Custom Result Pitch</th>
                            <th class="px-3 py-2.5 text-right">Save</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="blend in filteredMappingBlends"
                            :key="blend.id"
                        >
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="size-3.5 shrink-0 rounded-full border"
                                        :style="{
                                            backgroundColor: blend.color,
                                        }"
                                    />
                                    <span class="font-semibold">{{
                                        blend.name
                                    }}</span>
                                </div>
                                <p class="text-[11px] text-muted-foreground">
                                    {{ blend.intensity }}/13 &middot;
                                    {{ blend.roast }}
                                </p>
                            </td>
                            <td class="px-3 py-2.5">
                                <Input
                                    v-model="blendMapForms[blend.id].quiz_key"
                                    placeholder="e.g. torino"
                                    class="h-8 w-32 font-mono text-xs lowercase"
                                />
                            </td>
                            <td class="px-3 py-2.5">
                                <Input
                                    v-model="blendMapForms[blend.id].quiz_badge"
                                    placeholder="Badge label"
                                    class="h-8 w-36 text-xs"
                                />
                            </td>
                            <td class="px-3 py-2.5">
                                <Input
                                    v-model="blendMapForms[blend.id].quiz_desc"
                                    placeholder="Shown in Rank #1 match card"
                                    class="h-8 min-w-[200px] text-xs"
                                />
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    :disabled="blendMapForms[blend.id].saving"
                                    @click="saveBlendMapping(blend.id)"
                                >
                                    <Save class="size-3.5" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>

        <!-- Questions Filter Toolbar & Table -->
        <Card>
            <CardContent class="flex flex-wrap items-center gap-2.5">
                <div class="relative min-w-[240px] flex-1">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                    />
                    <Input
                        v-model="filterForm.search"
                        placeholder="Search quiz key, topic, or question text..."
                        class="pl-9"
                    />
                </div>
                <select
                    v-model="filterForm.status"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Questions</option>
                    <option value="active">Active Only</option>
                    <option value="hidden">Hidden Only</option>
                </select>
                <Button size="sm" variant="ghost" @click="resetFilters">
                    <RotateCcw class="mr-1.5 size-3.5" /> Reset
                </Button>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="text-base"
                    >Quiz Questions ({{ questions.total }})</CardTitle
                >
                <CardDescription class="text-xs">
                    Sorted by display order; edit option weights for any mapped
                    product.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-3">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-3 py-3">Order &amp; Key</th>
                                <th class="px-3 py-3">Question &amp; Topic</th>
                                <th class="px-3 py-3">
                                    Answer Options &amp; Scores
                                </th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="questions.data.length === 0">
                                <td
                                    colspan="5"
                                    class="py-10 text-center text-sm text-muted-foreground"
                                >
                                    No quiz questions matched your filter.
                                </td>
                            </tr>
                            <tr
                                v-for="q in questions.data"
                                :key="q.id"
                                class="hover:bg-muted/20"
                            >
                                <td
                                    class="px-3 py-3 align-top font-mono text-xs"
                                >
                                    #{{ q.sort_order }}
                                    <p class="mt-0.5 text-muted-foreground">
                                        {{ q.question_key }}
                                    </p>
                                </td>
                                <td class="max-w-xs px-3 py-3 align-top">
                                    <p class="font-semibold">
                                        {{ q.question_text }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        {{ q.category_label }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="opt in q.options_json"
                                            :key="opt.code"
                                            class="inline-flex items-center gap-1 rounded-md border bg-muted/20 px-2 py-0.5 text-[11px]"
                                        >
                                            <strong>{{ opt.code }}:</strong>
                                            {{ opt.title }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <Badge
                                        :variant="
                                            q.is_active
                                                ? 'secondary'
                                                : 'outline'
                                        "
                                    >
                                        {{ q.is_active ? 'Active' : 'Hidden' }}
                                    </Badge>
                                </td>
                                <td
                                    class="px-3 py-3 text-right align-top whitespace-nowrap"
                                >
                                    <div class="inline-flex gap-1">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            @click="openEdit(q)"
                                        >
                                            <Edit class="mr-1 size-3.5" />
                                            Scoring
                                        </Button>
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            @click="removeQuestion(q)"
                                        >
                                            <Trash2
                                                class="size-4 text-destructive"
                                            />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationBar
                    :meta="questions"
                    label="questions"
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
            <DialogContent class="max-h-[90vh] max-w-3xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId
                            ? 'Edit Quiz Question & Product Weights'
                            : 'Add Quiz Question'
                    }}</DialogTitle>
                </DialogHeader>

                <div class="grid gap-4 py-2 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label>Question Key</Label>
                        <Input v-model="form.question_key" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Sort Order</Label>
                        <Input v-model.number="form.sort_order" type="number" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Short Topic</Label>
                        <Input v-model="form.topic" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Category Badge Label</Label>
                        <Input v-model="form.category_label" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Question Text</Label>
                        <Input v-model="form.question_text" />
                    </div>

                    <div class="space-y-3 sm:col-span-2">
                        <div class="flex items-center justify-between">
                            <Label
                                >Answer Options & Product Score Weights</Label
                            >
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addOption"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Option
                            </Button>
                        </div>
                        <div
                            v-for="(opt, idx) in form.options_json"
                            :key="idx"
                            class="space-y-2 rounded-lg border bg-muted/20 p-3"
                        >
                            <div class="flex gap-2">
                                <Input
                                    v-model="opt.code"
                                    placeholder="Code"
                                    class="w-16"
                                />
                                <Input
                                    v-model="opt.title"
                                    placeholder="Option Title"
                                    class="flex-1"
                                />
                                <Button
                                    size="icon-sm"
                                    variant="ghost"
                                    @click="removeOption(idx)"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                            <Input
                                v-model="opt.subtitle"
                                placeholder="Subtitle"
                            />
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                <div
                                    v-for="b in mappedBlends"
                                    :key="b.id"
                                    class="space-y-1"
                                >
                                    <Label
                                        class="flex items-center gap-1.5 text-[11px]"
                                    >
                                        <span
                                            class="size-2.5 rounded-full"
                                            :style="{
                                                backgroundColor: b.color,
                                            }"
                                        />
                                        <span class="truncate">{{
                                            b.name
                                        }}</span>
                                        <span
                                            class="font-mono text-[10px] text-muted-foreground"
                                            >({{ b.quiz_key }})</span
                                        >
                                    </Label>
                                    <Input
                                        v-model.number="
                                            opt.scores[b.quiz_key as string]
                                        "
                                        type="number"
                                        min="0"
                                        max="10"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-2">
                        <Checkbox
                            :model-value="form.is_active"
                            @update:model-value="
                                (v) => (form.is_active = Boolean(v))
                            "
                        />
                        <Label>Active in Quiz</Label>
                    </div>
                </div>

                <FormErrors :errors="form.errors" class="mb-2" />
                <DialogFooter>
                    <Button variant="outline" @click="modalOpen = false">
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" @click="submitForm">
                        {{ form.processing ? 'Saving...' : 'Save Question' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
