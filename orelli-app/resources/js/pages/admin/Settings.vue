<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ExternalLink, Plus, Save, Trash2, Upload } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard, home } from '@/routes';
import { settings as settingsRoute } from '@/routes/admin';
import { update as updateSettingsRoute } from '@/routes/admin/settings';

type SiteSettingRow = {
    id: number;
    key: string;
    value: string | null;
    type: string;
    group: string;
    label: string;
    sort_order: number;
};

type TrustPillar = {
    icon: string;
    title: string;
    subtitle: string;
    highlight: boolean;
    veg: boolean;
};

type PackOption = {
    n: number;
    m: number;
    disc: string;
};

type BuilderSize = {
    n: number;
    d: number;
    label: string;
};

type WhyPillar = {
    kicker: string;
    title: string;
    body: string;
};

type SustainCard = {
    icon: string;
    title: string;
    body: string;
    footer: string;
};

type PolicySection = {
    title: string;
    body: string;
};

const props = defineProps<{
    settings: SiteSettingRow[];
    initialGroup?: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Website CMS (A-Z)', href: settingsRoute() },
        ],
    },
});

const groups = [
    { id: 'brand', label: 'Brand & Colors' },
    { id: 'announcement', label: 'Announcement' },
    { id: 'hero', label: 'Hero & Pillars' },
    { id: 'sections', label: 'Catalog & Variants' },
    { id: 'bundles', label: 'Bundles & Packs' },
    { id: 'subscriptions', label: 'Subscribe & Plans' },
    { id: 'cart_policies', label: 'Cart & Policies' },
    { id: 'origins', label: 'Origins & Roastery' },
    { id: 'story', label: 'Brand Story' },
    { id: 'sustainability', label: 'Sustainability' },
    { id: 'contact_social', label: 'Contact, Social & B2B' },
    { id: 'legal', label: 'Legal, Terms & Privacy' },
];

const activeGroup = ref(
    groups.some((g) => g.id === props.initialGroup)
        ? (props.initialGroup as string)
        : 'brand',
);

watch(
    () => props.initialGroup,
    (next) => {
        if (next && groups.some((g) => g.id === next)) {
            activeGroup.value = next;
        }
    },
);
const saving = ref(false);
const heroImageFile = ref<File | null>(null);
const heroPreviewUrl = ref<string | null>(null);

function parseSettingValue(row: SiteSettingRow): unknown {
    if (row.type === 'boolean') {
        return row.value === '1' || row.value === 'true';
    }
    if (row.type === 'json') {
        try {
            return JSON.parse(row.value || '[]');
        } catch {
            return [];
        }
    }
    return row.value ?? '';
}

const formState = reactive<Record<string, unknown>>(
    Object.fromEntries(
        props.settings.map((s) => [s.key, parseSettingValue(s)]),
    ),
);

const activeSettings = computed(() =>
    props.settings.filter((s) => s.group === activeGroup.value),
);

function onHeroFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    heroImageFile.value = file;
    heroPreviewUrl.value = file ? URL.createObjectURL(file) : null;
}

function asArray<T>(key: string): T[] {
    const val = formState[key];
    return Array.isArray(val) ? (val as T[]) : [];
}

function addTrustPillar(): void {
    asArray<TrustPillar>('trust_pillars_json').push({
        icon: '✨',
        title: 'New Pillar',
        subtitle: 'Description',
        highlight: false,
        veg: false,
    });
}

function addPackOption(): void {
    asArray<PackOption>('pack_options_json').push({
        n: 20,
        m: 1.9,
        disc: 'Save 5%',
    });
}

function addBuilderSize(): void {
    asArray<BuilderSize>('builder_sizes_json').push({
        n: 40,
        d: 0.12,
        label: 'Save 12%',
    });
}

function addWhyPillar(): void {
    asArray<WhyPillar>('why_pillars_json').push({
        kicker: '04 / Quality',
        title: 'New Reason',
        body: 'Describe this quality pillar.',
    });
}

function addSustainCard(): void {
    asArray<SustainCard>('sustain_cards_json').push({
        icon: '🌿',
        title: 'New Card',
        body: 'Sustainability commitment details.',
        footer: 'Thoughtfully Made →',
    });
}

function addParagraph(key: string): void {
    asArray<string>(key).push('');
}

function addPolicySection(key: string): void {
    asArray<PolicySection>(key).push({
        title: 'New Policy Section',
        body: 'Write policy details here.',
    });
}

