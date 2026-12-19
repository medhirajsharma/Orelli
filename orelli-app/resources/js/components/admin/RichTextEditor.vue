<script setup lang="ts">
import { Highlight } from '@tiptap/extension-highlight';
import { Image } from '@tiptap/extension-image';
import { TableKit } from '@tiptap/extension-table';
import { TextAlign } from '@tiptap/extension-text-align';
import { Color, FontSize, TextStyle } from '@tiptap/extension-text-style';
import { Placeholder } from '@tiptap/extensions';
import { StarterKit } from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    AlignCenter,
    AlignJustify,
    AlignLeft,
    AlignRight,
    Baseline,
    Bold,
    Highlighter,
    ImagePlus,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    RemoveFormatting,
    Strikethrough,
    Table as TableIcon,
    Underline,
    Undo2,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, nextTick, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{ modelValue: string; uploadUrl: string }>();
const emit = defineEmits<{ 'update:modelValue': [html: string] }>();

const uploading = ref(0);
const fileInput = ref<HTMLInputElement | null>(null);
const linkOpen = ref(false);
const linkUrl = ref('');
const linkBar = ref<HTMLElement | null>(null);

const FONT_SIZES = [12, 14, 16, 18, 20, 24, 28, 32, 40];

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: { openOnClick: false, defaultProtocol: 'https' },
        }),
        TextStyle,
        Color,
        FontSize,
        Highlight.configure({ multicolor: true }),
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
        Image.configure({
            resize: {
                enabled: true,
                directions: ['bottom-left', 'bottom-right'],
                minWidth: 80,
                minHeight: 40,
                alwaysPreserveAspectRatio: true,
            },
        }),
        TableKit.configure({ table: { resizable: false } }),
        Placeholder.configure({ placeholder: 'Start writing your article…' }),
    ],
    editorProps: {
        attributes: {
            class: 'blog-editor-content',
            'aria-label': 'Article text',
        },
        handlePaste: (_view, event) => {
            // Word also puts a picture of the copied text on the clipboard: prefer the text.
            if (event.clipboardData?.types.includes('text/html')) {
                return false;
            }
            return uploadFiles(event.clipboardData?.files);
        },
        handleDrop: (view, event, _slice, moved) => {
            if (moved) {
                return false;
            }
            const pos = view.posAtCoords({
                left: event.clientX,
                top: event.clientY,
            })?.pos;
            return uploadFiles(event.dataTransfer?.files, pos);
        },
    },
    onUpdate: ({ editor: e }) =>
        emit('update:modelValue', e.isEmpty ? '' : e.getHTML()),
});

function uploadFiles(files?: FileList | null, pos?: number): boolean {
    const images = Array.from(files ?? []).filter((f) =>
        f.type.startsWith('image/'),
    );
    images.forEach((file) => void uploadImage(file, pos));
    return images.length > 0;
}

async function uploadImage(file: File, pos?: number): Promise<void> {
    if (file.size > 5 * 1024 * 1024) {
        toast.error('Each image must be 5 MB or smaller.');
        return;
    }
    const body = new FormData();
    body.append('image', file);
    const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1];
    uploading.value++;
    try {
        const res = await fetch(props.uploadUrl, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
            },
        });
        const data = (await res.json().catch(() => ({}))) as {
            url?: string;
            message?: string;
        };
        if (!res.ok || !data.url) {
            throw new Error(data.message || 'Could not upload the image.');
        }
        const node = { type: 'image', attrs: { src: data.url } };
        const size = editor.value?.state.doc.content.size ?? 0;
        if (pos === undefined) {
            editor.value?.chain().focus().insertContent(node).run();
        } else {
            editor.value
                ?.chain()
                .focus()
                .insertContentAt(Math.min(pos, size), node)
                .run();
        }
    } catch (e) {
        toast.error(
            e instanceof Error ? e.message : 'Could not upload the image.',
        );
    } finally {
        uploading.value--;
    }
}

function onFilePicked(event: Event): void {
    const input = event.target as HTMLInputElement;
    uploadFiles(input.files);
    input.value = '';
}

const chain = () => editor.value!.chain().focus();
const isActive = (name: string) => editor.value?.isActive(name) ?? false;
const isAligned = (side: string) =>
    editor.value?.isActive({ textAlign: side }) ?? false;

const blockStyle = computed(() => {
    const level = [2, 3, 4].find((l) =>
        editor.value?.isActive('heading', { level: l }),
    );
    return level ? String(level) : 'p';
});

function setBlockStyle(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    if (value === 'p') {
        chain().setParagraph().run();
    } else {
        chain()
            .setHeading({ level: Number(value) as 2 | 3 | 4 })
            .run();
    }
}

