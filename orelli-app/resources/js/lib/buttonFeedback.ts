import { router } from '@inertiajs/vue3';

/**
 * Shows a spinner on whatever the user clicked until the request it started is done,
 * and ignores further clicks meanwhile. Works for every button, link and dropdown that
 * talks to the server through Inertia, so pages need no loading code of their own.
 * Styles: [data-busy] in app.css.
 */
const TRIGGERS =
    'button, a[href], [data-slot="button"], [role="menuitem"], [role="switch"], [role="checkbox"]';
const MIN_VISIBLE_MS = 400; // Long enough to be noticed when the server answers instantly.
const DOWNLOAD_MS = 2500; // The browser does not tell us when a file download starts.

type Visit = { method: string; url: URL | string; prefetch?: boolean };
type Running = { key: string; write: boolean; release: () => void };

let trigger: HTMLElement | null = null;
let triggerTimer = 0;
const waiting = new Map<string, HTMLElement>();
let running: Running[] = [];

const visitKey = (visit: Visit): string =>
    `${visit.method.toLowerCase()} ${new URL(String(visit.url), location.href).pathname}`;

function remember(el: HTMLElement | null): void {
    trigger = el;
    window.clearTimeout(triggerTimer);
    // Only requests started by this very click count, not a later background reload.
    triggerTimer = window.setTimeout(() => (trigger = null), 50);
}

function markBusy(el: HTMLElement): () => void {
    const since = Date.now();
    const style = getComputedStyle(el);
    el.style.setProperty('--busy-color', style.color);
    el.dataset.busy = style.position === 'static' ? 'static' : 'placed';
    el.setAttribute('aria-busy', 'true');

    return () => {
        window.setTimeout(
            () => {
                delete el.dataset.busy;
                el.removeAttribute('aria-busy');
                el.style.removeProperty('--busy-color');
            },
            Math.max(0, MIN_VISIBLE_MS - (Date.now() - since)),
        );
    };
}

function onClick(event: MouseEvent): void {
    const target = event.target instanceof Element ? event.target : null;
    if (target?.closest('[data-busy]')) {
        event.preventDefault();
        event.stopImmediatePropagation();

        return;
    }

    const el = target?.closest<HTMLElement>(TRIGGERS) ?? null;
    remember(el);

    if (
        el instanceof HTMLAnchorElement &&
        new URL(el.href, location.href).pathname.endsWith('/export')
    ) {
        window.setTimeout(markBusy(el), DOWNLOAD_MS);
    }
}

function onChange(event: Event): void {
    const el = event.target;
    if (
        el instanceof HTMLSelectElement ||
        (el instanceof HTMLInputElement && el.type === 'checkbox')
    ) {
        remember(el);
    }
}

export function initializeButtonFeedback(): void {
    if (typeof window === 'undefined') {
        return;
    }

    document.addEventListener('click', onClick, true);
    document.addEventListener('change', onChange, true);

    router.on('before', (event) => {
        const visit = event.detail.visit as Visit;
        const key = visitKey(visit);
        waiting.delete(key); // Left over if another listener cancelled the earlier visit.
        if (visit.prefetch || !trigger) {
            return;
        }
        // The same save from a second button (e.g. top and bottom "Save") while the first still runs.
        if (running.some((r) => r.write && r.key === key)) {
            return false;
        }
        waiting.set(key, trigger);
    });

    router.on('start', (event) => {
        const visit = event.detail.visit as Visit;
        const key = visitKey(visit);
        const el = waiting.get(key);
        waiting.delete(key);
        if (el && !visit.prefetch) {
            running.push({
                key,
                write: visit.method.toLowerCase() !== 'get',
                release: markBusy(el),
            });
        }
    });

    router.on('finish', (event) => {
        const key = visitKey(event.detail.visit as Visit);
        running.filter((r) => r.key === key).forEach((r) => r.release());
        running = running.filter((r) => r.key !== key);
    });
}
