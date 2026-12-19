<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Edit, ExternalLink, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive, watch } from 'vue';
import PaginationBar from '@/components/admin/PaginationBar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { type PaginatedResponse, visitAdminTable } from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { blog as blogRoute } from '@/routes/admin';
import { create, destroy, edit } from '@/routes/admin/blog';
import { show } from '@/routes/blog';

type PostRow = {
    id: number;
    title: string;
    slug: string;
    category: string | null;
    author: string | null;
    cover_image: string | null;
    status: 'draft' | 'published';
    published_at: string | null;
    updated_at: string;
};

const props = defineProps<{
    posts: PaginatedResponse<PostRow>;
    counts: { all: number; published: number; draft: number };
    filters: { search: string; status: string; per_page: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Blog', href: blogRoute() },
        ],
    },
});

const filterForm = reactive({ ...props.filters });
const tabs = [
    { key: 'all', label: 'All' },
    { key: 'published', label: 'Published' },
    { key: 'draft', label: 'Drafts' },
] as const;

function applyFilters(page = 1): void {
    visitAdminTable(blogRoute.url(), { ...filterForm, page });
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
    () => filterForm.search,
    () => {
        if (searchTimer) {
            clearTimeout(searchTimer);
        }
        searchTimer = setTimeout(() => applyFilters(1), 320);
    },
);

function setStatus(status: string): void {
    filterForm.status = status;
    applyFilters(1);
}

function removePost(post: PostRow): void {
    if (
        confirm(`Delete "${post.title}" permanently? This cannot be undone.`)
    ) {
        router.delete(destroy.url(post.id), { preserveScroll: true });
    }
}

function formatDate(value: string | null): string {
    return value
        ? new Date(value).toLocaleDateString('en-IN', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
              timeZone: 'Asia/Kolkata',
          })
        : '';
}

function detailLine(post: PostRow): string {
    const when =
        post.status === 'published'
            ? `Published ${formatDate(post.published_at)}`
            : `Last edited ${formatDate(post.updated_at)}`;
    return post.category ? `${post.category} · ${when}` : when;
}
</script>

<template>
    <Head title="Blog" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-3 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">Blog</h1>
                <p class="text-xs text-muted-foreground">
                    Write articles, keep them as drafts, and publish them to
                    your website when ready.
                </p>
            </div>
            <Button size="sm" as-child>
                <Link :href="create()">
                    <Plus class="mr-1.5 size-4" /> New Post
                </Link>
            </Button>
        </div>

        <Card>
            <CardContent class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-for="tab in tabs"
                        :key="tab.key"
                        size="sm"
                        :variant="
                            filterForm.status === tab.key
                                ? 'default'
                                : 'outline'
                        "
                        @click="setStatus(tab.key)"
                    >
                        {{ tab.label }} ({{ counts[tab.key] }})
                    </Button>
                    <div class="relative min-w-[220px] flex-1">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="filterForm.search"
                            placeholder="Search title, category or author..."
                            class="pl-9"
                        />
                    </div>
                </div>

                <p
                    v-if="posts.data.length === 0"
                    class="py-14 text-center text-sm text-muted-foreground"
                >
                    {{
                        counts.all === 0
                            ? 'No posts yet. Click "New Post" to write the first one.'
                            : 'No posts matched your filter.'
                    }}
                </p>

                <ul v-else class="divide-y">
                    <li
                        v-for="post in posts.data"
                        :key="post.id"
                        class="flex items-center gap-3 py-3"
                    >
                        <div
                            class="h-14 w-20 shrink-0 overflow-hidden rounded-md border bg-muted"
                        >
                            <img
                                v-if="post.cover_image"
                                :src="post.cover_image"
                                alt=""
                                class="size-full object-cover"
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="edit(post.id)"
                                class="line-clamp-2 font-semibold hover:underline"
                            >
                                {{ post.title }}
                            </Link>
                            <div
                                class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                            >
                                <Badge
                                    :variant="
                                        post.status === 'published'
                                            ? 'secondary'
                                            : 'outline'
                                    "
                                >
                                    {{
                                        post.status === 'published'
                                            ? 'Published'
                                            : 'Draft'
                                    }}
                                </Badge>
                                <span>{{ detailLine(post) }}</span>
                            </div>
                        </div>
                        <div class="flex shrink-0">
                            <Button size="icon-sm" variant="ghost" as-child>
                                <a
                                    :href="show.url(post.slug)"
                                    target="_blank"
                                    :aria-label="`Open ${post.title} on the website`"
                                >
                                    <ExternalLink class="size-4" />
                                </a>
                            </Button>
                            <Button size="icon-sm" variant="ghost" as-child>
                                <Link
                                    :href="edit(post.id)"
                                    :aria-label="`Edit ${post.title}`"
                                >
                                    <Edit class="size-4" />
                                </Link>
                            </Button>
                            <Button
                                size="icon-sm"
                                variant="ghost"
                                :aria-label="`Delete ${post.title}`"
                                @click="removePost(post)"
                            >
                                <Trash2 class="size-4 text-destructive" />
                            </Button>
                        </div>
                    </li>
                </ul>

                <PaginationBar
                    :meta="posts"
                    label="posts"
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
    </div>
</template>