function removeItem(key: string, idx: number): void {
    asArray<unknown>(key).splice(idx, 1);
}

function saveSettings(): void {
    saving.value = true;
    const payload: Record<string, unknown> = {
        settings: formState,
    };
    if (heroImageFile.value) {
        payload.hero_image = heroImageFile.value;
    }

    router.post(updateSettingsRoute.url(), payload as Record<string, never>, {
        forceFormData: Boolean(heroImageFile.value),
        preserveScroll: true,
        onFinish: () => {
            saving.value = false;
            heroImageFile.value = null;
        },
    });
}
</script>

<template>
    <Head title="Website CMS (A-Z)" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Website CMS (A-Z Editor)
                </h1>
                <p class="text-sm text-muted-foreground">
                    Edit every heading, color, badge, shipping threshold, pack
                    tier, story paragraph, and legal notice on the storefront.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Button variant="outline" as-child>
                    <a :href="home.url()" target="_blank" rel="noopener">
                        <ExternalLink class="mr-2 size-4" />
                        Preview Storefront
                    </a>
                </Button>
                <Button :disabled="saving" @click="saveSettings">
                    <Save class="mr-2 size-4" />
                    {{ saving ? 'Saving...' : 'Save All Changes' }}
                </Button>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="group in groups"
                :key="group.id"
                :variant="activeGroup === group.id ? 'default' : 'outline'"
                size="sm"
                @click="activeGroup = group.id"
            >
                {{ group.label }}
            </Button>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>
                    {{
                        groups.find((g) => g.id === activeGroup)?.label ??
                        activeGroup
                    }}
                </CardTitle>
                <CardDescription>
                    Changes take effect immediately on the live `.blade.php`
                    storefront after saving.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
                <div
                    v-for="row in activeSettings"
                    :key="row.key"
                    class="rounded-lg border p-4"
                >
                    <!-- Boolean Toggle -->
                    <div
                        v-if="row.type === 'boolean'"
                        class="flex items-center justify-between gap-4"
                    >
                        <div>
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ row.key }}
                            </p>
                        </div>
                        <Checkbox
                            :model-value="Boolean(formState[row.key])"
                            @update:model-value="
                                (v) => (formState[row.key] = Boolean(v))
                            "
                        />
                    </div>

                    <!-- Color Picker -->
                    <div
                        v-else-if="row.type === 'color'"
                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ row.key }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input
                                type="color"
                                :value="String(formState[row.key] || '#154734')"
                                class="h-9 w-14 cursor-pointer rounded border bg-background p-1"
                                @input="
                                    formState[row.key] = (
                                        $event.target as HTMLInputElement
                                    ).value
                                "
                            />
                            <Input
                                :model-value="String(formState[row.key] ?? '')"
                                class="w-36 font-mono text-xs"
                                @update:model-value="
                                    (v) => (formState[row.key] = String(v))
                                "
                            />
                        </div>
                    </div>

                    <!-- Trust Pillars JSON -->
                    <div
                        v-else-if="row.key === 'trust_pillars_json'"
                        class="space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <Label class="text-sm font-semibold">{{
                                    row.label
                                }}</Label>
                                <p
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ row.key }}
                                </p>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addTrustPillar"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Pillar
                            </Button>
                        </div>
                        <div
                            v-for="(item, idx) in asArray<TrustPillar>(row.key)"
                            :key="idx"
                            class="grid gap-2 rounded-md border bg-muted/20 p-3 md:grid-cols-12"
                        >
                            <Input
                                v-model="item.icon"
                                placeholder="Icon"
                                class="md:col-span-2"
                            />
                            <Input
                                v-model="item.title"
                                placeholder="Title"
                                class="md:col-span-4"
                            />
                            <Input
                                v-model="item.subtitle"
                                placeholder="Subtitle"
                                class="md:col-span-4"
                            />
                            <div
                                class="flex items-center justify-end gap-2 md:col-span-2"
                            >
                                <label class="flex items-center gap-1 text-xs">
                                    <input
                                        v-model="item.highlight"
                                        type="checkbox"
                                    />
                                    Accent
                                </label>
                                <Button
                                    size="icon-sm"
                                    variant="ghost"
                                    @click="removeItem(row.key, idx)"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- Pack Options JSON -->
                    <div
                        v-else-if="row.key === 'pack_options_json'"
                        class="space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <Label class="text-sm font-semibold">{{
                                    row.label
                                }}</Label>
                                <p class="text-xs text-muted-foreground">
                                    Pods count (`n`), price multiplier (`m`),
                                    and badge label (`disc`).
                                </p>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addPackOption"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Pack Size
                            </Button>
                        </div>
                        <div
                            v-for="(item, idx) in asArray<PackOption>(row.key)"
                            :key="idx"
                            class="grid gap-2 rounded-md border bg-muted/20 p-3 md:grid-cols-12"
                        >
                            <div class="md:col-span-3">
                                <Label class="text-xs">Pods</Label>
                                <Input v-model.number="item.n" type="number" />
                            </div>
                            <div class="md:col-span-3">
                                <Label class="text-xs">Price Multiplier</Label>
                                <Input
                                    v-model.number="item.m"
                                    type="number"
                                    step="0.1"
                                />
                            </div>
                            <div class="md:col-span-5">
                                <Label class="text-xs">Badge Text</Label>
                                <Input v-model="item.disc" />
                            </div>
                            <div
                                class="flex items-end justify-end md:col-span-1"
                            >
                                <Button
                                    size="icon-sm"
                                    variant="ghost"
                                    @click="removeItem(row.key, idx)"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- Builder Box Tiers JSON -->
                    <div
                        v-else-if="row.key === 'builder_sizes_json'"
                        class="space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <Label class="text-sm font-semibold">{{
                                    row.label
                                }}</Label>
                                <p class="text-xs text-muted-foreground">
                                    Capsule target (`n`), decimal discount rate
                                    (`d`, e.g. 0.10 = 10%), and tier label.
                                </p>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addBuilderSize"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Box Tier
                            </Button>
                        </div>
                        <div
                            v-for="(item, idx) in asArray<BuilderSize>(row.key)"
                            :key="idx"
                            class="grid gap-2 rounded-md border bg-muted/20 p-3 md:grid-cols-12"
                        >
                            <div class="md:col-span-3">
                                <Label class="text-xs">Capsules</Label>
                                <Input v-model.number="item.n" type="number" />
                            </div>
                            <div class="md:col-span-3">
                                <Label class="text-xs">Discount (0-1)</Label>
                                <Input
                                    v-model.number="item.d"
                                    type="number"
                                    step="0.01"
                                />
                            </div>
                            <div class="md:col-span-5">
                                <Label class="text-xs">Tier Label</Label>
                                <Input v-model="item.label" />
                            </div>
                            <div
                                class="flex items-end justify-end md:col-span-1"
                            >
                                <Button
                                    size="icon-sm"
                                    variant="ghost"
                                    @click="removeItem(row.key, idx)"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- Why Pillars JSON -->
                    <div
                        v-else-if="row.key === 'why_pillars_json'"
                        class="space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addWhyPillar"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Card
                            </Button>
                        </div>
                        <div
                            v-for="(item, idx) in asArray<WhyPillar>(row.key)"
                            :key="idx"
                            class="space-y-2 rounded-md border bg-muted/20 p-3"
                        >
                            <div class="flex gap-2">
                                <Input
                                    v-model="item.kicker"
                                    placeholder="Kicker (e.g. 01 / Craft)"
                                    class="w-40"
                                />
                                <Input
                                    v-model="item.title"
                                    placeholder="Heading"
                                    class="flex-1"
                                />
                                <Button
                                    size="icon-sm"
                                    variant="ghost"
                                    @click="removeItem(row.key, idx)"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                            <textarea
                                v-model="item.body"
                                rows="2"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <!-- Sustain Cards JSON -->
                    <div
                        v-else-if="row.key === 'sustain_cards_json'"
                        class="space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addSustainCard"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Card
                            </Button>
                        </div>
                        <div
                            v-for="(item, idx) in asArray<SustainCard>(row.key)"
                            :key="idx"
                            class="space-y-2 rounded-md border bg-muted/20 p-3"
                        >
                            <div class="flex gap-2">
                                <Input
                                    v-model="item.icon"
                                    placeholder="Emoji"
                                    class="w-20"
                                />
                                <Input
                                    v-model="item.title"
                                    placeholder="Title"
                                    class="flex-1"
                                />
                                <Input
                                    v-model="item.footer"
                                    placeholder="Footer tag"
                                    class="w-52"
                                />
                                <Button
                                    size="icon-sm"
                                    variant="ghost"
                                    @click="removeItem(row.key, idx)"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                            <textarea
                                v-model="item.body"
                                rows="3"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <!-- Policy Sections Array JSON (Terms / Privacy) -->
                    <div
                        v-else-if="
                            row.key === 'terms_sections_json' ||
                            row.key === 'privacy_sections_json'
                        "
                        class="space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addPolicySection(row.key)"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Section
                            </Button>
                        </div>
                        <div
                            v-for="(sec, idx) in asArray<PolicySection>(
                                row.key,
                            )"
                            :key="idx"
                            class="space-y-2 rounded-md border bg-muted/20 p-3"
                        >
                            <div class="flex gap-2">
                                <Input
                                    v-model="sec.title"
                                    placeholder="Section Heading"
                                    class="flex-1 font-semibold"
                                />
                                <Button
                                    size="icon-sm"
                                    variant="ghost"
                                    @click="removeItem(row.key, idx)"
                                >
                                    <Trash2 class="size-4 text-destructive" />
                                </Button>
                            </div>
                            <textarea
                                v-model="sec.body"
                                rows="3"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <!-- String Array JSON (Story Paragraphs & Subscription Frequencies) -->
                    <div
                        v-else-if="
                            row.key === 'story_paragraphs_json' ||
                            row.key === 'coffee_story_paragraphs_json' ||
                            row.key === 'subscription_frequencies_json'
                        "
                        class="space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="addParagraph(row.key)"
                            >
                                <Plus class="mr-1 size-3.5" /> Add Item
                            </Button>
                        </div>
                        <div
                            v-for="(p, idx) in asArray<string>(row.key)"
                            :key="idx"
                            class="flex gap-2"
                        >
                            <textarea
                                :value="p"
                                rows="3"
                                class="flex-1 rounded-md border bg-background px-3 py-2 text-sm"
                                @input="
                                    asArray<string>(row.key)[idx] = (
                                        $event.target as HTMLTextAreaElement
                                    ).value
                                "
                            />
                            <Button
                                size="icon-sm"
                                variant="ghost"
                                @click="removeItem(row.key, idx)"
                            >
                                <Trash2 class="size-4 text-destructive" />
                            </Button>
                        </div>
                    </div>

                    <!-- Textarea -->
                    <div v-else-if="row.type === 'textarea'" class="space-y-2">
                        <div class="flex items-baseline justify-between">
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >{{ row.key }}</span
                            >
                        </div>
                        <textarea
                            :value="String(formState[row.key] ?? '')"
                            rows="3"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            @input="
                                formState[row.key] = (
                                    $event.target as HTMLTextAreaElement
                                ).value
                            "
                        />
                    </div>

                    <!-- Hero Image URL + Upload Helper -->
                    <div
                        v-else-if="row.key === 'hero_image_url'"
                        class="space-y-3"
                    >
                        <div class="flex items-baseline justify-between">
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >Leave empty for default animated SVG cup</span
                            >
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <Input
                                :model-value="String(formState[row.key] ?? '')"
                                placeholder="/storage/hero/... or image URL"
                                class="flex-1"
                                @update:model-value="
                                    (v) => (formState[row.key] = String(v))
                                "
                            />
                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-md border bg-secondary px-3 py-2 text-xs font-medium hover:bg-secondary/80"
                            >
                                <Upload class="size-4" />
                                Upload Image
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    @change="onHeroFileSelected"
                                />
                            </label>
                        </div>
                        <img
                            v-if="heroPreviewUrl || formState[row.key]"
                            :src="
                                heroPreviewUrl ||
                                String(formState[row.key] || '')
                            "
                            alt="Hero preview"
                            class="h-28 rounded-lg border object-cover"
                        />
                    </div>

                    <!-- Standard Text / Number Input -->
                    <div v-else class="space-y-2">
                        <div class="flex items-baseline justify-between">
                            <Label class="text-sm font-semibold">{{
                                row.label
                            }}</Label>
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >{{ row.key }}</span
                            >
                        </div>
                        <Input
                            :type="row.type === 'number' ? 'number' : 'text'"
                            :model-value="String(formState[row.key] ?? '')"
                            @update:model-value="
                                (v) => (formState[row.key] = v)
                            "
                        />
                    </div>
                </div>
            </CardContent>
        </Card>

        <div class="flex justify-end">
            <Button size="lg" :disabled="saving" @click="saveSettings">
                <Save class="mr-2 size-4" />
                {{ saving ? 'Saving Changes...' : 'Save Website Settings' }}
            </Button>
        </div>
    </div>
</template>
