<script setup lang="ts">
import { toast } from 'vue-sonner';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, RotateCcw, Search, Trash2, Upload } from '@lucide/vue';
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
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type PaginatedResponse, visitAdminTable } from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { blends as blendsIndexRoute } from '@/routes/admin';
import { destroy, store, update } from '@/routes/admin/blends';

type BundleItemRow = {
    blend_id: number;
    name: string;
    qty: number;
};

type PackSizeRow = {
    pieces: number;
    price: number;
    mrp: number | null;
};

type SubPlanRow = {
    label: string;
    discount_percent: number;
    active: boolean;
};

type SingleBlendOption = {
    id: number;
    name: string;
    price: number;
    pieces_count: number;
};

type BlendRow = {
    id: number;
    slug: string;
    product_type?: 'single' | 'bundle' | 'beans';
    name: string;
    color: string;
    price: number;
    pieces_count?: number;
    mrp?: number | null;
    pack_sizes?: PackSizeRow[] | null;
    bundle_items?: BundleItemRow[] | null;
    sub_plans?: SubPlanRow[] | null;
    intensity: number;
    roast: string;
    tasting_notes: string;
    description: string;
    in_stock: boolean;
    is_active: boolean;
    allow_in_builder: boolean;
    allow_subscription: boolean;
    tag: string;
    bg_class: string;
    image_url: string | null;
    gallery_images: string[] | null;
    serve_labels: string[];
    serve_icons: string[];
    quiz_key: string | null;
    quiz_badge: string | null;
    quiz_notes: string | null;
    quiz_desc: string | null;
    sort_order: number;
};

type BlendFilters = {
    search: string;
    status: string;
    stock: string;
    roast: string;
    sort: string;
    per_page: number;
};

const props = defineProps<{
    blends: PaginatedResponse<BlendRow>;
    singleBlends: SingleBlendOption[];
    roasts: string[];
    stats: {
        total: number;
        active: number;
        in_stock: number;
        sold_out: number;
    };
    filters: BlendFilters;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Products & Blends', href: blendsIndexRoute() },
        ],
    },
});

const filterForm = reactive<BlendFilters>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    stock: props.filters.stock ?? 'all',
    roast: props.filters.roast ?? 'all',
    sort: props.filters.sort ?? 'sort_order',
    per_page: props.filters.per_page ?? 15,
});

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    visitAdminTable(blendsIndexRoute.url(), { ...filterForm, page });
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
    filterForm.stock = 'all';
    filterForm.roast = 'all';
    filterForm.sort = 'sort_order';
    filterForm.per_page = 15;
    applyFilters(1);
}

const serveOptions = [
    { icon: 'espresso', label: 'Espresso (40ml)', img: '/images/serving-icons/Espresso.png' },
    { icon: 'lungo', label: 'Lungo (110ml)', img: '/images/serving-icons/Lungo.png' },
    { icon: 'cappuccino', label: 'Cappuccino', img: '/images/serving-icons/Cappuccino.png' },
    { icon: 'latte', label: 'Latte', img: '/images/serving-icons/Latte.png' },
    { icon: 'flat-white', label: 'Flat White', img: '/images/serving-icons/Flat White.png' },
    { icon: 'iced-americano', label: 'Iced Americano', img: '/images/serving-icons/Iced Americano.png' },
    { icon: 'iced-latte', label: 'Iced Latte', img: '/images/serving-icons/Iced Latte.png' },
];

const bgClasses = [
    { value: 'img-box1', label: 'Espresso Roast Gradient (Box 1)' },
    { value: 'img-box2', label: 'Biscotti Gold Gradient (Box 2)' },
    { value: 'img-box3', label: 'Lisboa Glaze Caramel (Box 3)' },
    { value: 'img-box4', label: 'Sidamo Berry Ruby (Box 4)' },
    { value: 'img-box5', label: 'Andes Tostado Earth (Box 5)' },
];

const modalOpen = ref(false);
const editingBlendId = ref<number | null>(null);
const previewUrl = ref<string | null>(null);
const galleryPreviews = ref<string[]>([]);
const newGalleryUrl = ref('');

const defaultSubPlans = (): SubPlanRow[] => [
    { label: 'Every 2 weeks', discount_percent: 15, active: true },
    { label: 'Every 4 weeks', discount_percent: 10, active: true },
    { label: 'Every 8 weeks', discount_percent: 5, active: true },
];

