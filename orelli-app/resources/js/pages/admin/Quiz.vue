<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Trash2 } from '@lucide/vue';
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
import { quiz as quizRoute } from '@/routes/admin';
import { destroy, store, update } from '@/routes/admin/quiz';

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

type BlendLight = {
    id: number;
    name: string;
    quiz_key: string | null;
    color: string;
};

const props = defineProps<{
    questions: QuizQuestionRow[];
    blends: BlendLight[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Coffee Quiz', href: quizRoute() },
        ],
    },
});

const blendKeys = props.blends
    .map((b) => b.quiz_key)
    .filter((k): k is string => Boolean(k));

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
    return Object.fromEntries(blendKeys.map((k) => [k, 1]));
}

function openCreate(): void {
    editingId.value = null;
    form.question_key = `q${props.questions.length + 1}`;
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
    form.sort_order = props.questions.length + 1;
    form.is_active = true;
    modalOpen.value = true;
}

function openEdit(q: QuizQuestionRow): void {
    editingId.value = q.id;
    form.question_key = q.question_key;
    form.topic = q.topic;
    form.category_label = q.category_label;
    form.question_text = q.question_text;
    form.options_json = JSON.parse(
        JSON.stringify(q.options_json),
    ) as QuizOption[];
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

function removeQuestion(q: QuizQuestionRow): void {
    if (!confirm(`Delete quiz question "${q.question_text}"?`)) {
        return;
    }
    router.delete(destroy.url(q.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Coffee Quiz Builder" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Coffee Quiz Builder
                </h1>
                <p class="text-sm text-muted-foreground">
                    Edit quiz questions, answer choices, and per-blend
                    personality point weights.
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 size-4" /> Add Question
            </Button>
        </div>

        <div class="space-y-4">
            <Card v-for="q in questions" :key="q.id">
                <CardHeader class="flex flex-row items-start justify-between">
                    <div>
                        <CardDescription>
                            #{{ q.sort_order }} &middot; Key:
                            <span class="font-mono">{{ q.question_key }}</span>
                            &middot; {{ q.category_label }}
                        </CardDescription>
                        <CardTitle class="mt-1 text-lg">{{
                            q.question_text
                        }}</CardTitle>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge :variant="q.is_active ? 'secondary' : 'outline'">
                            {{ q.is_active ? 'Active' : 'Hidden' }}
                        </Badge>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="openEdit(q)"
                        >
                            <Edit class="mr-1.5 size-3.5" /> Edit
                        </Button>
                        <Button
                            size="icon-sm"
                            variant="ghost"
                            @click="removeQuestion(q)"
                        >
                            <Trash2 class="size-4 text-destructive" />
                        </Button>
                    </div>
                </CardHeader>
                <CardContent class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="opt in q.options_json"
                        :key="opt.code"
                        class="rounded-lg border bg-muted/20 p-3 text-xs"
                    >
                        <p class="font-bold">{{ opt.code }}. {{ opt.title }}</p>
                        <p class="mt-0.5 text-muted-foreground">
                            {{ opt.subtitle }}
                        </p>
                        <div class="mt-2 flex flex-wrap gap-1">
                            <Badge
                                v-for="(pts, key) in opt.scores"
                                :key="key"
                                variant="outline"
                                class="text-[10px]"
                            >
                                {{ key }}: +{{ pts }}
                            </Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Dialog v-model:open="modalOpen">
            <DialogContent class="max-h-[90vh] max-w-3xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{
                        editingId ? 'Edit Quiz Question' : 'Add Quiz Question'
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
                            <Label>Answer Options & Blend Scoring Matrix</Label>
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
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                                <div v-for="bKey in blendKeys" :key="bKey">
                                    <Label class="text-[11px] uppercase">{{
                                        bKey
                                    }}</Label>
                                    <Input
                                        v-model.number="opt.scores[bKey]"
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
