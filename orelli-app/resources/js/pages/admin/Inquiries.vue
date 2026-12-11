<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Download, Eye, RotateCcw, Search, Trash2 } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import PaginationBar from '@/components/admin/PaginationBar.vue';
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
import {
    cleanQueryParams,
    formatDateTime,
    type PaginatedResponse,
    visitAdminTable,
} from '@/lib/adminTable';
import { dashboard } from '@/routes';
import { inquiries as inquiriesRoute } from '@/routes/admin';
import {
    bulkStatus as bulkStatusRoute,
    destroy as destroyInquiryRoute,
    exportMethod as exportInquiriesRoute,
    status as updateInquiryStatusRoute,
} from '@/routes/admin/inquiries';

type InquiryRow = {
    id: number;
    type: 'contact' | 'corporate' | 'newsletter' | 'notify';
    ticket_no: string | null;
    name: string | null;
    phone: string | null;
    email: string | null;
    company: string | null;
    monthly_requirement: string | null;
    blend_name: string | null;
    message: string | null;
    status: string;
    created_at: string;
};

type InquiryFilters = {
    search: string;
    type: string;
    status: string;
    per_page: number;
};

const props = defineProps<{
    inquiries: PaginatedResponse<InquiryRow>;
    counts: {
        all: number;
        contact: number;
        corporate: number;
        notify: number;
        newsletter: number;
    };
    filters: InquiryFilters;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Inquiries & Leads', href: inquiriesRoute() },
        ],
    },
});

const filterForm = reactive<InquiryFilters>({
    search: props.filters.search ?? '',
    type: props.filters.type ?? 'all',
    status: props.filters.status ?? 'all',
    per_page: props.filters.per_page ?? 15,
});

let searchTimer: ReturnType<typeof setTimeout> | null = null;