const form = useForm<{
    slug: string;
    product_type: 'single' | 'bundle' | 'beans';
    name: string;
    color: string;
    price: number;
    pieces_count: number;
    mrp: number | null;
    pack_sizes: PackSizeRow[];
    intensity: number;
    roast: string;
    tasting_notes: string;
    description: string;
    in_stock: boolean;
    is_active: boolean;
    allow_in_builder: boolean;
    allow_subscription: boolean;
    bundle_items: BundleItemRow[];
    sub_plans: SubPlanRow[];
    tag: string;
    bg_class: string;
    image_url: string;
    gallery_images: string[];
    gallery_files: File[];
    serve_labels: string[];
    serve_icons: string[];
    quiz_key: string;
    quiz_badge: string;
    quiz_notes: string;
    quiz_desc: string;
    sort_order: number;
    image: File | null;
}>({
    slug: '',
    product_type: 'single',
    name: '',
    color: '#202B24',
    price: 499,
    pieces_count: 10,
    mrp: 599,
    pack_sizes: [],
    intensity: 8,
    roast: 'Medium Dark Roast',
    tasting_notes: '',
    description: '',
    in_stock: true,
    is_active: true,
    allow_in_builder: true,
    allow_subscription: true,
    bundle_items: [],
    sub_plans: defaultSubPlans(),
    tag: 'Signature',
    bg_class: 'img-box1',
    image_url: '',
    gallery_images: [],
    gallery_files: [],
    serve_labels: ['Espresso (40ml)', 'Lungo (110ml)'],
    serve_icons: ['espresso', 'lungo'],
    quiz_key: '',
    quiz_badge: '',
    quiz_notes: '',
    quiz_desc: '',
    sort_order: 1,
    image: null,
});

