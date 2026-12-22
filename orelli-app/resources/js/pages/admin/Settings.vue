<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    ArrowDown,
    ArrowUp,
    ExternalLink,
    Plus,
    Save,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import FormErrors from '@/components/admin/FormErrors.vue';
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
import {
    testMail as testMailRoute,
    testWhatsapp as testWhatsAppRoute,
    testWhatsappOrders as testWhatsAppOrdersRoute,
    update as updateSettingsRoute,
} from '@/routes/admin/settings';

type SiteSettingRow = {
    id: number;
    key: string;
    value: string | null;
    type: string;
    group: string;
    label: string;
    description?: string | null;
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

type HeroSlide = {
    desktop_image: string;
    mobile_image: string;
    title: string;
    title_italic: string;
    subtitle: string;
    button_label: string;
    button_link: string;
    alt: string;
    text_position: 'left' | 'center' | 'right';
    text_theme: 'light' | 'dark';
    active: boolean;
};

type SlideImageField = 'desktop_image' | 'mobile_image';

type SlideUpload = {
    desktop_image: File | null;
    mobile_image: File | null;
    desktop_image_preview: string | null;
    mobile_image_preview: string | null;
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
    { id: 'sections', label: 'Catalog & Section Copy' },
    { id: 'bundles', label: 'Custom Pack Builder' },
    { id: 'subscriptions', label: 'Subscribe Discounts & Plans' },
    { id: 'cart_policies', label: 'Cart, Razorpay & Policies' },
    { id: 'origins', label: 'Origins & Roastery' },
    { id: 'story', label: 'Brand Story' },
    { id: 'sustainability', label: 'Sustainability' },
    { id: 'contact_social', label: 'Contact, Social & B2B' },
    { id: 'email', label: 'Email (SMTP)' },
    { id: 'whatsapp_otp', label: 'WhatsApp OTP (Login)' },
    { id: 'whatsapp_orders', label: 'WhatsApp Order Messages' },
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
const mediaUploadMap: Record<
    string,
    {
        field: string;
        placeholder: string;
        hint: string;
        darkPreview?: boolean;
        isFavicon?: boolean;
    }
> = {
    hero_image_url: {
        field: 'hero_image',
        placeholder: '/storage/hero/... or image URL',
        hint: 'Leave empty for default animated SVG cup',
    },
    site_logo_light_url: {
        field: 'logo_light_file',
        placeholder: '/storage/branding/... or Day logo URL',
        hint: 'PNG/SVG/WEBP shown in Day (Light) Mode header',
    },
    site_logo_dark_url: {
        field: 'logo_dark_file',
        placeholder: '/storage/branding/... or Night logo URL',
        hint: 'PNG/SVG/WEBP shown in Night (Dark) Mode & dark footer',
        darkPreview: true,
    },
    site_favicon_url: {
        field: 'favicon_file',
        placeholder: '/storage/branding/... or .png/.ico/.svg URL',
        hint: 'Browser tab icon (32x32 PNG, SVG, or ICO)',
        isFavicon: true,
    },
    build_promo_image_url: {
        field: 'build_promo_image_file',
        placeholder: '/storage/banners/... or image URL',
        hint: 'Wide photo 1920 x 700, up to 5 MB. Keep the left side calm: the text sits there. Empty shows the green box.',
    },
    build_promo_image_mobile_url: {
        field: 'build_promo_image_mobile_file',
        placeholder: '/storage/banners/... or image URL',
        hint: 'Tall photo 1080 x 1350, up to 5 MB. Text sits at the bottom. Empty uses the desktop photo.',
    },
    founders_photo_url: {
        field: 'founders_photo_file',
        placeholder: '/storage/story/... or image URL',
        hint: 'Square photo works best (JPG, PNG or WEBP, up to 5 MB). Empty shows the coffee cup icon.',
    },
    founders_photo_2_url: {
        field: 'founders_photo_2_file',
        placeholder: '/storage/story/... or image URL',
        hint: 'Only if each founder has a separate photo. Both then show side by side.',
    },
};

const mediaFiles = reactive<Record<string, File | null>>({});
const mediaPreviews = reactive<Record<string, string | null>>({});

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

const showAdvancedText = ref(false);

const page = usePage();
const pageErrors = computed(
    () => (page.props.errors ?? {}) as Record<string, string>,
);

const activeSettings = computed(() => {
    const items = props.settings.filter((s) => s.group === activeGroup.value);
    if (
        activeGroup.value === 'bundles' ||
        activeGroup.value === 'subscriptions'
    ) {
        return items.filter(
            (s) =>
                s.key !== 'pack_options_json' &&
                (s.type === 'boolean' ||
                    s.type === 'number' ||
                    s.type === 'json'),
        );
    }
    if (activeGroup.value === 'cart_policies' && formState.razorpay_enabled) {
        return items.filter(
            (s) =>
                s.key !== 'checkout_enable_upi' &&
                s.key !== 'checkout_enable_card',
        );
    }
    return items;
});

const advancedTextSettings = computed(() => {
    if (
        activeGroup.value !== 'bundles' &&
        activeGroup.value !== 'subscriptions'
    ) {
        return [];
    }
    return props.settings.filter(
        (s) =>
            s.group === activeGroup.value &&
            s.type !== 'boolean' &&
            s.type !== 'number' &&
            s.type !== 'json',
    );
});

function onMediaFileSelected(settingKey: string, event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    mediaFiles[settingKey] = file;
    mediaPreviews[settingKey] = file ? URL.createObjectURL(file) : null;
}

function clearMediaSetting(settingKey: string): void {
    formState[settingKey] = '';
    mediaFiles[settingKey] = null;
    mediaPreviews[settingKey] = null;
}

type MenuChild = { label?: string; href?: string; visible?: boolean };
type MenuItem = { label?: string; href?: string; visible?: boolean; is_quiz?: boolean; children?: MenuChild[] };

function menuItems(): MenuItem[] {
    const raw = formState.header_menu_json;
    return Array.isArray(raw) ? [...(raw as MenuItem[])] : (JSON.parse(String(raw || '[]')) as MenuItem[]);
}

// Dropdown links under a header menu item (e.g. Shop > Capsules, Coffee Beans).
function updateMenuChild(idx: number, cIdx: number, patch: MenuChild | null): void {
    const items = menuItems();
    const children = Array.isArray(items[idx]?.children) ? [...(items[idx].children as MenuChild[])] : [];
    if (patch === null) {
        children.splice(cIdx, 1);
    } else {
        children[cIdx] = { ...children[cIdx], ...patch };
    }
    items[idx] = { ...items[idx], children };
    formState.header_menu_json = items;
}

function addMenuChild(idx: number): void {
    const items = menuItems();
    const children = Array.isArray(items[idx]?.children) ? [...(items[idx].children as MenuChild[])] : [];
    children.push({ label: 'New Link', href: '#', visible: true });
    items[idx] = { ...items[idx], children };
    formState.header_menu_json = items;
}

function asArray<T>(key: string): T[] {
    const val = formState[key];
    return Array.isArray(val) ? (val as T[]) : [];
}

// ---- Hero banner slider ----
const MAX_HERO_SLIDES = 10;

function emptySlideUpload(): SlideUpload {
    return {
        desktop_image: null,
        mobile_image: null,
        desktop_image_preview: null,
        mobile_image_preview: null,
    };
}

// Selected (not yet saved) images, kept index-aligned with the slides list.
const slideUploads = reactive<SlideUpload[]>(
    asArray<HeroSlide>('hero_slides_json').map(() => emptySlideUpload()),
);

function heroSlides(): HeroSlide[] {
    if (!Array.isArray(formState.hero_slides_json)) {
        formState.hero_slides_json = [];
    }
    return formState.hero_slides_json as HeroSlide[];
}

function addHeroSlide(): void {
    const slides = heroSlides();
    if (slides.length >= MAX_HERO_SLIDES) {
        toast.error(`You can add up to ${MAX_HERO_SLIDES} slides.`);
        return;
    }
    slides.push({
        desktop_image: '',
        mobile_image: '',
        title: '',
        title_italic: '',
        subtitle: '',
        button_label: '',
        button_link: '',
        alt: '',
        text_position: 'left',
        text_theme: 'light',
        active: true,
    });
    slideUploads.push(emptySlideUpload());
}

function removeHeroSlide(idx: number): void {
    heroSlides().splice(idx, 1);
    slideUploads.splice(idx, 1);
}

function moveHeroSlide(idx: number, dir: -1 | 1): void {
    const slides = heroSlides();
    const to = idx + dir;
    if (to < 0 || to >= slides.length) {
        return;
    }
    [slides[idx], slides[to]] = [slides[to], slides[idx]];
    [slideUploads[idx], slideUploads[to]] = [
        slideUploads[to],
        slideUploads[idx],
    ];
}

function onSlideImageSelected(
    idx: number,
    field: SlideImageField,
    event: Event,
): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    input.value = '';
    if (!slideUploads[idx]) {
        slideUploads[idx] = emptySlideUpload();
    }
    slideUploads[idx][field] = file;
    slideUploads[idx][`${field}_preview`] = file
        ? URL.createObjectURL(file)
        : null;
}

function clearSlideImage(idx: number, field: SlideImageField): void {
    heroSlides()[idx][field] = '';
    if (slideUploads[idx]) {
        slideUploads[idx][field] = null;
        slideUploads[idx][`${field}_preview`] = null;
    }
}

function slideImageSrc(idx: number, field: SlideImageField): string {
    return (
        slideUploads[idx]?.[`${field}_preview`] ||
        heroSlides()[idx]?.[field] ||
        ''
    );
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

function packDiscountPct(item: PackOption): number {
    const pods = Math.max(10, Number(item.n) || 10);
    const fullMult = pods / 10;
    const raw = (1 - (Number(item.m) || fullMult) / fullMult) * 100;
    return Math.max(0, Math.min(80, Math.round(raw)));
}

function updatePackDiscountPct(item: PackOption, pctInput: number): void {
    const pct = Math.max(0, Math.min(80, Number(pctInput) || 0));
    const pods = Math.max(10, Number(item.n) || 10);
    item.m = Number(((pods / 10) * (1 - pct / 100)).toFixed(3));
    if (
        !item.disc ||
        item.disc === 'Standard' ||
        item.disc.startsWith('Save ')
    ) {
        item.disc = pct > 0 ? `Save ${pct}%` : 'Standard';
    }
}

function updatePackPods(item: PackOption, nextPods: number): void {
    const pct = packDiscountPct(item);
    item.n = Math.max(5, Number(nextPods) || 10);
    item.m = Number(((item.n / 10) * (1 - pct / 100)).toFixed(3));
}

function subRateForMode(mode: 'single' | 'group' | 'builder'): number {
    const fallback =
        Number(formState.subscription_discount_percent ?? 10) || 10;
    const raw =
        mode === 'group'
            ? formState.subscription_group_discount_percent
            : mode === 'builder'
              ? formState.subscription_builder_discount_percent
              : formState.subscription_discount_percent;
    return Math.max(0, Math.min(80, Number(raw ?? fallback))) / 100;
}

function previewSamplePrice(
    pods: number,
    mult: number,
    mode: 'single' | 'group' | 'builder',
): { once: number; sub: number } {
    const base10 = 499;
    const once = Math.round(base10 * mult);
    const sub = Math.round(once * (1 - subRateForMode(mode)));
    return { once, sub };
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

interface SubFreqItem {
    label: string;
    days: number;
    // Custom pack discount for this cadence; null = use the default custom pack %.
    builder_pct: number | null;
}

function toBuilderPct(value: unknown): number | null {
    if (value === null || value === undefined || String(value).trim() === '') {
        return null;
    }
    const pct = Number(value);
    return Number.isFinite(pct) ? Math.max(0, Math.min(80, pct)) : null;
}

function normalizeSubFreq(item: unknown): SubFreqItem {
    if (typeof item === 'object' && item !== null && 'label' in item) {
        const obj = item as {
            label?: unknown;
            days?: unknown;
            builder_pct?: unknown;
        };
        return {
            label: String(obj.label ?? ''),
            days: Math.max(1, Number(obj.days ?? 28) || 28),
            builder_pct: toBuilderPct(obj.builder_pct),
        };
    }
    const label = String(item ?? '');
    const m = label.match(/(\d+)\s*(day|week|month)/i);
    let days = 28;
    if (m) {
        const n = Math.max(1, Number(m[1]));
        const u = m[2].toLowerCase();
        days = u.startsWith('day') ? n : u.startsWith('week') ? n * 7 : n * 30;
    }
    return { label, days, builder_pct: null };
}

function updateSubFreq(
    idx: number,
    field: 'label' | 'days' | 'builder_pct',
    val: string | number,
): void {
    const arr = asArray<unknown>('subscription_frequencies_json');
    const cur = normalizeSubFreq(arr[idx]);
    arr[idx] = {
        label: field === 'label' ? String(val) : cur.label,
        days: field === 'days' ? Math.max(1, Number(val) || 1) : cur.days,
        builder_pct:
            field === 'builder_pct' ? toBuilderPct(val) : cur.builder_pct,
    };
}

function addSubFreq(): void {
    asArray<unknown>('subscription_frequencies_json').push({
        label: 'Every 3 weeks',
        days: 21,
    });
}

function addParagraph(key: string): void {
    asArray<string>(key).push(
        key === 'subscription_frequencies_json' ? 'Every 3 weeks' : '',
    );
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

function saveSettings(onSaved?: () => void): void {
    saving.value = true;
    // JSON list settings are sent as JSON strings: multipart (file upload) requests
    // would otherwise drop empty lists and turn numbers into strings.
    const jsonKeys = new Set(
        props.settings.filter((s) => s.type === 'json').map((s) => s.key),
    );
    const settingsPayload: Record<string, unknown> = {};
    for (const [key, value] of Object.entries(formState)) {
        settingsPayload[key] = jsonKeys.has(key)
            ? JSON.stringify(value ?? [])
            : value;
    }
    const payload: Record<string, unknown> = {
        settings: settingsPayload,
    };
    let hasFiles = false;
    for (const [settingKey, meta] of Object.entries(mediaUploadMap)) {
        const file = mediaFiles[settingKey];
        if (file) {
            payload[meta.field] = file;
            hasFiles = true;
        }
    }
    const desktopFiles: Record<number, File> = {};
    const mobileFiles: Record<number, File> = {};
    slideUploads.forEach((up, idx) => {
        if (up?.desktop_image) {
            desktopFiles[idx] = up.desktop_image;
        }
        if (up?.mobile_image) {
            mobileFiles[idx] = up.mobile_image;
        }
    });
    if (Object.keys(desktopFiles).length > 0) {
        payload.hero_slide_desktop = desktopFiles;
        hasFiles = true;
    }
    if (Object.keys(mobileFiles).length > 0) {
        payload.hero_slide_mobile = mobileFiles;
        hasFiles = true;
    }

    router.post(updateSettingsRoute.url(), payload as Record<string, never>, {
        forceFormData: hasFiles,
        preserveScroll: true,
        onError: (errors) => {
            const first = Object.values(errors)[0];
            toast.error(first || 'Could not save settings. Please check the form.');
        },
        onSuccess: () => {
            // Uploaded images get their final URL on the server: copy those values
            // back so the next save does not overwrite them with the old ones.
            for (const row of props.settings) {
                if (mediaUploadMap[row.key] || row.key === 'hero_slides_json') {
                    formState[row.key] = parseSettingValue(row);
                }
            }
            for (const key of Object.keys(mediaFiles)) {
                mediaFiles[key] = null;
                mediaPreviews[key] = null;
            }
            slideUploads.splice(
                0,
                slideUploads.length,
                ...heroSlides().map(() => emptySlideUpload()),
            );
            onSaved?.();
        },
        onFinish: () => {
            saving.value = false;
        },
    });
}

const secretKeys = ['smtp_password', 'wbjet_api_token'];
const sendingTest = ref(false);

// Saves the form first so the test uses exactly what is on screen.
function saveAndSendTest(url: string): void {
    saveSettings(() => {
        sendingTest.value = true;
        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    sendingTest.value = false;
                },
            },
        );
    });
}
</script>

<template>
    <Head title="Website CMS (A-Z)" />

    <div class="flex flex-1 flex-col gap-3.5 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Website CMS (A-Z Editor)
                </h1>
                <p class="text-xs text-muted-foreground">
                    Edit headings, colors, pricing/discount rules, Razorpay
                    &amp; legal copy synced live to the storefront.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Button size="sm" variant="outline" as-child>
                    <a :href="home.url()" target="_blank" rel="noopener">
                        <ExternalLink class="mr-1.5 size-3.5" />
                        Preview Site
                    </a>
                </Button>
                <Button size="sm" :disabled="saving" @click="saveSettings()">
                    <Save class="mr-1.5 size-3.5" />
                    {{ saving ? 'Saving...' : 'Save Changes' }}
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
            <aside
                class="flex flex-row gap-1 overflow-x-auto rounded-xl border bg-card p-2 lg:sticky lg:top-4 lg:col-span-3 lg:flex-col"
            >
                <Button
                    v-for="group in groups"
                    :key="group.id"
                    :variant="activeGroup === group.id ? 'default' : 'ghost'"
                    size="sm"
                    class="h-8 shrink-0 justify-start text-xs lg:w-full"
                    @click="activeGroup = group.id"
                >
                    {{ group.label }}
                </Button>
            </aside>

            <div class="space-y-3 lg:col-span-9">
                <!-- Settings Card -->

                <Card>
                    <CardHeader class="px-4 pt-3.5 pb-2">
                        <CardTitle class="text-base">
                            {{
                                groups.find((g) => g.id === activeGroup)
                                    ?.label ?? activeGroup
                            }}
                        </CardTitle>
                        <CardDescription class="text-xs">
                            Changes sync live to the Blade storefront right
                            after saving.
                        </CardDescription>
                    </CardHeader>
                    <CardContent
                        class="grid grid-cols-1 gap-2.5 md:grid-cols-6"
                    >
                        <div
                            v-for="row in activeSettings"
                            :key="row.key"
                            :class="[
                                'rounded-lg border p-3',
                                row.type === 'number'
                                    ? 'md:col-span-2'
                                    : row.type === 'text' ||
                                        row.type === 'color'
                                      ? 'md:col-span-3'
                                      : 'md:col-span-6',
                            ]"
                        >
                            <!-- Header Navigation Menu Editor -->
                            <div
                                v-if="row.key === 'header_menu_json'"
                                class="space-y-3"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <Label class="text-sm font-semibold">{{ row.label }}</Label>
                                        <p class="text-xs text-muted-foreground">Edit labels, links, ON/OFF status, and order of top navbar items.</p>
                                    </div>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        @click="
                                            (() => {
                                                const raw = formState.header_menu_json;
                                                const items = Array.isArray(raw) ? [...raw] : JSON.parse(String(raw || '[]'));
                                                items.push({ label: 'New Link', href: '#', visible: true, is_quiz: false });
                                                formState.header_menu_json = items;
                                            })()
                                        "
                                    >
                                        + Add Link
                                    </Button>
                                </div>
                                <div class="space-y-2">
                                    <div
                                        v-for="(item, idx) in (Array.isArray(formState.header_menu_json) ? formState.header_menu_json : JSON.parse(String(formState.header_menu_json || '[]')))"
                                        :key="idx"
                                        class="flex flex-wrap items-center gap-2 rounded-md border bg-muted/20 p-2"
                                    >
                                        <Input
                                            :model-value="item.label"
                                            placeholder="Label"
                                            class="h-8 w-36 text-xs"
                                            @update:model-value="
                                                (v) => {
                                                    const raw = formState.header_menu_json;
                                                    const items = Array.isArray(raw) ? [...raw] : JSON.parse(String(raw || '[]'));
                                                    items[idx] = { ...items[idx], label: String(v) };
                                                    formState.header_menu_json = items;
                                                }
                                            "
                                        />
                                        <Input
                                            :model-value="item.href"
                                            placeholder="#section or /url"
                                            class="h-8 w-36 font-mono text-xs"
                                            @update:model-value="
                                                (v) => {
                                                    const raw = formState.header_menu_json;
                                                    const items = Array.isArray(raw) ? [...raw] : JSON.parse(String(raw || '[]'));
                                                    items[idx] = { ...items[idx], href: String(v) };
                                                    formState.header_menu_json = items;
                                                }
                                            "
                                        />
                                        <button
                                            type="button"
                                            class="h-7 rounded-full px-2.5 text-[11px] font-bold transition"
                                            :class="
                                                item.visible !== false
                                                    ? 'bg-emerald-600 text-white'
                                                    : 'bg-muted text-muted-foreground'
                                            "
                                            @click="
                                                (() => {
                                                    const raw = formState.header_menu_json;
                                                    const items = Array.isArray(raw) ? [...raw] : JSON.parse(String(raw || '[]'));
                                                    items[idx] = { ...items[idx], visible: item.visible === false };
                                                    formState.header_menu_json = items;
                                                })()
                                            "
                                        >
                                            {{ item.visible !== false ? 'ON' : 'OFF' }}
                                        </button>
                                        <div class="ml-auto flex items-center gap-1">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                class="h-7 px-2 text-xs"
                                                :disabled="Number(idx) === 0"
                                                @click="
                                                    (() => {
                                                        const i = Number(idx);
                                                        const raw = formState.header_menu_json;
                                                        const items = Array.isArray(raw) ? [...raw] : JSON.parse(String(raw || '[]'));
                                                        if (i > 0) {
                                                            [items[i - 1], items[i]] = [items[i], items[i - 1]];
                                                            formState.header_menu_json = items;
                                                        }
                                                    })()
                                                "
                                            >
                                                ↑
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                class="h-7 px-2 text-xs"
                                                :disabled="Number(idx) === (Array.isArray(formState.header_menu_json) ? formState.header_menu_json : JSON.parse(String(formState.header_menu_json || '[]'))).length - 1"
                                                @click="
                                                    (() => {
                                                        const i = Number(idx);
                                                        const raw = formState.header_menu_json;
                                                        const items = Array.isArray(raw) ? [...raw] : JSON.parse(String(raw || '[]'));
                                                        if (i < items.length - 1) {
                                                            [items[i + 1], items[i]] = [items[i], items[i + 1]];
                                                            formState.header_menu_json = items;
                                                        }
                                                    })()
                                                "
                                            >
                                                ↓
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                class="h-7 px-2 text-xs text-destructive"
                                                @click="
                                                    (() => {
                                                        const raw = formState.header_menu_json;
                                                        const items = Array.isArray(raw) ? [...raw] : JSON.parse(String(raw || '[]'));
                                                        items.splice(idx, 1);
                                                        formState.header_menu_json = items;
                                                    })()
                                                "
                                            >
                                                ✕
                                            </Button>
                                        </div>
                                        <div
                                            v-if="!item.is_quiz"
                                            class="w-full space-y-1.5 border-l-2 pl-3 ml-1"
                                        >
                                            <p
                                                v-if="Array.isArray(item.children) && item.children.length"
                                                class="text-[11px] font-semibold text-muted-foreground"
                                            >
                                                Dropdown links
                                            </p>
                                            <div
                                                v-for="(child, cIdx) in (Array.isArray(item.children) ? item.children : [])"
                                                :key="cIdx"
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                <Input
                                                    :model-value="child.label"
                                                    placeholder="Label"
                                                    class="h-8 w-56 text-xs"
                                                    @update:model-value="(v) => updateMenuChild(Number(idx), Number(cIdx), { label: String(v) })"
                                                />
                                                <Input
                                                    :model-value="child.href"
                                                    placeholder="#section or /url"
                                                    class="h-8 w-36 font-mono text-xs"
                                                    @update:model-value="(v) => updateMenuChild(Number(idx), Number(cIdx), { href: String(v) })"
                                                />
                                                <button
                                                    type="button"
                                                    class="h-7 rounded-full px-2.5 text-[11px] font-bold transition"
                                                    :class="child.visible !== false ? 'bg-emerald-600 text-white' : 'bg-muted text-muted-foreground'"
                                                    @click="updateMenuChild(Number(idx), Number(cIdx), { visible: child.visible === false })"
                                                >
                                                    {{ child.visible !== false ? 'ON' : 'OFF' }}
                                                </button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    class="h-7 px-2 text-xs text-destructive"
                                                    @click="updateMenuChild(Number(idx), Number(cIdx), null)"
                                                >
                                                    ✕
                                                </Button>
                                            </div>
                                            <button
                                                type="button"
                                                class="text-[11px] font-semibold text-primary hover:underline"
                                                @click="addMenuChild(Number(idx))"
                                            >
                                                + Add dropdown link
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Boolean Toggle -->
                            <div
                                v-else-if="row.type === 'boolean'"
                                class="flex items-center justify-between gap-4"
                            >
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
                                    <p
                                        class="font-mono text-xs text-muted-foreground"
                                    >
                                        {{ row.key }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        :value="
                                            String(
                                                formState[row.key] || '#154734',
                                            )
                                        "
                                        class="h-9 w-14 cursor-pointer rounded border bg-background p-1"
                                        @input="
                                            formState[row.key] = (
                                                $event.target as HTMLInputElement
                                            ).value
                                        "
                                    />
                                    <Input
                                        :model-value="
                                            String(formState[row.key] ?? '')
                                        "
                                        class="w-36 font-mono text-xs"
                                        @update:model-value="
                                            (v) =>
                                                (formState[row.key] = String(v))
                                        "
                                    />
                                </div>
                            </div>

                            <!-- Hero Banner Slider -->
                            <div
                                v-else-if="row.key === 'hero_slides_json'"
                                class="space-y-3"
                            >
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <div>
                                        <Label class="text-sm font-semibold">{{
                                            row.label
                                        }}</Label>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            Full-width banner on the home page.
                                            Desktop image: 1920 × 700 px. Mobile
                                            image: 1080 × 1350 px (portrait).
                                            Text is optional: leave it empty if
                                            the text is already in the image.
                                            With no active slide, the classic
                                            hero below is shown.
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        class="shrink-0"
                                        @click="addHeroSlide"
                                    >
                                        <Plus class="mr-1 size-3.5" /> Add Slide
                                    </Button>
                                </div>
                                <p
                                    v-if="heroSlides().length === 0"
                                    class="rounded-md border border-dashed p-4 text-center text-xs text-muted-foreground"
                                >
                                    No slides yet. Click "Add Slide" to start.
                                </p>
                                <div
                                    v-for="(slide, idx) in heroSlides()"
                                    :key="idx"
                                    class="space-y-3 rounded-md border bg-muted/20 p-3"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <span class="text-sm font-semibold"
                                            >Slide {{ idx + 1 }}</span
                                        >
                                        <div class="flex items-center gap-1">
                                            <label
                                                class="mr-2 flex items-center gap-1.5 text-xs"
                                            >
                                                <input
                                                    v-model="slide.active"
                                                    type="checkbox"
                                                />
                                                Show on website
                                            </label>
                                            <Button
                                                size="icon-sm"
                                                variant="ghost"
                                                :disabled="idx === 0"
                                                aria-label="Move slide up"
                                                @click="moveHeroSlide(idx, -1)"
                                            >
                                                <ArrowUp class="size-4" />
                                            </Button>
                                            <Button
                                                size="icon-sm"
                                                variant="ghost"
                                                :disabled="
                                                    idx ===
                                                    heroSlides().length - 1
                                                "
                                                aria-label="Move slide down"
                                                @click="moveHeroSlide(idx, 1)"
                                            >
                                                <ArrowDown class="size-4" />
                                            </Button>
                                            <Button
                                                size="icon-sm"
                                                variant="ghost"
                                                aria-label="Delete slide"
                                                @click="removeHeroSlide(idx)"
                                            >
                                                <Trash2
                                                    class="size-4 text-destructive"
                                                />
                                            </Button>
                                        </div>
                                    </div>

                                    <div class="grid gap-3 md:grid-cols-3">
                                        <div
                                            v-for="img in [
                                                {
                                                    field: 'desktop_image' as const,
                                                    label: 'Desktop Image (required)',
                                                    box: 'aspect-[1920/700]',
                                                    span: 'md:col-span-2',
                                                },
                                                {
                                                    field: 'mobile_image' as const,
                                                    label: 'Mobile Image',
                                                    box: 'aspect-[4/5] max-h-48',
                                                    span: '',
                                                },
                                            ]"
                                            :key="img.field"
                                            :class="['space-y-1.5', img.span]"
                                        >
                                            <Label
                                                class="text-xs font-semibold"
                                                >{{ img.label }}</Label
                                            >
                                            <div
                                                :class="[
                                                    'relative overflow-hidden rounded-md border bg-background',
                                                    img.box,
                                                ]"
                                            >
                                                <img
                                                    v-if="
                                                        slideImageSrc(
                                                            idx,
                                                            img.field,
                                                        )
                                                    "
                                                    :src="
                                                        slideImageSrc(
                                                            idx,
                                                            img.field,
                                                        )
                                                    "
                                                    :alt="img.label"
                                                    class="size-full object-cover"
                                                />
                                                <span
                                                    v-else
                                                    class="absolute inset-0 flex items-center justify-center p-2 text-center text-[11px] text-muted-foreground"
                                                >
                                                    {{
                                                        img.field ===
                                                        'mobile_image'
                                                            ? 'Empty: desktop image is used on phones'
                                                            : 'No image yet'
                                                    }}
                                                </span>
                                            </div>
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <label
                                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border bg-secondary px-2.5 py-1.5 text-xs font-medium hover:bg-secondary/80"
                                                >
                                                    <Upload class="size-3.5" />
                                                    Upload
                                                    <input
                                                        type="file"
                                                        accept="image/png,image/jpeg,image/webp"
                                                        class="hidden"
                                                        @change="
                                                            onSlideImageSelected(
                                                                idx,
                                                                img.field,
                                                                $event,
                                                            )
                                                        "
                                                    />
                                                </label>
                                                <Button
                                                    v-if="
                                                        slideImageSrc(
                                                            idx,
                                                            img.field,
                                                        )
                                                    "
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    class="h-7 text-xs"
                                                    @click="
                                                        clearSlideImage(
                                                            idx,
                                                            img.field,
                                                        )
                                                    "
                                                >
                                                    Remove
                                                </Button>
                                                <span
                                                    v-if="
                                                        slideUploads[idx]?.[
                                                            img.field
                                                        ]
                                                    "
                                                    class="text-[11px] text-amber-600"
                                                    >Click Save to upload</span
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid gap-2 md:grid-cols-2">
                                        <Input
                                            v-model="slide.title"
                                            placeholder="Heading (e.g. Your 11 AM café break,)"
                                        />
                                        <Input
                                            v-model="slide.title_italic"
                                            placeholder="Highlighted italic words (e.g. at home.)"
                                        />
                                        <textarea
                                            v-model="slide.subtitle"
                                            rows="2"
                                            placeholder="Short description (optional)"
                                            class="w-full rounded-md border bg-background px-3 py-2 text-sm md:col-span-2"
                                        />
                                        <Input
                                            v-model="slide.button_label"
                                            placeholder="Button text (e.g. Shop Now)"
                                        />
                                        <Input
                                            v-model="slide.button_link"
                                            placeholder="Button link (e.g. /blends, /custom-pack, /product/torino-cacao)"
                                        />
                                        <Input
                                            v-model="slide.alt"
                                            placeholder="Image description for Google / screen readers"
                                            class="md:col-span-2"
                                        />
                                    </div>
                                    <div
                                        class="flex flex-wrap items-center gap-4 text-xs"
                                    >
                                        <label class="flex items-center gap-2">
                                            Text position
                                            <select
                                                v-model="slide.text_position"
                                                class="rounded-md border bg-background px-2 py-1 text-xs"
                                            >
                                                <option value="left">
                                                    Left
                                                </option>
                                                <option value="center">
                                                    Center
                                                </option>
                                                <option value="right">
                                                    Right
                                                </option>
                                            </select>
                                        </label>
                                        <label class="flex items-center gap-2">
                                            Text colour
                                            <select
                                                v-model="slide.text_theme"
                                                class="rounded-md border bg-background px-2 py-1 text-xs"
                                            >
                                                <option value="light">
                                                    White (for dark images)
                                                </option>
                                                <option value="dark">
                                                    Dark (for light images)
                                                </option>
                                            </select>
                                        </label>
                                        <span class="text-muted-foreground"
                                            >Link with no text at all: the whole
                                            banner becomes clickable.</span
                                        >
                                    </div>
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
                                        <Plus class="mr-1 size-3.5" /> Add
                                        Pillar
                                    </Button>
                                </div>
                                <div
                                    v-for="(item, idx) in asArray<TrustPillar>(
                                        row.key,
                                    )"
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
                                        <label
                                            class="flex items-center gap-1 text-xs"
                                        >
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
                                            <Trash2
                                                class="size-4 text-destructive"
                                            />
                                        </Button>
                                    </div>
                                </div>
                            </div>

                            <!-- Pack Options JSON -->
                            <div
                                v-else-if="row.key === 'pack_options_json'"
                                class="space-y-2.5"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <div>
                                        <Label class="text-sm font-semibold">
                                            Single &amp; Group Pack Sizes
                                            (Product Cards)
                                        </Label>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            Set Pod Count &amp; Pack Discount
                                            (%).
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        @click="addPackOption"
                                    >
                                        <Plus class="mr-1 size-3.5" /> Add Pack
                                        Size
                                    </Button>
                                </div>
                                <div
                                    v-for="(item, idx) in asArray<PackOption>(
                                        row.key,
                                    )"
                                    :key="idx"
                                    class="grid items-end gap-2 rounded-md border bg-muted/20 p-2.5 md:grid-cols-12"
                                >
                                    <div class="md:col-span-2">
                                        <Label class="text-xs">Pods</Label>
                                        <Input
                                            :model-value="item.n"
                                            type="number"
                                            min="5"
                                            @update:model-value="
                                                (v) =>
                                                    updatePackPods(
                                                        item,
                                                        Number(v),
                                                    )
                                            "
                                        />
                                    </div>
                                    <div class="md:col-span-3">
                                        <Label class="text-xs"
                                            >Pack Discount (%)</Label
                                        >
                                        <Input
                                            :model-value="packDiscountPct(item)"
                                            type="number"
                                            min="0"
                                            max="80"
                                            @update:model-value="
                                                (v) =>
                                                    updatePackDiscountPct(
                                                        item,
                                                        Number(v),
                                                    )
                                            "
                                        />
                                    </div>
                                    <div class="md:col-span-3">
                                        <Label class="text-xs"
                                            >Badge Text</Label
                                        >
                                        <Input v-model="item.disc" />
                                    </div>
                                    <div class="md:col-span-3">
                                        <p class="text-[11px] font-semibold">
                                            Effective Total Off:
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ packDiscountPct(item) }}% pack +
                                            {{
                                                Number(
                                                    item.n <= 10
                                                        ? formState.subscription_discount_percent
                                                        : formState.subscription_group_discount_percent,
                                                ) || 0
                                            }}% sub =
                                            <strong class="text-emerald-700"
                                                >{{
                                                    Math.round(
                                                        (1 -
                                                            (1 -
                                                                packDiscountPct(
                                                                    item,
                                                                ) /
                                                                    100) *
                                                                (1 -
                                                                    (Number(
                                                                        item.n <=
                                                                            10
                                                                            ? formState.subscription_discount_percent
                                                                            : formState.subscription_group_discount_percent,
                                                                    ) || 0) /
                                                                        100)) *
                                                            100,
                                                    )
                                                }}% off</strong
                                            >
                                        </p>
                                    </div>
                                    <div class="flex justify-end md:col-span-1">
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            @click="removeItem(row.key, idx)"
                                        >
                                            <Trash2
                                                class="size-4 text-destructive"
                                            />
                                        </Button>
                                    </div>
                                </div>
                            </div>

                            <!-- Builder Box Tiers JSON -->
                            <div
                                v-else-if="row.key === 'builder_sizes_json'"
                                class="space-y-2.5"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <div>
                                        <Label class="text-sm font-semibold">
                                            Custom Pack Builder Tiers (#builder)
                                        </Label>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            Set Box Capsules &amp; Tier Discount
                                            (%). Capsules must be in multiples
                                            of 10. If customer subscribes,
                                            Custom Sub % stacks on top.
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        @click="addBuilderSize"
                                    >
                                        <Plus class="mr-1 size-3.5" /> Add Box
                                        Tier
                                    </Button>
                                </div>
                                <div
                                    v-for="(item, idx) in asArray<BuilderSize>(
                                        row.key,
                                    )"
                                    :key="idx"
                                    class="grid items-end gap-2 rounded-md border bg-muted/20 p-2.5 md:grid-cols-12"
                                >
                                    <div class="md:col-span-2">
                                        <Label class="text-xs">Capsules</Label>
                                        <Input
                                            v-model.number="item.n"
                                            type="number"
                                            min="10"
                                            step="10"
                                        />
                                    </div>
                                    <div class="md:col-span-3">
                                        <Label class="text-xs"
                                            >Box Discount (%)</Label
                                        >
                                        <Input
                                            :model-value="
                                                Math.round((item.d || 0) * 100)
                                            "
                                            type="number"
                                            min="0"
                                            max="80"
                                            @update:model-value="
                                                (v) =>
                                                    (item.d =
                                                        Math.max(
                                                            0,
                                                            Math.min(
                                                                80,
                                                                Number(v) || 0,
                                                            ),
                                                        ) / 100)
                                            "
                                        />
                                    </div>
                                    <div class="md:col-span-3">
                                        <Label class="text-xs"
                                            >Tier Label</Label
                                        >
                                        <Input v-model="item.label" />
                                    </div>
                                    <div class="md:col-span-3">
                                        <p class="text-[11px] font-semibold">
                                            Box Tier Discount:
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            <strong class="text-emerald-700"
                                                >{{
                                                    Math.round(
                                                        (item.d || 0) * 100,
                                                    )
                                                }}% off</strong
                                            >
                                            on {{ item.n }}-capsule box
                                        </p>
                                    </div>
                                    <div class="flex justify-end md:col-span-1">
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            @click="removeItem(row.key, idx)"
                                        >
                                            <Trash2
                                                class="size-4 text-destructive"
                                            />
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
                                    v-for="(item, idx) in asArray<WhyPillar>(
                                        row.key,
                                    )"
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
                                            <Trash2
                                                class="size-4 text-destructive"
                                            />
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
                                    v-for="(item, idx) in asArray<SustainCard>(
                                        row.key,
                                    )"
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
                                            <Trash2
                                                class="size-4 text-destructive"
                                            />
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
                                        <Plus class="mr-1 size-3.5" /> Add
                                        Section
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
                                            <Trash2
                                                class="size-4 text-destructive"
                                            />
                                        </Button>
                                    </div>
                                    <textarea
                                        v-model="sec.body"
                                        rows="3"
                                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    />
                                </div>
                            </div>

                            <!-- Subscription Delivery Frequencies (Dropdown Options) -->
                            <div
                                v-else-if="
                                    row.key === 'subscription_frequencies_json'
                                "
                                class="space-y-3"
                            >
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <div>
                                        <Label class="text-sm font-semibold">{{
                                            row.label
                                        }}</Label>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            Controls the Subscribe &amp; Save
                                            delivery dropdown across Home
                                            Product Cards, Product Detail,
                                            Custom Pack Builder, Quiz, and Cart.
                                            4 weeks is always pre-selected.
                                            "Custom pack %" is the subscription
                                            discount for custom packs at that
                                            frequency (decimals like 12.5 are
                                            fine); leave it blank to use the
                                            default custom pack %.
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        @click="addSubFreq"
                                    >
                                        <Plus class="mr-1 size-3.5" /> Add
                                        Frequency
                                    </Button>
                                </div>
                                <div
                                    v-for="(freq, idx) in asArray<unknown>(
                                        row.key,
                                    )"
                                    :key="idx"
                                    class="flex flex-wrap items-center gap-2"
                                >
                                    <Input
                                        :model-value="
                                            normalizeSubFreq(freq).label
                                        "
                                        placeholder="Label (e.g. Fortnightly, Every 2 weeks)"
                                        class="min-w-48 flex-1"
                                        @update:model-value="
                                            updateSubFreq(idx, 'label', $event)
                                        "
                                    />
                                    <div class="flex items-center gap-1.5">
                                        <Input
                                            :model-value="
                                                normalizeSubFreq(freq).days
                                            "
                                            type="number"
                                            min="1"
                                            class="w-20"
                                            @update:model-value="
                                                updateSubFreq(
                                                    idx,
                                                    'days',
                                                    $event,
                                                )
                                            "
                                        />
                                        <span
                                            class="text-xs whitespace-nowrap text-muted-foreground"
                                            >days</span
                                        >
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <Input
                                            :model-value="
                                                normalizeSubFreq(freq)
                                                    .builder_pct ?? ''
                                            "
                                            type="number"
                                            min="0"
                                            max="80"
                                            step="0.1"
                                            class="w-20"
                                            :aria-label="`Custom pack discount % for ${normalizeSubFreq(freq).label}`"
                                            :placeholder="
                                                String(
                                                    formState.subscription_builder_discount_percent ??
                                                        10,
                                                )
                                            "
                                            @update:model-value="
                                                updateSubFreq(
                                                    idx,
                                                    'builder_pct',
                                                    $event,
                                                )
                                            "
                                        />
                                        <span
                                            class="text-xs whitespace-nowrap text-muted-foreground"
                                            >% custom pack</span
                                        >
                                    </div>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        @click="removeItem(row.key, idx)"
                                    >
                                        <Trash2
                                            class="size-4 text-destructive"
                                        />
                                    </Button>
                                </div>
                            </div>

                            <!-- String Array JSON (Story Paragraphs) -->
                            <div
                                v-else-if="
                                    row.key === 'story_paragraphs_json' ||
                                    row.key === 'coffee_story_paragraphs_json'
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
                                        <Trash2
                                            class="size-4 text-destructive"
                                        />
                                    </Button>
                                </div>
                            </div>

                            <!-- Textarea -->
                            <div
                                v-else-if="row.type === 'textarea'"
                                class="space-y-2"
                            >
                                <div
                                    class="flex items-baseline justify-between"
                                >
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

                            <!-- Default Theme Dropdown -->
                            <div
                                v-else-if="row.key === 'default_theme'"
                                class="space-y-2"
                            >
                                <div
                                    class="flex items-baseline justify-between"
                                >
                                    <Label class="text-sm font-semibold">{{
                                        row.label
                                    }}</Label>
                                    <span
                                        class="font-mono text-xs text-muted-foreground"
                                        >{{ row.key }}</span
                                    >
                                </div>
                                <select
                                    :value="
                                        String(formState[row.key] || 'light')
                                    "
                                    class="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                    @change="
                                        formState[row.key] = (
                                            $event.target as HTMLSelectElement
                                        ).value
                                    "
                                >
                                    <option value="light">
                                        Day / Light Mode
                                    </option>
                                    <option value="dark">
                                        Night / Dark Mode
                                    </option>
                                    <option value="system">
                                        Match Visitor Device
                                    </option>
                                </select>
                            </div>

                            <!-- Media Upload Helper (Hero, Day/Night Logo, Favicon) -->
                            <div
                                v-else-if="mediaUploadMap[row.key]"
                                class="space-y-3"
                            >
                                <div
                                    class="flex items-baseline justify-between gap-2"
                                >
                                    <Label class="text-sm font-semibold">{{
                                        row.label
                                    }}</Label>
                                    <span
                                        class="font-mono text-xs text-muted-foreground"
                                        >{{
                                            mediaUploadMap[row.key].hint
                                        }}</span
                                    >
                                </div>
                                <div class="flex flex-col gap-3 sm:flex-row">
                                    <Input
                                        :model-value="
                                            String(formState[row.key] ?? '')
                                        "
                                        :placeholder="
                                            mediaUploadMap[row.key].placeholder
                                        "
                                        class="flex-1"
                                        @update:model-value="
                                            (v) =>
                                                (formState[row.key] = String(v))
                                        "
                                    />
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-2 rounded-md border bg-secondary px-3 py-2 text-xs font-medium hover:bg-secondary/80"
                                    >
                                        <Upload class="size-4" />
                                        Upload Image
                                        <input
                                            type="file"
                                            accept="image/*,.ico,.svg"
                                            class="hidden"
                                            @change="
                                                onMediaFileSelected(
                                                    row.key,
                                                    $event,
                                                )
                                            "
                                        />
                                    </label>
                                    <Button
                                        v-if="
                                            mediaPreviews[row.key] ||
                                            formState[row.key]
                                        "
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        @click="clearMediaSetting(row.key)"
                                    >
                                        Clear
                                    </Button>
                                </div>
                                <div
                                    v-if="
                                        mediaPreviews[row.key] ||
                                        formState[row.key]
                                    "
                                    class="inline-flex rounded-lg border p-3"
                                    :class="
                                        mediaUploadMap[row.key].darkPreview
                                            ? 'bg-[#0D1913]'
                                            : 'bg-white'
                                    "
                                >
                                    <img
                                        :src="
                                            mediaPreviews[row.key] ||
                                            String(formState[row.key] || '')
                                        "
                                        :alt="row.label"
                                        :class="
                                            mediaUploadMap[row.key].isFavicon
                                                ? 'size-10 object-contain'
                                                : 'h-16 max-w-xs object-contain'
                                        "
                                    />
                                </div>
                            </div>

                            <!-- SMTP encryption -->
                            <div
                                v-else-if="row.key === 'smtp_encryption'"
                                class="space-y-2"
                            >
                                <Label class="text-sm font-semibold">{{
                                    row.label
                                }}</Label>
                                <select
                                    :value="String(formState[row.key] || 'tls')"
                                    class="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                    @change="
                                        formState[row.key] = (
                                            $event.target as HTMLSelectElement
                                        ).value
                                    "
                                >
                                    <option value="tls">TLS (port 587)</option>
                                    <option value="ssl">SSL (port 465)</option>
                                </select>
                                <p
                                    v-if="row.description"
                                    class="text-[11px] text-muted-foreground"
                                >
                                    {{ row.description }}
                                </p>
                            </div>

                            <!-- Standard Text / Number Input -->
                            <div v-else class="min-w-0 space-y-2">
                                <div
                                    class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1"
                                >
                                    <Label class="text-sm font-semibold">{{
                                        row.label
                                    }}</Label>
                                    <span
                                        class="min-w-0 font-mono text-xs break-all text-muted-foreground"
                                        >{{ row.key }}</span
                                    >
                                </div>
                                <Input
                                    :type="
                                        row.type === 'number'
                                            ? 'number'
                                            : secretKeys.includes(row.key)
                                              ? 'password'
                                              : 'text'
                                    "
                                    :autocomplete="
                                        secretKeys.includes(row.key)
                                            ? 'new-password'
                                            : undefined
                                    "
                                    :model-value="
                                        String(formState[row.key] ?? '')
                                    "
                                    @update:model-value="
                                        (v) => (formState[row.key] = v)
                                    "
                                />
                                <p
                                    v-if="row.description"
                                    class="text-[11px] text-muted-foreground"
                                >
                                    {{ row.description }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card v-if="activeGroup === 'email'">
                    <CardContent
                        class="flex flex-col gap-3 pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="text-xs text-muted-foreground">
                            <p class="text-sm font-semibold text-foreground">
                                Check the setup
                            </p>
                            Saves these settings and sends a test email to the
                            "Send Inquiries To" address. Inquiries are always
                            kept in Admin &gt; Inquiries, even if email fails.
                        </div>
                        <Button
                            size="sm"
                            variant="outline"
                            class="shrink-0"
                            :disabled="saving || sendingTest"
                            @click="saveAndSendTest(testMailRoute.url())"
                        >
                            {{
                                sendingTest
                                    ? 'Sending...'
                                    : 'Save & Send Test Email'
                            }}
                        </Button>
                    </CardContent>
                </Card>

                <Card v-if="activeGroup === 'whatsapp_orders'">
                    <CardContent
                        class="flex flex-col gap-3 pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="text-xs text-muted-foreground">
                            <p class="text-sm font-semibold text-foreground">
                                Check the templates
                            </p>
                            Saves these settings and sends every message that is
                            switched on, with sample data, to the Test Mobile
                            Number from the WhatsApp OTP tab. A template that is
                            not approved yet is reported by name.
                        </div>
                        <Button
                            size="sm"
                            variant="outline"
                            class="shrink-0"
                            :disabled="saving || sendingTest"
                            @click="
                                saveAndSendTest(testWhatsAppOrdersRoute.url())
                            "
                        >
                            {{
                                sendingTest
                                    ? 'Sending...'
                                    : 'Save & Send Test Messages'
                            }}
                        </Button>
                    </CardContent>
                </Card>

                <Card v-if="activeGroup === 'whatsapp_otp'">
                    <CardContent
                        class="flex flex-col gap-3 pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="text-xs text-muted-foreground">
                            <p class="text-sm font-semibold text-foreground">
                                Check the setup
                            </p>
                            Saves these settings and sends a sample OTP to the
                            Test Mobile Number. It works even while the switch
                            above is off, so test first and then turn it on.
                        </div>
                        <Button
                            size="sm"
                            variant="outline"
                            class="shrink-0"
                            :disabled="saving || sendingTest"
                            @click="saveAndSendTest(testWhatsAppRoute.url())"
                        >
                            {{
                                sendingTest
                                    ? 'Sending...'
                                    : 'Save & Send Test OTP'
                            }}
                        </Button>
                    </CardContent>
                </Card>

                <div v-if="advancedTextSettings.length > 0" class="space-y-2.5">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="text-xs"
                        @click="showAdvancedText = !showAdvancedText"
                    >
                        {{
                            showAdvancedText
                                ? 'Hide Advanced Page Text & Labels'
                                : `Customize Page Text & Labels (${advancedTextSettings.length})`
                        }}
                    </Button>

                    <Card v-if="showAdvancedText">
                        <CardContent
                            class="grid grid-cols-1 gap-2.5 md:grid-cols-2"
                        >
                            <div
                                v-for="row in advancedTextSettings"
                                :key="row.key"
                                class="space-y-1.5 rounded-lg border p-3"
                            >
                                <Label class="text-xs font-semibold">{{
                                    row.label
                                }}</Label>
                                <textarea
                                    v-if="row.type === 'textarea'"
                                    :value="String(formState[row.key] ?? '')"
                                    rows="2"
                                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    @input="
                                        formState[row.key] = (
                                            $event.target as HTMLTextAreaElement
                                        ).value
                                    "
                                />
                                <Input
                                    v-else
                                    :model-value="
                                        String(formState[row.key] ?? '')
                                    "
                                    @update:model-value="
                                        (v) => (formState[row.key] = v)
                                    "
                                />
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>

        <FormErrors :errors="pageErrors" />

        <div class="flex justify-end">
            <Button size="lg" :disabled="saving" @click="saveSettings()">
                <Save class="mr-2 size-4" />
                {{ saving ? 'Saving Changes...' : 'Save Website Settings' }}
            </Button>
        </div>
    </div>
</template>
