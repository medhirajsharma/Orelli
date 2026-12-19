<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, ImagePlus, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import FormErrors from '@/components/admin/FormErrors.vue';
import RichTextEditor from '@/components/admin/RichTextEditor.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { blog as blogRoute } from '@/routes/admin';
import { create, destroy, images, store, update } from '@/routes/admin/blog';
import { show } from '@/routes/blog';

type Status = 'draft' | 'published';
type Post = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string | null;
    cover_image: string | null;
    cover_alt: string | null;
    category: string | null;
    author: string | null;
    seo_title: string | null;
    seo_keywords: string | null;
    status: Status;
};

const props = defineProps<{ post: Post | null; categories: string[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Blog', href: blogRoute() },
            { title: 'Write', href: create() },
        ],
    },
});

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    cover: null as File | null,
    remove_cover: false,
    cover_alt: props.post?.cover_alt ?? '',
    category: props.post?.category ?? '',
    author: props.post ? (props.post.author ?? '') : 'Orelli Team',
    seo_title: props.post?.seo_title ?? '',
    seo_keywords: props.post?.seo_keywords ?? '',
    status: (props.post?.status ?? 'draft') as Status,
});

const isLive = computed(() => props.post?.status === 'published');
const coverPreview = ref<string | null>(null);
const coverSrc = computed(
    () =>
        coverPreview.value ??
        (form.remove_cover ? null : (props.post?.cover_image ?? null)),
);

function setPreview(file: File | null): void {
    if (coverPreview.value) {
        URL.revokeObjectURL(coverPreview.value);
    }
    coverPreview.value = file ? URL.createObjectURL(file) : null;
}

function onCoverPicked(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file) {
        return;
    }
    form.cover = file;
    form.remove_cover = false;
    setPreview(file);
}

function removeCover(): void {
    form.cover = null;
    form.remove_cover = true;
    setPreview(null);
}

function save(status: Status): void {
    if (form.processing) {
        return;
    }
    const previous = form.status;
    form.status = status;
    form.post(props.post ? update.url(props.post.id) : store.url(), {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            form.slug = props.post?.slug ?? form.slug;
            form.cover = null;
            form.remove_cover = false;
            setPreview(null);
            form.defaults();
        },
        onError: (errors) => {
            form.status = previous;
            toast.error(
                Object.values(errors)[0] || 'The post could not be saved.',
            );
        },
    });
}

function removePost(): void {
    if (
        props.post &&
        confirm(
            `Delete "${props.post.title}" permanently? This cannot be undone.`,
        )
    ) {
        router.delete(destroy.url(props.post.id));
    }
}

// Never lose writing by accident: warn when leaving with unsaved changes.
function onBeforeUnload(event: BeforeUnloadEvent): void {
    if (form.isDirty) {
        event.preventDefault();
    }
}

function onSaveShortcut(event: KeyboardEvent): void {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        save(props.post?.status ?? 'draft');
    }
}