function openCreate(): void {
    editingBlendId.value = null;
    previewUrl.value = null;
    galleryPreviews.value = [];
    newGalleryUrl.value = '';
    form.reset();
    form.product_type = 'single';
    form.pieces_count = 10;
    form.mrp = 599;
    form.pack_sizes = [];
    form.bundle_items = [];
    form.sub_plans = defaultSubPlans();
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(blend: BlendRow): void {
    editingBlendId.value = blend.id;
    previewUrl.value = blend.image_url;
    galleryPreviews.value = [];
    newGalleryUrl.value = '';
    form.clearErrors();
    form.slug = blend.slug;
    form.product_type = blend.product_type ?? 'single';
    form.name = blend.name;
    form.color = blend.color;
    form.price = blend.price;
    form.pieces_count = blend.pieces_count ?? 10;
    form.mrp = blend.mrp ?? null;
    form.pack_sizes = (blend.pack_sizes ?? []).map((ps) => ({ ...ps }));
    form.intensity = blend.intensity;
    form.roast = blend.roast;
    form.tasting_notes = blend.tasting_notes;
    form.description = blend.description;
    form.in_stock = blend.in_stock;
    form.is_active = blend.is_active;
    form.allow_in_builder = blend.allow_in_builder ?? true;
    form.allow_subscription = blend.allow_subscription ?? true;
    form.bundle_items = (blend.bundle_items ?? []).map((bi) => ({ ...bi }));
    form.sub_plans =
        blend.sub_plans && blend.sub_plans.length > 0
            ? blend.sub_plans.map((sp) => ({ ...sp }))
            : defaultSubPlans();
    form.tag = blend.tag;
    form.bg_class = blend.bg_class;
    form.image_url = blend.image_url ?? '';
    form.gallery_images = [...(blend.gallery_images ?? [])];
    form.gallery_files = [];
    form.serve_labels = [...(blend.serve_labels ?? ['Espresso (40ml)'])];
    form.serve_icons = [...(blend.serve_icons ?? ['espresso'])];
    form.quiz_key = blend.quiz_key ?? '';
    form.quiz_badge = blend.quiz_badge ?? '';
    form.quiz_notes = blend.quiz_notes ?? '';
    form.quiz_desc = blend.quiz_desc ?? '';
    form.sort_order = blend.sort_order;
    form.image = null;
    modalOpen.value = true;
}

// Coffee beans: 250g main pack plus 500g and 1kg packs (about 5% and 10% cheaper per gram).
function selectBeans(): void {
    const wasBeans = form.product_type === 'beans';
    form.product_type = 'beans';
    form.allow_in_builder = false;
    if (wasBeans) {
        return;
    }
    form.pieces_count = 250;
    const perGram = (Number(form.price) || 0) / 250;
    form.pack_sizes = [
        { pieces: 500, price: Math.max(50, Math.round(perGram * 500 * 0.95)), mrp: null },
        { pieces: 1000, price: Math.max(50, Math.round(perGram * 1000 * 0.9)), mrp: null },
    ];
}

function selectCapsules(type: 'single' | 'bundle'): void {
    if (form.product_type === 'beans') {
        form.pieces_count = 10;
        form.pack_sizes = [];
    }
    form.product_type = type;
}

function unitLabel(n: number | string | null | undefined): string {
    const v = Number(n) || 0;
    if (form.product_type !== 'beans') {
        return `${v} capsules`;
    }
    return v >= 1000 && v % 1000 === 0 ? `${v / 1000}kg` : `${v}g`;
}

function addPackSize(): void {
    const used = new Set([
        Number(form.pieces_count) || 10,
        ...form.pack_sizes.map((ps) => Number(ps.pieces)),
    ]);
    const base = Number(form.pieces_count) || 10;
    let pieces = base * 3;
    while (used.has(pieces)) {
        pieces += base;
    }
    const perCapsule = (Number(form.price) || 0) / base;
    const perCapsuleMrp = (Number(form.mrp) || 0) / base;
    form.pack_sizes.push({
        pieces,
        price: Math.max(50, Math.round(perCapsule * pieces * 0.9)),
        mrp: perCapsuleMrp > 0 ? Math.round(perCapsuleMrp * pieces) : null,
    });
}

function removePackSize(idx: number): void {
    form.pack_sizes.splice(idx, 1);
}

function packDiscountPercent(ps: PackSizeRow): number {
    const mrp = Number(ps.mrp) || 0;
    const sale = Number(ps.price) || 0;
    if (mrp <= 0 || sale <= 0 || sale >= mrp) {
        return 0;
    }
    return Math.round(((mrp - sale) / mrp) * 100);
}

function packPerCapsule(ps: PackSizeRow): string {
    const pieces = Number(ps.pieces) || 0;
    if (pieces <= 0) {
        return '0';
    }
    return form.product_type === 'beans'
        ? `${((Number(ps.price) / pieces) * 100).toFixed(1)} per 100g`
        : `${(Number(ps.price) / pieces).toFixed(1)} per capsule`;
}

// Saving of a bigger pack against the main pack's price per unit (shown on the storefront as "Save x%").
function packBulkSave(ps: PackSizeRow): number {
    const base = (Number(form.price) || 0) / (Number(form.pieces_count) || 1);
    const per = (Number(ps.price) || 0) / (Number(ps.pieces) || 1);
    return base > 0 && per > 0 && per < base ? Math.round((1 - per / base) * 100) : 0;
}

function addSubPlan(): void {
    form.sub_plans.push({ label: 'Every 6 weeks', discount_percent: 8, active: true });
}

function removeSubPlan(idx: number): void {
    form.sub_plans.splice(idx, 1);
}

function toggleBundleBlend(sb: SingleBlendOption): void {
    const idx = form.bundle_items.findIndex((bi) => bi.blend_id === sb.id);
    if (idx !== -1) {
        form.bundle_items.splice(idx, 1);
    } else {
        form.bundle_items.push({
            blend_id: sb.id,
            name: sb.name,
            qty: sb.pieces_count || 10,
        });
    }
    syncBundlePieces();
}

function syncBundlePieces(): void {
    if (form.product_type === 'bundle' && form.bundle_items.length > 0) {
        form.pieces_count = form.bundle_items.reduce(
            (sum, bi) => sum + Math.max(1, Number(bi.qty) || 0),
            0,
        );
    }
}

function liveDiscountPercent(): number {
    const mrp = Number(form.mrp) || 0;
    const sale = Number(form.price) || 0;
    if (mrp <= 0 || sale <= 0 || sale >= mrp) {
        return 0;
    }
    return Math.round(((mrp - sale) / mrp) * 100);
}

function toggleServe(icon: string, label: string, checked: boolean): void {
    if (checked) {
        if (!form.serve_icons.includes(icon)) {
            form.serve_icons.push(icon);
            form.serve_labels.push(label);
        }
    } else if (form.serve_icons.length > 1) {
        const idx = form.serve_icons.indexOf(icon);
        if (idx !== -1) {
            form.serve_icons.splice(idx, 1);
            form.serve_labels.splice(idx, 1);
        }
    }
}

function onFileChange(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.image = file;
    previewUrl.value = file
        ? URL.createObjectURL(file)
        : form.image_url || null;
}

function onGalleryFilesChange(event: Event): void {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);
    if (files.length === 0) {
        return;
    }
    form.gallery_files.push(...files);
    galleryPreviews.value.push(...files.map((f) => URL.createObjectURL(f)));
}

function addGalleryUrl(): void {
    const clean = newGalleryUrl.value.trim();
    if (!clean) {
        return;
    }
    form.gallery_images.push(clean);
    newGalleryUrl.value = '';
}

function removeSavedGalleryImage(idx: number): void {
    form.gallery_images.splice(idx, 1);
}

function removeQueuedGalleryFile(idx: number): void {
    form.gallery_files.splice(idx, 1);
    galleryPreviews.value.splice(idx, 1);
}