function applyFilters(page = 1): void {
    // Selection only makes sense for the rows currently shown.
    selectedIds.value = [];
    visitAdminTable(inquiriesRoute.url(), { ...filterForm, page });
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

function setTypeFilter(typeVal: string): void {
    filterForm.type = typeVal;
    applyFilters(1);
}

function resetFilters(): void {
    filterForm.search = '';
    filterForm.type = 'all';
    filterForm.status = 'all';
    filterForm.per_page = 15;
    applyFilters(1);
}

const exportUrl = computed(() =>
    exportInquiriesRoute.url({
        query: cleanQueryParams({
            search: filterForm.search,
            type: filterForm.type,
            status: filterForm.status,
        }),
    }),
);

const selectedIds = ref<number[]>([]);
const bulkStatusVal = ref('Resolved');

// 'Waiting Stock' (notify-me) and 'Subscribed' (newsletter) are written by the storefront.
const statusOptions = [
    'New',
    'In Progress',
    'Resolved',
    'Waiting Stock',
    'Subscribed',
];

function statusOptionsFor(current: string): string[] {
    return current && !statusOptions.includes(current)
        ? [current, ...statusOptions]
        : statusOptions;
}

function toastFirstError(errors: Record<string, string>): void {
    const first = Object.values(errors)[0];
    toast.error(first || 'Could not update the record. Please try again.');
}

const allOnPageSelected = computed(
    () =>
        props.inquiries.data.length > 0 &&
        props.inquiries.data.every((i) => selectedIds.value.includes(i.id)),
);

function toggleAll(checked: boolean): void {
    selectedIds.value = checked ? props.inquiries.data.map((i) => i.id) : [];
}

function toggleOne(id: number, checked: boolean): void {
    if (checked) {
        if (!selectedIds.value.includes(id)) {
            selectedIds.value.push(id);
        }
    } else {
        selectedIds.value = selectedIds.value.filter((x) => x !== id);
    }
}

function applyBulkStatus(): void {
    if (selectedIds.value.length === 0) {
        return;
    }
    router.patch(
        bulkStatusRoute.url(),
        {
            ids: selectedIds.value,
            status: bulkStatusVal.value,
        },
        {
            preserveScroll: true,
            onError: toastFirstError,
            onSuccess: () => {
                selectedIds.value = [];
            },
        },
    );
}

function updateStatus(id: number, status: string): void {
    router.patch(
        updateInquiryStatusRoute.url(id),
        { status },
        { preserveScroll: true, onError: toastFirstError },
    );
}

function removeEntry(id: number): void {
    if (!confirm('Remove this record?')) {
        return;
    }
    router.delete(destroyInquiryRoute.url(id), { preserveScroll: true });
}

const activeInquiry = ref<InquiryRow | null>(null);
const detailOpen = ref(false);

function openDetails(inq: InquiryRow): void {
    activeInquiry.value = inq;
    detailOpen.value = true;
}
</script>

<template>
    <Head title="Inquiries & Leads" />

    <div class="flex flex-1 flex-col gap-3 p-3 md:p-4">
        <div
            class="flex flex-col justify-between gap-2.5 rounded-xl border bg-card px-4 py-3 shadow-xs sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    Inquiries, B2B Quotes &amp; Subscribers
                </h1>
                <p class="text-xs text-muted-foreground">
                    Contact tickets, corporate quotes, stock notify &amp; club
                    signups.
                </p>
            </div>
            <Button size="sm" as="a" :href="exportUrl" variant="outline">
                <Download class="mr-1.5 size-3.5" /> Export CSV
            </Button>
        </div>

        <!-- Type Tabs -->
        <div class="flex flex-wrap gap-1.5">
            <Button
                size="sm"
                :variant="filterForm.type === 'all' ? 'default' : 'outline'"
                @click="setTypeFilter('all')"
            >
                All ({{ counts.all.toLocaleString('en-IN') }})
            </Button>
            <Button
                size="sm"
                :variant="filterForm.type === 'contact' ? 'default' : 'outline'"
                @click="setTypeFilter('contact')"
            >
                Contact Tickets ({{ counts.contact }})
            </Button>
            <Button
                size="sm"
                :variant="
                    filterForm.type === 'corporate' ? 'default' : 'outline'
                "
                @click="setTypeFilter('corporate')"
            >
                Corporate B2B ({{ counts.corporate }})
            </Button>
            <Button
                size="sm"
                :variant="filterForm.type === 'notify' ? 'default' : 'outline'"
                @click="setTypeFilter('notify')"
            >
                Stock Notify ({{ counts.notify }})
            </Button>
            <Button
                size="sm"
                :variant="
                    filterForm.type === 'newsletter' ? 'default' : 'outline'
                "
                @click="setTypeFilter('newsletter')"
            >
                Newsletter ({{ counts.newsletter }})
            </Button>
        </div>

        <!-- Search & Filters -->
        <Card>
            <CardContent
                class="flex flex-wrap items-center justify-between gap-2.5"
            >
                <div class="flex flex-1 flex-wrap items-center gap-3">
                    <div class="relative min-w-[240px] flex-1">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="filterForm.search"
                            placeholder="Search ticket #, name, company, email, phone, blend, message..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        v-model="filterForm.status"
                        class="h-9 rounded-md border bg-background px-3 text-xs font-medium"
                        @change="applyFilters(1)"
                    >
                        <option value="all">All Statuses</option>
                        <option
                            v-for="opt in statusOptions"
                            :key="opt"
                            :value="opt"
                        >
                            {{ opt }}
                        </option>
                    </select>
                    <Button size="sm" variant="ghost" @click="resetFilters">
                        <RotateCcw class="mr-1.5 size-3.5" /> Reset
                    </Button>
                </div>

                <div
                    v-if="selectedIds.length > 0"
                    class="flex items-center gap-2 rounded-lg border bg-muted/40 px-3 py-1.5 text-xs"
                >
                    <span class="font-semibold"
                        >{{ selectedIds.length }} selected:</span
                    >
                    <select
                        v-model="bulkStatusVal"
                        class="h-7 rounded border bg-background px-2 text-xs font-medium"
                    >
                        <option
                            v-for="opt in statusOptions"
                            :key="opt"
                            :value="opt"
                        >
                            {{ opt }}
                        </option>
                    </select>
                    <Button size="sm" class="h-7" @click="applyBulkStatus">
                        Apply
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Data Table -->
        <Card>
            <CardHeader class="pb-3">
                <CardTitle>Submissions</CardTitle>
                <CardDescription>Sorted newest first.</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b bg-muted/30 text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="w-10 px-3 py-3">
                                    <Checkbox
                                        :model-value="allOnPageSelected"
                                        @update:model-value="
                                            (v) => toggleAll(Boolean(v))
                                        "
                                    />
                                </th>
                                <th class="px-3 py-3">Type &amp; Ticket</th>
                                <th class="px-3 py-3">Contact / Lead</th>
                                <th class="px-3 py-3">Details / Message</th>
                                <th class="px-3 py-3">Received</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-if="inquiries.data.length === 0">
                                <td
                                    colspan="7"
                                    class="py-12 text-center text-sm text-muted-foreground"
                                >
                                    No submissions matched this filter.
                                </td>
                            </tr>
                            <tr
                                v-for="inq in inquiries.data"
                                :key="inq.id"
                                class="hover:bg-muted/20"
                            >
                                <td class="px-3 py-3 align-top">
                                    <Checkbox
                                        :model-value="
                                            selectedIds.includes(inq.id)
                                        "
                                        @update:model-value="
                                            (v) => toggleOne(inq.id, Boolean(v))
                                        "
                                    />
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <Badge variant="outline">{{
                                        inq.type.toUpperCase()
                                    }}</Badge>
                                    <p
                                        v-if="inq.ticket_no"
                                        class="mt-1 font-mono text-xs font-bold"
                                    >
                                        {{ inq.ticket_no }}
                                    </p>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <p class="font-semibold">
                                        {{
                                            inq.name ||
                                            inq.company ||
                                            inq.email ||
                                            'Lead'
                                        }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ inq.email || 'No email' }}
                                    </p>
                                    <p
                                        v-if="inq.phone"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ inq.phone }}
                                    </p>
                                </td>
                                <td
                                    class="max-w-sm px-3 py-3 align-top text-xs"
                                >
                                    <p
                                        v-if="inq.blend_name"
                                        class="font-medium"
                                    >
                                        Blend: {{ inq.blend_name }}
                                    </p>
                                    <p
                                        v-if="inq.monthly_requirement"
                                        class="font-medium"
                                    >
                                        Monthly Volume:
                                        {{ inq.monthly_requirement }}
                                    </p>
                                    <p
                                        v-if="inq.message"
                                        class="line-clamp-2 text-muted-foreground"
                                    >
                                        {{ inq.message }}
                                    </p>
                                    <span
                                        v-if="
                                            !inq.blend_name &&
                                            !inq.monthly_requirement &&
                                            !inq.message
                                        "
                                        class="text-muted-foreground"
                                        >—</span
                                    >
                                </td>
                                <td
                                    class="px-3 py-3 align-top text-xs whitespace-nowrap text-muted-foreground"
                                >
                                    {{ formatDateTime(inq.created_at) }}
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <select
                                        :value="inq.status"
                                        class="h-8 rounded-md border bg-background px-2 text-xs font-medium"
                                        @change="
                                            updateStatus(
                                                inq.id,
                                                (
                                                    $event.target as HTMLSelectElement
                                                ).value,
                                            )
                                        "
                                    >
                                        <option
                                            v-for="opt in statusOptionsFor(inq.status)"
                                            :key="opt"
                                            :value="opt"
                                        >
                                            {{ opt }}
                                        </option>
                                    </select>
                                </td>
                                <td
                                    class="px-3 py-3 text-right align-top whitespace-nowrap"
                                >
                                    <div class="inline-flex gap-1">
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            title="View Full Submission"
                                            @click="openDetails(inq)"
                                        >
                                            <Eye class="size-4" />
                                        </Button>
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            @click="removeEntry(inq.id)"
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
                    :meta="inquiries"
                    label="submissions"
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

        <Dialog v-model:open="detailOpen">
            <DialogContent class="max-w-lg">
                <DialogHeader v-if="activeInquiry">
                    <DialogTitle>
                        {{ activeInquiry.type.toUpperCase() }}
                        <span v-if="activeInquiry.ticket_no">
                            &middot; {{ activeInquiry.ticket_no }}
                        </span>
                    </DialogTitle>
                </DialogHeader>
                <div v-if="activeInquiry" class="space-y-3 text-sm">
                    <div
                        class="space-y-1 rounded-lg border bg-muted/20 p-3 text-xs"
                    >
                        <p v-if="activeInquiry.name">
                            <strong>Name:</strong> {{ activeInquiry.name }}
                        </p>
                        <p v-if="activeInquiry.company">
                            <strong>Company:</strong>
                            {{ activeInquiry.company }}
                        </p>
                        <p v-if="activeInquiry.email">
                            <strong>Email:</strong> {{ activeInquiry.email }}
                        </p>
                        <p v-if="activeInquiry.phone">
                            <strong>Phone:</strong> {{ activeInquiry.phone }}
                        </p>
                        <p v-if="activeInquiry.blend_name">
                            <strong>Blend Requested:</strong>
                            {{ activeInquiry.blend_name }}
                        </p>
                        <p v-if="activeInquiry.monthly_requirement">
                            <strong>Monthly Volume:</strong>
                            {{ activeInquiry.monthly_requirement }}
                        </p>
                        <p>
                            <strong>Received:</strong>
                            {{ formatDateTime(activeInquiry.created_at) }}
                        </p>
                    </div>
                    <div v-if="activeInquiry.message" class="space-y-1">
                        <p
                            class="text-xs font-bold text-muted-foreground uppercase"
                        >
                            Message
                        </p>
                        <p
                            class="rounded-lg border p-3 text-xs leading-relaxed whitespace-pre-wrap"
                        >
                            {{ activeInquiry.message }}
                        </p>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="detailOpen = false">
                        Close
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