let stopGuard: (() => void) | null = null;
onMounted(() => {
    window.addEventListener('beforeunload', onBeforeUnload);
    window.addEventListener('keydown', onSaveShortcut);
    stopGuard = router.on('before', (event) => {
        const { visit } = event.detail;
        if (visit.method === 'get' && !visit.prefetch && form.isDirty) {
            return confirm('You have unsaved changes. Leave without saving?');
        }
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', onBeforeUnload);
    window.removeEventListener('keydown', onSaveShortcut);
    stopGuard?.();
    setPreview(null);
});
</script>

<template>
    <Head :title="post ? 'Edit Post' : 'New Post'" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs"
        >
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight">
                    {{ post ? 'Edit Post' : 'New Post' }}
                </h1>
                <Badge :variant="isLive ? 'secondary' : 'outline'">
                    {{ isLive ? 'Published' : 'Draft' }}
                </Badge>
                <span v-if="form.isDirty" class="text-xs text-muted-foreground"
                    >Unsaved changes</span
                >
            </div>
            <div class="flex flex-wrap gap-2">
                <Button v-if="post" size="sm" variant="ghost" as-child>
                    <a :href="show.url(post.slug)" target="_blank">
                        <ExternalLink class="mr-1.5 size-4" />
                        {{ isLive ? 'View' : 'Preview' }}
                    </a>
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="form.processing"
                    @click="save('draft')"
                >
                    {{ isLive ? 'Move to Draft' : 'Save Draft' }}
                </Button>
                <Button
                    size="sm"
                    :disabled="form.processing"
                    @click="save('published')"
                >
                    <template v-if="form.processing">Saving...</template>
                    <template v-else>{{
                        isLive ? 'Update' : 'Publish'
                    }}</template>
                </Button>
            </div>
        </div>

        <FormErrors :errors="form.errors" />

        <div class="grid items-start gap-3 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="min-w-0 space-y-3">
                <input
                    v-model="form.title"
                    maxlength="180"
                    placeholder="Post title"
                    aria-label="Post title"
                    class="w-full rounded-lg border bg-card px-4 py-3 text-2xl font-bold"
                />
                <RichTextEditor
                    v-model="form.content"
                    :upload-url="images.url()"
                />
            </div>

            <div class="space-y-3">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Cover image</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <label
                            class="relative flex aspect-[16/10] cursor-pointer items-center justify-center overflow-hidden rounded-lg border bg-muted text-center text-xs text-muted-foreground focus-within:ring-2 focus-within:ring-ring"
                        >
                            <img
                                v-if="coverSrc"
                                :src="coverSrc"
                                alt="Cover preview"
                                class="size-full object-cover"
                            />
                            <span v-else class="px-4">
                                <ImagePlus class="mx-auto mb-1.5 size-6" />
                                Choose an image<br />1600 × 900 px works best,
                                up to 5 MB
                            </span>
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp,image/gif"
                                class="sr-only"
                                aria-label="Cover image"
                                @change="onCoverPicked"
                            />
                        </label>
                        <template v-if="coverSrc">
                            <Input
                                v-model="form.cover_alt"
                                maxlength="180"
                                placeholder="Describe the image"
                                aria-label="Cover image description"
                            />
                            <Button
                                size="sm"
                                variant="outline"
                                @click="removeCover"
                                >Remove image</Button
                            >
                        </template>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Details</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="space-y-1.5">
                            <Label for="post-excerpt">Short summary</Label>
                            <textarea
                                id="post-excerpt"
                                v-model="form.excerpt"
                                rows="3"
                                maxlength="300"
                                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                placeholder="Shown on the blog page and under the title"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="post-category">Category</Label>
                            <Input
                                id="post-category"
                                v-model="form.category"
                                maxlength="60"
                                list="post-categories"
                                placeholder="e.g. Brewing Guides"
                            />
                            <datalist id="post-categories">
                                <option
                                    v-for="cat in categories"
                                    :key="cat"
                                    :value="cat"
                                />
                            </datalist>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="post-author">Author</Label>
                            <Input
                                id="post-author"
                                v-model="form.author"
                                maxlength="80"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="post-slug">Page link</Label>
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs text-muted-foreground"
                                    >/blog/</span
                                >
                                <Input
                                    id="post-slug"
                                    v-model="form.slug"
                                    maxlength="180"
                                    placeholder="made from the title"
                                />
                            </div>
                            <p
                                v-if="isLive"
                                class="text-xs text-muted-foreground"
                            >
                                Changing this breaks links people have already
                                shared.
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">SEO</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="space-y-1.5">
                            <Label for="post-seo-title">SEO title</Label>
                            <Input
                                id="post-seo-title"
                                v-model="form.seo_title"
                                maxlength="120"
                                :placeholder="
                                    form.title || 'Same as post title'
                                "
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="post-seo-keywords">Keywords</Label>
                            <Input
                                id="post-seo-keywords"
                                v-model="form.seo_keywords"
                                maxlength="300"
                                placeholder="coffee capsules, espresso at home"
                            />
                        </div>
                    </CardContent>
                </Card>

                <Button
                    v-if="post"
                    size="sm"
                    variant="ghost"
                    class="text-destructive"
                    @click="removePost"
                >
                    <Trash2 class="mr-1.5 size-4" /> Delete post
                </Button>
            </div>
        </div>
    </div>
</template>