function submitForm(): void {
    const url = editingBlendId.value
        ? update.url(editingBlendId.value)
        : store.url();

    form.post(url, {
        forceFormData: true,
        preserveScroll: true,
        onError: toastFirstError,
        onSuccess: () => {
            modalOpen.value = false;
        },
    });
}

function quickToggle(blend: BlendRow, field: 'in_stock' | 'is_active'): void {
    router.post(
        update.url(blend.id),
        {
            _toggle: field,
            [field]: !blend[field],
        },
        { preserveScroll: true, onError: toastFirstError },
    );
}

function deleteBlend(blend: BlendRow): void {
    if (!confirm(`Delete "${blend.name}" from the storefront?`)) {
        return;
    }
    router.delete(destroy.url(blend.id), { preserveScroll: true });
}
function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Please fix the highlighted errors and try again.');
}
</script>

<template>
    <Head title="Products & Blends" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-2.5 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Products &amp; Coffee Blends
                </h1>
                <p class="text-xs text-muted-foreground">
                    Set base 10-pod pricing, stock, gallery photos &amp; quiz
                    mapping.
                </p>
            </div>
            <Button size="sm" @click="openCreate">
                <Plus class="mr-1.5 size-3.5" />
                Add Product
            </Button>
        </div>

        <div class="grid gap-2.5 sm:grid-cols-4">
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    Total Products
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.total }}
                </p>
            </Card>
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    Visible on Site
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold">
                    {{ stats.active }}
                </p>
            </Card>
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    In Stock
                </p>
                <p
                    class="mt-0.5 text-xl leading-tight font-bold text-emerald-600"
                >
                    {{ stats.in_stock }}
                </p>
            </Card>
            <Card class="gap-0.5 px-3.5 py-2.5">
                <p class="text-[11px] font-medium text-muted-foreground">
                    Sold Out
                </p>
                <p class="mt-0.5 text-xl leading-tight font-bold text-rose-600">
                    {{ stats.sold_out }}
                </p>
            </Card>
        </div>

        <Card>
            <CardContent class="grid gap-2.5 md:grid-cols-12">
                <div class="relative md:col-span-4">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                    />
                    <Input
                        v-model="filterForm.search"
                        placeholder="Search blend name, tag, notes, quiz key..."
                        class="pl-9"
                    />
                </div>
                <select
                    v-model="filterForm.stock"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Stock</option>
                    <option value="in_stock">In Stock</option>
                    <option value="sold_out">Sold Out</option>
                </select>
                <select
                    v-model="filterForm.status"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Visibility</option>
                    <option value="active">Visible Only</option>
                    <option value="hidden">Hidden Only</option>
                </select>
                <select
                    v-model="filterForm.roast"
                    class="h-9 rounded-md border bg-background px-3 text-xs font-medium md:col-span-2"
                    @change="applyFilters(1)"
                >
                    <option value="all">All Roasts</option>
                    <option v-for="r in roasts" :key="r" :value="r">
                        {{ r }}
                    </option>
                </select>
                <div class="flex gap-2 md:col-span-2">
                    <select
                        v-model="filterForm.sort"
                        class="h-9 flex-1 rounded-md border bg-background px-2 text-xs font-medium"
                        @change="applyFilters(1)"
                    >
                        <option value="sort_order">Display Order</option>
                        <option value="price_asc">Price: Low-High</option>
                        <option value="price_desc">Price: High-Low</option>
                        <option value="intensity_desc">
                            Highest Intensity
                        </option>
                        <option value="newest">Newest</option>
                    </select>
                    <Button
                        size="icon"
                        variant="ghost"
                        title="Reset"
                        @click="resetFilters"
                    >
                        <RotateCcw class="size-4" />
                    </Button>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Storefront Products ({{ blends.total }})</CardTitle>
                <CardDescription>
                    Sorted &amp; paginated catalog across homepage cards, Box
                    Builder, and Quiz scoring.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-3 py-3">Order</th>
                            <th class="px-3 py-3">Product</th>
                            <th class="px-3 py-3">Price</th>
                            <th class="px-3 py-3">Intensity</th>
                            <th class="px-3 py-3">Quiz Key</th>
                            <th class="px-3 py-3">Stock</th>
                            <th class="px-3 py-3">Visibility</th>
                            <th class="px-3 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-if="blends.data.length === 0">
                            <td
                                colspan="8"
                                class="py-10 text-center text-sm text-muted-foreground"
                            >
                                No products matched your filter.
                            </td>
                        </tr>
                        <tr
                            v-for="blend in blends.data"
                            :key="blend.id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-3 py-3 font-mono">
                                {{ blend.sort_order }}
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="blend.image_url"
                                        :src="blend.image_url"
                                        :alt="blend.name"
                                        class="size-8 shrink-0 rounded-md border object-cover"
                                    />
                                    <span
                                        v-else
                                        class="size-7 shrink-0 rounded-full border shadow-2xs"
                                        :style="{
                                            backgroundColor: blend.color,
                                        }"
                                    />
                                    <div>
                                        <p class="font-semibold">
                                            {{ blend.name }}
                                            <Badge
                                                v-if="blend.product_type === 'bundle'"
                                                class="ml-1.5 text-[10px]"
                                                >Bundle</Badge
                                            >
                                            <Badge
                                                v-if="blend.product_type === 'beans'"
                                                class="ml-1.5 text-[10px]"
                                                >Coffee Beans</Badge
                                            >
                                            <Badge
                                                variant="secondary"
                                                class="ml-1.5 text-[10px]"
                                                >{{ blend.tag }}</Badge
                                            >
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ blend.roast }} &middot;
                                            {{ blend.tasting_notes }}
                                            <span
                                                v-if="
                                                    blend.gallery_images &&
                                                    blend.gallery_images
                                                        .length > 0
                                                "
                                                class="ml-1 font-medium text-primary"
                                            >
                                                &middot;
                                                {{
                                                    blend.gallery_images.length
                                                }}
                                                gallery photo(s)
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3 font-semibold">
                                <span>₹{{ blend.price }}</span>
                                <span
                                    v-if="blend.mrp && blend.mrp > blend.price"
                                    class="ml-1.5 text-xs font-normal text-muted-foreground line-through"
                                >
                                    ₹{{ blend.mrp }}
                                </span>
                                <span class="block text-[11px] font-normal text-muted-foreground">
                                    {{ blend.product_type === 'beans' ? `${blend.pieces_count ?? 250}g` : `${blend.pieces_count ?? 10} pcs` }}
                                    <template v-if="blend.pack_sizes && blend.pack_sizes.length">
                                        • +{{ blend.pack_sizes.length }} more size{{ blend.pack_sizes.length > 1 ? 's' : '' }}
                                    </template>
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                {{ blend.intensity }} / 13
                            </td>
                            <td class="px-3 py-3">
                                <Badge
                                    v-if="blend.quiz_key"
                                    variant="outline"
                                    class="font-mono text-[11px]"
                                >
                                    {{ blend.quiz_key }}
                                </Badge>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                    >Not mapped</span
                                >
                            </td>
                            <td class="px-3 py-3">
                                <Button
                                    size="sm"
                                    :variant="
                                        blend.in_stock
                                            ? 'secondary'
                                            : 'destructive'
                                    "
                                    @click="quickToggle(blend, 'in_stock')"
                                >
                                    {{
                                        blend.in_stock ? 'In Stock' : 'Sold Out'
                                    }}
                                </Button>
                            </td>
                            <td class="px-3 py-3">
                                <Button
                                    size="sm"
                                    :variant="
                                        blend.is_active ? 'outline' : 'ghost'
                                    "
                                    @click="quickToggle(blend, 'is_active')"
                                >
                                    {{ blend.is_active ? 'Visible' : 'Hidden' }}
                                </Button>
                            </td>
                            <td class="px-3 py-3 text-right">
                                <div class="inline-flex gap-1">
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        @click="openEdit(blend)"
                                    >
                                        <Edit class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        @click="deleteBlend(blend)"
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

                <PaginationBar
                    :meta="blends"
                    label="products"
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
            <DialogContent class="max-h-[90vh] max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{
                        editingBlendId
                            ? 'Edit Coffee Blend'
                            : 'Add Coffee Blend'
                    }}</DialogTitle>
                    <DialogDescription>
                        Updates capsule cards, Custom Box Builder, and Coffee
                        Quiz recommendations.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-4 py-2 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Product Type</Label>
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                size="sm"
                                :variant="form.product_type === 'single' ? 'default' : 'outline'"
                                @click="selectCapsules('single')"
                            >
                                Single Product (5 Blends)
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                :variant="form.product_type === 'bundle' ? 'default' : 'outline'"
                                @click="selectCapsules('bundle')"
                            >
                                Bundle Pack (From 5 Blends)
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                :variant="form.product_type === 'beans' ? 'default' : 'outline'"
                                @click="selectBeans"
                            >
                                Coffee Beans (250g / 500g / 1kg)
                            </Button>
                        </div>
                    </div>

                    <div
                        v-if="form.product_type === 'bundle'"
                        class="space-y-2 rounded-lg border bg-muted/20 p-3 sm:col-span-2"
                    >
                        <Label class="text-xs font-semibold">Bundle Items (Select from Single Products)</Label>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-for="sb in singleBlends"
                                :key="sb.id"
                                type="button"
                                size="sm"
                                :variant="form.bundle_items.some((bi) => bi.blend_id === sb.id) ? 'default' : 'outline'"
                                class="h-7 text-xs"
                                @click="toggleBundleBlend(sb)"
                            >
                                {{ form.bundle_items.some((bi) => bi.blend_id === sb.id) ? '✓ ' : '+ ' }}{{ sb.name }}
                            </Button>
                        </div>
                        <div
                            v-if="form.bundle_items.length > 0"
                            class="mt-2 space-y-1.5"
                        >
                            <div
                                v-for="bi in form.bundle_items"
                                :key="bi.blend_id"
                                class="flex items-center justify-between gap-2 rounded border bg-background px-2.5 py-1.5 text-xs"
                            >
                                <span class="font-medium">{{ bi.name }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-muted-foreground">Pieces:</span>
                                    <Input
                                        v-model.number="bi.qty"
                                        type="number"
                                        min="1"
                                        class="h-7 w-20 text-xs"
                                        @input="syncBundlePieces"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label>Product Name</Label>
                        <Input v-model="form.name" placeholder="Torino Cacao" />
                        <p
                            v-if="form.errors.name"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Slug (Unique ID)</Label>
                        <Input
                            v-model="form.slug"
                            placeholder="torino-cacao (auto if blank)"
                        />
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:col-span-2">
                        <div class="space-y-1.5">
                            <Label>{{ form.product_type === 'beans' ? 'Main Pack Weight (grams)' : 'Pieces (Capsules)' }}</Label>
                            <Input v-model.number="form.pieces_count" type="number" min="1" />
                        </div>
                        <div class="space-y-1.5">
                            <Label>MRP / Price (₹)</Label>
                            <Input
                                :model-value="form.mrp ?? ''"
                                type="number"
                                min="0"
                                placeholder="599"
                                @update:model-value="
                                    (v) =>
                                        (form.mrp =
                                            v === '' || v === null
                                                ? null
                                                : Number(v))
                                "
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label>
                                Sale Price (₹)
                                <span v-if="liveDiscountPercent() > 0" class="ml-1 text-xs font-bold text-emerald-600">
                                    ({{ liveDiscountPercent() }}% OFF)
                                </span>
                            </Label>
                            <Input v-model.number="form.price" type="number" min="50" />
                        </div>
                    </div>

                    <div
                        v-if="form.product_type !== 'bundle'"
                        class="space-y-2 rounded-lg border border-dashed p-3 sm:col-span-2"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <Label class="text-sm font-semibold">Extra Pack Sizes</Label>
                                <p class="text-xs text-muted-foreground">
                                    The main pack above ({{ unitLabel(form.pieces_count || 10) }}) is always shown first.
                                    <template v-if="form.product_type === 'beans'">
                                        Add bigger packs in grams with their own price, e.g. 500 and 1000 (1kg). The shop shows "Save x%" against the main pack.
                                    </template>
                                    <template v-else>Add bigger packs with their own price, e.g. 30 or 50 capsules.</template>
                                </p>
                            </div>
                            <Button type="button" size="sm" variant="outline" :disabled="form.pack_sizes.length >= 10" @click="addPackSize">
                                + Add Pack Size
                            </Button>
                        </div>
                        <p v-if="form.pack_sizes.length === 0" class="text-xs text-muted-foreground">
                            No extra sizes: the storefront shows only the main pack.
                        </p>
                        <div
                            v-for="(ps, idx) in form.pack_sizes"
                            :key="idx"
                            class="grid grid-cols-[1fr_1fr_1fr_auto] items-end gap-2"
                        >
                            <div class="space-y-1">
                                <Label class="text-xs">{{ form.product_type === 'beans' ? 'Grams' : 'Capsules' }}</Label>
                                <Input v-model.number="ps.pieces" type="number" min="1" />
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">MRP (₹)</Label>
                                <Input
                                    :model-value="ps.mrp ?? ''"
                                    type="number"
                                    min="0"
                                    @update:model-value="(v) => (ps.mrp = v === '' || v === null ? null : Number(v))"
                                />
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">
                                    Sale Price (₹)
                                    <span v-if="packDiscountPercent(ps) > 0" class="ml-1 font-bold text-emerald-600">
                                        {{ packDiscountPercent(ps) }}% OFF
                                    </span>
                                </Label>
                                <Input v-model.number="ps.price" type="number" min="50" />
                            </div>
                            <Button type="button" size="sm" variant="ghost" class="text-destructive" @click="removePackSize(idx)">
                                Remove
                            </Button>
                            <p class="col-span-4 -mt-1 text-[11px] text-muted-foreground">
                                ₹{{ packPerCapsule(ps) }}
                                <span v-if="packBulkSave(ps) > 0" class="ml-1 font-bold text-emerald-600">• Save {{ packBulkSave(ps) }}%</span>
                                <span v-if="form.errors[`pack_sizes.${idx}.pieces`]" class="ml-2 text-destructive">{{ form.errors[`pack_sizes.${idx}.pieces`] }}</span>
                                <span v-if="form.errors[`pack_sizes.${idx}.price`]" class="ml-2 text-destructive">{{ form.errors[`pack_sizes.${idx}.price`] }}</span>
                                <span v-if="form.errors[`pack_sizes.${idx}.mrp`]" class="ml-2 text-destructive">{{ form.errors[`pack_sizes.${idx}.mrp`] }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1.5">
                            <Label>Intensity (1-13)</Label>
                            <Input
                                v-model.number="form.intensity"
                                type="number"
                                min="1"
                                max="13"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label>Sort Order</Label>
                            <Input
                                v-model.number="form.sort_order"
                                type="number"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label>Roast Level</Label>
                        <Input v-model="form.roast" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Tagline / Series Pill</Label>
                        <Input
                            v-model="form.tag"
                            placeholder="Signature Intense"
                        />
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Tasting Notes</Label>
                        <Input
                            v-model="form.tasting_notes"
                            placeholder="Dark Chocolate • Caramel • Hazelnut"
                        />
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Description</Label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label>Accent Color</Label>
                        <div class="flex gap-2">
                            <input
                                v-model="form.color"
                                type="color"
                                class="h-9 w-12 rounded border p-1"
                            />
                            <Input v-model="form.color" class="font-mono" />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Fallback Art Style</Label>
                        <select
                            v-model="form.bg_class"
                            class="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        >
                            <option
                                v-for="bg in bgClasses"
                                :key="bg.value"
                                :value="bg.value"
                            >
                                {{ bg.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-2 sm:col-span-2">
                        <Label
                            >Main Product Photo (Home Cards & Box
                            Preview)</Label
                        >
                        <div class="flex flex-wrap items-center gap-3">
                            <Input
                                v-model="form.image_url"
                                placeholder="/storage/blends/... or URL"
                                class="flex-1"
                            />
                            <label
                                class="inline-flex cursor-pointer items-center gap-2 rounded-md border bg-secondary px-3 py-2 text-xs font-medium"
                            >
                                <Upload class="size-4" />
                                Upload Main Photo
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="hidden"
                                    @change="onFileChange"
                                />
                            </label>
                            <Button
                                v-if="form.image_url || previewUrl"
                                type="button"
                                size="sm"
                                variant="ghost"
                                @click="
                                    form.image_url = '';
                                    form.image = null;
                                    previewUrl = null;
                                "
                            >
                                Clear
                            </Button>
                        </div>
                        <img
                            v-if="previewUrl"
                            :src="previewUrl"
                            alt="Blend preview"
                            class="mt-2 h-24 rounded-lg border object-cover"
                        />
                        <p v-else class="text-[11px] text-muted-foreground">
                            Square photo works best. If this is empty, the home
                            cards show the first gallery photo below.
                        </p>
                    </div>

                    <div
                        class="space-y-2 rounded-lg border bg-muted/20 p-3 sm:col-span-2"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <Label
                                >Product Gallery Photos (Multi-Image
                                Carousel)</Label
                            >
                            <label
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border bg-background px-3 py-1.5 text-xs font-medium hover:bg-muted"
                            >
                                <Upload class="size-3.5" />
                                Upload Gallery Photos
                                <input
                                    type="file"
                                    accept="image/*"
                                    multiple
                                    class="hidden"
                                    @change="onGalleryFilesChange"
                                />
                            </label>
                        </div>
                        <div class="flex gap-2">
                            <Input
                                v-model="newGalleryUrl"
                                placeholder="Paste extra gallery image URL..."
                                class="h-8 flex-1 text-xs"
                            />
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="addGalleryUrl"
                            >
                                Add URL
                            </Button>
                        </div>
                        <div
                            v-if="
                                form.gallery_images.length > 0 ||
                                galleryPreviews.length > 0
                            "
                            class="flex flex-wrap gap-2 pt-1"
                        >
                            <div
                                v-for="(url, idx) in form.gallery_images"
                                :key="'saved-' + idx"
                                class="group relative h-16 w-16 overflow-hidden rounded-md border bg-background"
                            >
                                <img
                                    :src="url"
                                    class="h-full w-full object-cover"
                                    alt="Gallery image"
                                />
                                <button
                                    type="button"
                                    class="absolute top-0.5 right-0.5 rounded-full bg-black/75 px-1.5 text-[10px] font-bold text-white"
                                    @click="removeSavedGalleryImage(idx)"
                                >
                                    &times;
                                </button>
                            </div>
                            <div
                                v-for="(url, idx) in galleryPreviews"
                                :key="'queued-' + idx"
                                class="relative h-16 w-16 overflow-hidden rounded-md border-2 border-primary bg-background"
                            >
                                <img
                                    :src="url"
                                    class="h-full w-full object-cover"
                                    alt="New gallery upload"
                                />
                                <button
                                    type="button"
                                    class="absolute top-0.5 right-0.5 rounded-full bg-black/75 px-1.5 text-[10px] font-bold text-white"
                                    @click="removeQueuedGalleryFile(idx)"
                                >
                                    &times;
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 sm:col-span-2">
                        <Label>Serving Suggestions</Label>
                        <div class="flex flex-wrap gap-3">
                            <label
                                v-for="srv in serveOptions"
                                :key="srv.icon"
                                class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-1.5 text-xs"
                            >
                                <Checkbox
                                    :model-value="
                                        form.serve_icons.includes(srv.icon)
                                    "
                                    @update:model-value="
                                        (val) =>
                                            toggleServe(
                                                srv.icon,
                                                srv.label,
                                                Boolean(val),
                                            )
                                    "
                                />
                                <img
                                    :src="srv.img"
                                    :alt="srv.label"
                                    class="size-5 shrink-0 object-contain"
                                />
                                <span>{{ srv.label }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label>Quiz Key (Maps product to Quiz)</Label>
                        <Input
                            v-model="form.quiz_key"
                            placeholder="e.g. torino (lowercase, no spaces)"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Quiz Card Badge (Optional)</Label>
                        <Input
                            v-model="form.quiz_badge"
                            placeholder="Italian Dark Roast"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Quiz Tasting Notes (Optional)</Label>
                        <Input
                            v-model="form.quiz_notes"
                            placeholder="Uses main tasting notes if blank"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Quiz Result Pitch (Optional)</Label>
                        <Input
                            v-model="form.quiz_desc"
                            placeholder="Uses main description if blank"
                        />
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-5 pt-2 sm:col-span-2"
                    >
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="form.in_stock"
                                @update:model-value="
                                    (v) => (form.in_stock = Boolean(v))
                                "
                            />
                            In Stock (Available to Add)
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="form.is_active"
                                @update:model-value="
                                    (v) => (form.is_active = Boolean(v))
                                "
                            />
                            Visible on Storefront
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="form.allow_in_builder"
                                @update:model-value="
                                    (v) => (form.allow_in_builder = Boolean(v))
                                "
                            />
                            Include in Custom Pack Builder
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="form.allow_subscription"
                                @update:model-value="
                                    (v) =>
                                        (form.allow_subscription = Boolean(v))
                                "
                            />
                            Allow Subscribe &amp; Save
                        </label>
                    </div>

                    <div
                        v-if="form.allow_subscription"
                        class="space-y-2 rounded-lg border bg-muted/20 p-3 sm:col-span-2"
                    >
                        <div class="flex items-center justify-between">
                            <Label class="text-xs font-semibold">
                                Delivery Frequencies &amp; Per-Frequency Discount (%)
                            </Label>
                            <Button type="button" size="sm" variant="outline" class="h-7 text-xs" @click="addSubPlan">
                                + Add Frequency
                            </Button>
                        </div>
                        <div class="space-y-2">
                            <div
                                v-for="(sp, idx) in form.sub_plans"
                                :key="idx"
                                class="flex flex-wrap items-center gap-2 rounded border bg-background p-2"
                            >
                                <Input
                                    v-model="sp.label"
                                    placeholder="e.g. Every 2 weeks"
                                    class="h-8 flex-1 text-xs"
                                />
                                <div class="flex items-center gap-1">
                                    <Input
                                        v-model.number="sp.discount_percent"
                                        type="number"
                                        min="0"
                                        max="90"
                                        class="h-8 w-16 text-xs"
                                    />
                                    <span class="text-xs text-muted-foreground">% OFF</span>
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    class="h-7 rounded-full px-2.5 text-[11px] font-bold"
                                    :variant="sp.active ? 'default' : 'outline'"
                                    @click="sp.active = !sp.active"
                                >
                                    {{ sp.active ? 'ON' : 'OFF' }}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    class="h-7 px-2 text-xs text-destructive"
                                    @click="removeSubPlan(idx)"
                                >
                                    ✕
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>

                <FormErrors :errors="form.errors" class="mb-2" />
                <DialogFooter>
                    <Button variant="outline" @click="modalOpen = false">
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" @click="submitForm">
                        {{
                            form.processing
                                ? 'Saving...'
                                : editingBlendId
                                  ? 'Update Blend'
                                  : 'Create Blend'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
