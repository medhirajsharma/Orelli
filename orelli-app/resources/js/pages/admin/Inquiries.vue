<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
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
import { dashboard } from '@/routes';
import { inquiries as inquiriesRoute } from '@/routes/admin';
import {
    destroy as destroyInquiryRoute,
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

const props = defineProps<{
    inquiries: InquiryRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Inquiries & Leads', href: inquiriesRoute() },
        ],
    },
});

const filterType = ref<string>('all');

const filtered = computed(() =>
    filterType.value === 'all'
        ? props.inquiries
        : props.inquiries.filter((i) => i.type === filterType.value),
);

function updateStatus(id: number, status: string): void {
    router.patch(
        updateInquiryStatusRoute.url(id),
        { status },
        { preserveScroll: true },
    );
}

function removeEntry(id: number): void {
    if (!confirm('Remove this record?')) {
        return;
    }
    router.delete(destroyInquiryRoute.url(id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Inquiries & Leads" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="rounded-xl border bg-card p-5 shadow-xs">
            <h1 class="text-2xl font-bold tracking-tight">
                Customer Inquiries, B2B Quotes & Club Subscribers
            </h1>
            <p class="text-sm text-muted-foreground">
                Every contact form ticket, corporate quote request, sold-out
                notify email, and newsletter signup goes directly into this
                inbox.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                size="sm"
                :variant="filterType === 'all' ? 'default' : 'outline'"
                @click="filterType = 'all'"
            >
                All ({{ inquiries.length }})
            </Button>
            <Button
                size="sm"
                :variant="filterType === 'contact' ? 'default' : 'outline'"
                @click="filterType = 'contact'"
            >
                Contact Tickets
            </Button>
            <Button
                size="sm"
                :variant="filterType === 'corporate' ? 'default' : 'outline'"
                @click="filterType = 'corporate'"
            >
                Corporate B2B
            </Button>
            <Button
                size="sm"
                :variant="filterType === 'notify' ? 'default' : 'outline'"
                @click="filterType = 'notify'"
            >
                Stock Notify
            </Button>
            <Button
                size="sm"
                :variant="filterType === 'newsletter' ? 'default' : 'outline'"
                @click="filterType = 'newsletter'"
            >
                Newsletter
            </Button>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Submissions ({{ filtered.length }})</CardTitle>
                <CardDescription> Sorted newest first. </CardDescription>
            </CardHeader>
            <CardContent class="divide-y">
                <div
                    v-if="filtered.length === 0"
                    class="py-8 text-center text-sm text-muted-foreground"
                >
                    No submissions in this filter yet.
                </div>
                <div
                    v-for="inq in filtered"
                    :key="inq.id"
                    class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center"
                >
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <Badge variant="outline">{{
                                inq.type.toUpperCase()
                            }}</Badge>
                            <span
                                v-if="inq.ticket_no"
                                class="font-mono text-xs font-bold"
                                >{{ inq.ticket_no }}</span
                            >
                            <span class="font-semibold">{{
                                inq.name || inq.company || inq.email || 'Lead'
                            }}</span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ inq.email || 'No email' }}
                            <span v-if="inq.phone">
                                &middot; {{ inq.phone }}</span
                            >
                            <span v-if="inq.monthly_requirement">
                                &middot; Volume:
                                {{ inq.monthly_requirement }}</span
                            >
                            <span v-if="inq.blend_name">
                                &middot; Blend: {{ inq.blend_name }}</span
                            >
                        </p>
                        <p v-if="inq.message" class="text-sm">
                            {{ inq.message }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <select
                            :value="inq.status"
                            class="h-8 rounded-md border bg-background px-2 text-xs font-medium"
                            @change="
                                updateStatus(
                                    inq.id,
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option value="New">New</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Resolved">Resolved</option>
                        </select>
                        <Button
                            size="icon-sm"
                            variant="ghost"
                            @click="removeEntry(inq.id)"
                        >
                            <Trash2 class="size-4 text-destructive" />
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
