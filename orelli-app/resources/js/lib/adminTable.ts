import { router } from '@inertiajs/vue3';

export type PaginatedResponse<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export function cleanQueryParams(
    params: Record<string, string | number | boolean | null | undefined>,
): Record<string, string | number> {
    const clean: Record<string, string | number> = {};
    for (const [k, v] of Object.entries(params)) {
        if (v === null || v === undefined || v === '' || v === 'all') {
            continue;
        }
        clean[k] = typeof v === 'boolean' ? (v ? 1 : 0) : v;
    }
    return clean;
}

export function visitAdminTable(
    url: string,
    params: Record<string, string | number | boolean | null | undefined>,
): void {
    router.get(url, cleanQueryParams(params), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

export function formatInr(amount: number): string {
    return '₹' + Math.round(amount || 0).toLocaleString('en-IN');
}

export function formatDateTime(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) {
        return iso;
    }
    return d.toLocaleString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
