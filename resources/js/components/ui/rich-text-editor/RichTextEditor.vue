<script setup lang="ts">
import { useEditor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Placeholder from '@tiptap/extension-placeholder';
import CharacterCount from '@tiptap/extension-character-count';
import Link from '@tiptap/extension-link';
import { watch, onBeforeUnmount } from 'vue';
import { cn } from '@/lib/utils';
import {
    Bold, Italic, Strikethrough, Code, List, ListOrdered,
    Minus, Link2, Link2Off, Undo, Redo
} from 'lucide-vue-next';

const props = withDefaults(defineProps<{
    modelValue: string;
    placeholder?: string;
    maxLength?: number;
    disabled?: boolean;
    class?: string;
    minHeight?: string;
}>(), {
    placeholder: 'Write something…',
    minHeight: '8rem',
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const editor = useEditor({
    content: props.modelValue,
    editable: !props.disabled,
    extensions: [
        StarterKit,
        Placeholder.configure({ placeholder: props.placeholder }),
        CharacterCount.configure({ limit: props.maxLength }),
        Link.configure({ openOnClick: false, HTMLAttributes: { class: 'underline text-primary' } }),
    ],
    onUpdate({ editor }) {
        // Emit empty string instead of empty paragraph HTML
        const html = editor.isEmpty ? '' : editor.getHTML();
        emit('update:modelValue', html);
    },
});

// Sync external value changes (e.g. form.reset())
watch(() => props.modelValue, (val) => {
    if (!editor.value) return;
    const current = editor.value.isEmpty ? '' : editor.value.getHTML();
    if (val !== current) {
        editor.value.commands.setContent(val ?? '');
    }
});

watch(() => props.disabled, (val) => {
    editor.value?.setEditable(!val);
});

function setLink() {
    const prev = editor.value?.getAttributes('link').href ?? '';
    const url  = window.prompt('URL', prev);
    if (url === null) return;
    if (url === '') {
        editor.value?.chain().focus().unsetLink().run();
    } else {
        editor.value?.chain().focus().setLink({ href: url }).run();
    }
}

onBeforeUnmount(() => editor.value?.destroy());

const charCount    = () => editor.value?.storage.characterCount?.characters() ?? 0;
const remaining    = () => (props.maxLength ?? Infinity) - charCount();
const isNearLimit  = () => props.maxLength !== undefined && remaining() < 100;
</script>

<template>
    <div :class="cn('rounded-md border border-input bg-background text-sm ring-offset-background focus-within:ring-2 focus-within:ring-ring focus-within:ring-offset-2', props.class)">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-0.5 border-b border-input px-2 py-1.5">
            <!-- History -->
            <button
                type="button"
                title="Undo"
                class="rounded p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground disabled:opacity-40"
                :disabled="!editor?.can().undo()"
                @click="editor?.chain().focus().undo().run()"
            ><Undo class="h-3.5 w-3.5" /></button>
            <button
                type="button"
                title="Redo"
                class="rounded p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground disabled:opacity-40"
                :disabled="!editor?.can().redo()"
                @click="editor?.chain().focus().redo().run()"
            ><Redo class="h-3.5 w-3.5" /></button>

            <div class="mx-1 h-4 w-px bg-border" />

            <!-- Inline marks -->
            <button
                type="button"
                title="Bold"
                class="rounded p-1 hover:bg-accent"
                :class="editor?.isActive('bold') ? 'bg-accent text-accent-foreground' : 'text-muted-foreground'"
                @click="editor?.chain().focus().toggleBold().run()"
            ><Bold class="h-3.5 w-3.5" /></button>
            <button
                type="button"
                title="Italic"
                class="rounded p-1 hover:bg-accent"
                :class="editor?.isActive('italic') ? 'bg-accent text-accent-foreground' : 'text-muted-foreground'"
                @click="editor?.chain().focus().toggleItalic().run()"
            ><Italic class="h-3.5 w-3.5" /></button>
            <button
                type="button"
                title="Strikethrough"
                class="rounded p-1 hover:bg-accent"
                :class="editor?.isActive('strike') ? 'bg-accent text-accent-foreground' : 'text-muted-foreground'"
                @click="editor?.chain().focus().toggleStrike().run()"
            ><Strikethrough class="h-3.5 w-3.5" /></button>
            <button
                type="button"
                title="Inline code"
                class="rounded p-1 hover:bg-accent"
                :class="editor?.isActive('code') ? 'bg-accent text-accent-foreground' : 'text-muted-foreground'"
                @click="editor?.chain().focus().toggleCode().run()"
            ><Code class="h-3.5 w-3.5" /></button>

            <div class="mx-1 h-4 w-px bg-border" />

            <!-- Lists -->
            <button
                type="button"
                title="Bullet list"
                class="rounded p-1 hover:bg-accent"
                :class="editor?.isActive('bulletList') ? 'bg-accent text-accent-foreground' : 'text-muted-foreground'"
                @click="editor?.chain().focus().toggleBulletList().run()"
            ><List class="h-3.5 w-3.5" /></button>
            <button
                type="button"
                title="Numbered list"
                class="rounded p-1 hover:bg-accent"
                :class="editor?.isActive('orderedList') ? 'bg-accent text-accent-foreground' : 'text-muted-foreground'"
                @click="editor?.chain().focus().toggleOrderedList().run()"
            ><ListOrdered class="h-3.5 w-3.5" /></button>

            <div class="mx-1 h-4 w-px bg-border" />

            <!-- Block -->
            <button
                type="button"
                title="Horizontal rule"
                class="rounded p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground"
                @click="editor?.chain().focus().setHorizontalRule().run()"
            ><Minus class="h-3.5 w-3.5" /></button>

            <!-- Link -->
            <button
                type="button"
                title="Set link"
                class="rounded p-1 hover:bg-accent"
                :class="editor?.isActive('link') ? 'bg-accent text-accent-foreground' : 'text-muted-foreground'"
                @click="setLink"
            ><Link2 class="h-3.5 w-3.5" /></button>
            <button
                type="button"
                title="Remove link"
                class="rounded p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground disabled:opacity-40"
                :disabled="!editor?.isActive('link')"
                @click="editor?.chain().focus().unsetLink().run()"
            ><Link2Off class="h-3.5 w-3.5" /></button>
        </div>

        <!-- Editor area -->
        <EditorContent
            :editor="editor"
            :style="{ minHeight: minHeight }"
            class="prose prose-sm dark:prose-invert max-w-none px-3 py-2 focus:outline-none [&_.tiptap]:outline-none [&_.tiptap]:min-h-[inherit]"
        />

        <!-- Character count -->
        <div v-if="maxLength !== undefined" class="border-t border-input px-3 py-1 text-right">
            <span
                class="text-xs"
                :class="isNearLimit() ? 'text-destructive' : 'text-muted-foreground'"
            >
                {{ charCount().toLocaleString() }} / {{ maxLength.toLocaleString() }}
            </span>
        </div>
    </div>
</template>

<style>
.tiptap p.is-editor-empty:first-child::before {
    content: attr(data-placeholder);
    float: left;
    color: hsl(var(--muted-foreground));
    pointer-events: none;
    height: 0;
}
</style>