const textStyle = (key: string): string =>
    (editor.value?.getAttributes('textStyle')[key] as string | null) ?? '';
const fontSize = computed(() => textStyle('fontSize'));
const textColor = computed(() => textStyle('color') || '#154734');
const highlightColor = computed(
    () =>
        (editor.value?.getAttributes('highlight').color as string | null) ||
        '#ffe58a',
);

function setFontSize(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    if (value) {
        chain().setFontSize(value).run();
    } else {
        chain().unsetFontSize().run();
    }
}

function setTextColor(event: Event): void {
    chain()
        .setColor((event.target as HTMLInputElement).value)
        .run();
}

function setHighlight(event: Event): void {
    chain()
        .setHighlight({ color: (event.target as HTMLInputElement).value })
        .run();
}

async function openLink(): Promise<void> {
    linkUrl.value =
        (editor.value?.getAttributes('link').href as string | null) ?? '';
    linkOpen.value = !linkOpen.value;
    await nextTick();
    linkBar.value?.querySelector('input')?.focus();
}

function applyLink(): void {
    const raw = linkUrl.value.trim();
    linkOpen.value = false;
    if (raw === '') {
        chain().extendMarkRange('link').unsetLink().run();
        return;
    }
    const href = /^(https?:\/\/|mailto:|tel:|\/|#)/i.test(raw)
        ? raw
        : `https://${raw}`;
    const attrs = { href, target: /^https?:/i.test(href) ? '_blank' : null };
    if (editor.value?.state.selection.empty && !isActive('link')) {
        chain()
            .insertContent({
                type: 'text',
                text: raw,
                marks: [{ type: 'link', attrs }],
            })
            .run();
        return;
    }
    chain().extendMarkRange('link').setLink(attrs).run();
}

const imageAlt = computed(
    () => (editor.value?.getAttributes('image').alt as string | null) ?? '',
);

function setImageAlt(value: string | number): void {
    // No focus() here: the cursor must stay in the description box while typing.
    editor.value?.commands.updateAttributes('image', { alt: String(value) });
}

type Tool = {
    label: string;
    icon: Component;
    active?: () => boolean;
    run: () => void;
};

const groups: Tool[][] = [
    [
        {
            label: 'Bold (Ctrl+B)',
            icon: Bold,
            active: () => isActive('bold'),
            run: () => chain().toggleBold().run(),
        },
        {
            label: 'Italic (Ctrl+I)',
            icon: Italic,
            active: () => isActive('italic'),
            run: () => chain().toggleItalic().run(),
        },
        {
            label: 'Underline (Ctrl+U)',
            icon: Underline,
            active: () => isActive('underline'),
            run: () => chain().toggleUnderline().run(),
        },
        {
            label: 'Strikethrough',
            icon: Strikethrough,
            active: () => isActive('strike'),
            run: () => chain().toggleStrike().run(),
        },
    ],
    [
        {
            label: 'Align left',
            icon: AlignLeft,
            active: () => isAligned('left'),
            run: () => chain().setTextAlign('left').run(),
        },
        {
            label: 'Align centre',
            icon: AlignCenter,
            active: () => isAligned('center'),
            run: () => chain().setTextAlign('center').run(),
        },
        {
            label: 'Align right',
            icon: AlignRight,
            active: () => isAligned('right'),
            run: () => chain().setTextAlign('right').run(),
        },
        {
            label: 'Justify',
            icon: AlignJustify,
            active: () => isAligned('justify'),
            run: () => chain().setTextAlign('justify').run(),
        },
    ],
    [
        {
            label: 'Bullet list',
            icon: List,
            active: () => isActive('bulletList'),
            run: () => chain().toggleBulletList().run(),
        },
        {
            label: 'Numbered list',
            icon: ListOrdered,
            active: () => isActive('orderedList'),
            run: () => chain().toggleOrderedList().run(),
        },
        {
            label: 'Quote',
            icon: Quote,
            active: () => isActive('blockquote'),
            run: () => chain().toggleBlockquote().run(),
        },
        {
            label: 'Divider line',
            icon: Minus,
            run: () => chain().setHorizontalRule().run(),
        },
    ],
    [
        {
            label: 'Link',
            icon: LinkIcon,
            active: () => isActive('link'),
            run: () => void openLink(),
        },
        {
            label: 'Insert image',
            icon: ImagePlus,
            run: () => fileInput.value?.click(),
        },
        {
            label: 'Insert table',
            icon: TableIcon,
            active: () => isActive('table'),
            run: () =>
                chain()
                    .insertTable({ rows: 3, cols: 3, withHeaderRow: true })
                    .run(),
        },
        {
            label: 'Clear formatting',
            icon: RemoveFormatting,
            run: () => chain().unsetAllMarks().clearNodes().run(),
        },
    ],
];

const tableTools: { label: string; run: () => void }[] = [
    { label: 'Add row', run: () => chain().addRowAfter().run() },
    { label: 'Add column', run: () => chain().addColumnAfter().run() },
    { label: 'Delete row', run: () => chain().deleteRow().run() },
    { label: 'Delete column', run: () => chain().deleteColumn().run() },
    { label: 'Delete table', run: () => chain().deleteTable().run() },
];

const selectClass =
    'h-8 rounded-md border bg-background px-2 text-xs font-medium';
</script>

<template>
    <div class="rounded-lg border bg-card">
        <div
            class="sticky top-0 z-10 space-y-2 rounded-t-lg border-b bg-card p-2"
        >
            <div
                class="flex flex-wrap items-center gap-x-1 gap-y-1.5"
                role="toolbar"
                aria-label="Text formatting"
            >
                <button
                    type="button"
                    class="rte-tool"
                    title="Undo (Ctrl+Z)"
                    aria-label="Undo"
                    :disabled="!editor?.can().undo()"
                    @mousedown.prevent
                    @click="chain().undo().run()"
                >
                    <Undo2 class="size-4" />
                </button>
                <button
                    type="button"
                    class="rte-tool"
                    title="Redo (Ctrl+Y)"
                    aria-label="Redo"
                    :disabled="!editor?.can().redo()"
                    @mousedown.prevent
                    @click="chain().redo().run()"
                >
                    <Redo2 class="size-4" />
                </button>

                <span class="rte-divider" />
                <select
                    :class="selectClass"
                    aria-label="Paragraph style"
                    :value="blockStyle"
                    @change="setBlockStyle"
                >
                    <option value="p">Normal text</option>
                    <option value="2">Heading 1</option>
                    <option value="3">Heading 2</option>
                    <option value="4">Heading 3</option>
                </select>
                <select
                    :class="selectClass"
                    aria-label="Font size"
                    :value="fontSize"
                    @change="setFontSize"
                >
                    <option value="">Auto size</option>
                    <option
                        v-for="size in FONT_SIZES"
                        :key="size"
                        :value="`${size}px`"
                    >
                        {{ size }}
                    </option>
                </select>

                <label class="rte-tool relative" title="Text colour">
                    <Baseline class="size-4" />
                    <span
                        class="rte-swatch"
                        :style="{ background: textColor }"
                    />
                    <input
                        type="color"
                        class="rte-color"
                        aria-label="Text colour"
                        :value="textColor"
                        @change="setTextColor"
                    />
                </label>
                <label class="rte-tool relative" title="Highlight colour">
                    <Highlighter class="size-4" />
                    <span
                        class="rte-swatch"
                        :style="{ background: highlightColor }"
                    />
                    <input
                        type="color"
                        class="rte-color"
                        aria-label="Highlight colour"
                        :value="highlightColor"
                        @change="setHighlight"
                    />
                </label>

                <template v-for="(group, gi) in groups" :key="gi">
                    <span class="rte-divider" />
                    <button
                        v-for="tool in group"
                        :key="tool.label"
                        type="button"
                        class="rte-tool"
                        :class="{ 'is-active': tool.active?.() }"
                        :title="tool.label"
                        :aria-label="tool.label"
                        :aria-pressed="tool.active?.()"
                        :disabled="!editor"
                        @mousedown.prevent
                        @click="tool.run()"
                    >
                        <component :is="tool.icon" class="size-4" />
                    </button>
                </template>
                <input
                    ref="fileInput"
                    type="file"
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    multiple
                    class="hidden"
                    aria-label="Choose article images"
                    @change="onFilePicked"
                />
            </div>

            <div v-if="linkOpen" ref="linkBar" class="flex items-center gap-2">
                <Input
                    v-model="linkUrl"
                    class="h-8 text-xs"
                    placeholder="Paste a link, e.g. https://example.com or /blends"
                    aria-label="Link address"
                    @keydown.enter.prevent="applyLink"
                    @keydown.esc="linkOpen = false"
                />
                <Button type="button" size="sm" @click="applyLink">
                    {{ linkUrl.trim() ? 'Apply' : 'Remove link' }}
                </Button>
            </div>
            <div
                v-if="editor?.isActive('image')"
                class="flex items-center gap-2"
            >
                <Input
                    :model-value="imageAlt"
                    class="h-8 text-xs"
                    placeholder="Describe this image (helps Google and blind readers)"
                    aria-label="Image description"
                    @update:model-value="setImageAlt"
                />
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="chain().deleteSelection().run()"
                >
                    Remove image
                </Button>
            </div>
            <div
                v-if="editor?.isActive('table')"
                class="flex flex-wrap items-center gap-1.5"
            >
                <Button
                    v-for="tool in tableTools"
                    :key="tool.label"
                    type="button"
                    size="sm"
                    variant="outline"
                    class="h-7 text-xs"
                    @mousedown.prevent
                    @click="tool.run()"
                >
                    {{ tool.label }}
                </Button>
            </div>
            <p v-if="uploading > 0" class="text-xs text-muted-foreground">
                Uploading image…
            </p>
        </div>
        <EditorContent :editor="editor" />
    </div>
</template>

<style>
.rte-tool {
    display: inline-flex;
    width: 2rem;
    height: 2rem;
    flex: none;
    align-items: center;
    justify-content: center;
    border-radius: 0.375rem;
    cursor: pointer;
}
.rte-tool:hover:not(:disabled) {
    background: var(--muted);
}
.rte-tool:disabled {
    opacity: 0.35;
    cursor: default;
}
.rte-tool:focus-visible,
.rte-tool:focus-within {
    outline: 2px solid var(--ring);
}
.rte-tool.is-active {
    background: var(--primary);
    color: var(--primary-foreground);
}
.rte-divider {
    width: 1px;
    height: 1.25rem;
    margin-inline: 0.25rem;
    background: var(--border);
}
.rte-swatch {
    position: absolute;
    right: 0.45rem;
    bottom: 0.2rem;
    left: 0.45rem;
    height: 3px;
    border-radius: 2px;
}
.rte-color {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.blog-editor-content {
    min-height: 26rem;
    max-width: 46rem;
    margin-inline: auto;
    padding: 1.75rem 1.25rem 3rem;
    font-size: 1.05rem;
    line-height: 1.75;
    outline: none;
    overflow-wrap: break-word;
}
.blog-editor-content > * + * {
    margin-top: 1.1em;
}
.blog-editor-content h2 {
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.25;
}
.blog-editor-content h3 {
    font-size: 1.4rem;
    font-weight: 700;
    line-height: 1.3;
}
.blog-editor-content h4 {
    font-size: 1.15rem;
    font-weight: 700;
}
.blog-editor-content ul {
    padding-left: 1.5em;
    list-style: disc;
}
.blog-editor-content ol {
    padding-left: 1.5em;
    list-style: decimal;
}
.blog-editor-content a {
    color: #1f7a57;
    text-decoration: underline;
}
.blog-editor-content blockquote {
    padding: 0.75em 1em;
    border-block: 1px solid var(--border);
    font-size: 1.2em;
    text-align: center;
}
.blog-editor-content mark {
    padding: 0.05em 0.15em;
    border-radius: 3px;
    color: #11221a;
}
.blog-editor-content hr {
    margin-block: 2em;
    border-top: 1px solid var(--border);
}
.blog-editor-content img {
    display: block;
    max-width: 100%;
    height: auto;
    border-radius: 0.75rem;
}
.blog-editor-content [data-resize-container] {
    justify-content: center;
    max-width: 100%;
}
.blog-editor-content [data-resize-wrapper] {
    max-width: 100%;
}
.blog-editor-content [data-resize-handle] {
    width: 14px;
    height: 14px;
    border: 2px solid #fff;
    border-radius: 999px;
    background: #1f7a57;
}
.blog-editor-content [data-resize-handle='bottom-right'] {
    cursor: nwse-resize;
}
.blog-editor-content [data-resize-handle='bottom-left'] {
    cursor: nesw-resize;
}
.blog-editor-content .ProseMirror-selectednode img,
.blog-editor-content img.ProseMirror-selectednode {
    outline: 3px solid var(--ring);
}
.blog-editor-content table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
}
.blog-editor-content th,
.blog-editor-content td {
    padding: 0.4em 0.6em;
    border: 1px solid var(--border);
    text-align: left;
    vertical-align: top;
}
.blog-editor-content th {
    background: var(--muted);
    font-weight: 700;
}
.blog-editor-content .selectedCell {
    background: color-mix(in srgb, var(--ring) 25%, transparent);
}
.blog-editor-content p.is-editor-empty:first-child::before {
    float: left;
    height: 0;
    color: var(--muted-foreground);
    content: attr(data-placeholder);
    pointer-events: none;
}
</style>
