<template>
    <div class="rich-text-editor">
        <div v-if="editor" class="rich-text-toolbar">
            <button type="button" class="btn btn-sm" :class="buttonClass('bold')" title="Bold" @click="editor.chain().focus().toggleBold().run()">
                <i class="fa fa-bold"></i>
            </button>
            <button type="button" class="btn btn-sm" :class="buttonClass('italic')" title="Italic" @click="editor.chain().focus().toggleItalic().run()">
                <i class="fa fa-italic"></i>
            </button>
            <button type="button" class="btn btn-sm" :class="buttonClass('heading', { level: 2 })" title="Heading" @click="editor.chain().focus().toggleHeading({ level: 2 }).run()">
                H2
            </button>
            <button type="button" class="btn btn-sm" :class="buttonClass('bulletList')" title="Bullet List" @click="editor.chain().focus().toggleBulletList().run()">
                <i class="fa fa-list-ul"></i>
            </button>
            <button type="button" class="btn btn-sm" :class="buttonClass('orderedList')" title="Numbered List" @click="editor.chain().focus().toggleOrderedList().run()">
                <i class="fa fa-list-ol"></i>
            </button>
            <button type="button" class="btn btn-sm" :class="buttonClass('blockquote')" title="Quote" @click="editor.chain().focus().toggleBlockquote().run()">
                <i class="fa fa-quote-left"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" title="Link" @click="setLink">
                <i class="fa fa-link"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" title="Image URL" @click="setImage">
                <i class="fa fa-image"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" title="Undo" :disabled="!editor.can().undo()" @click="editor.chain().focus().undo().run()">
                <i class="fa fa-undo"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" title="Redo" :disabled="!editor.can().redo()" @click="editor.chain().focus().redo().run()">
                <i class="fa fa-redo"></i>
            </button>
        </div>

        <EditorContent :editor="editor" class="rich-text-content" />
    </div>
</template>

<script setup>
    import { computed, watch } from 'vue';
    import { EditorContent, useEditor } from '@tiptap/vue-3';
    import StarterKit from '@tiptap/starter-kit';
    import Image from '@tiptap/extension-image';

    const props = defineProps({
        modelValue: {
            type: String,
            default: '',
        },
        minHeight: {
            type: Number,
            default: 220,
        },
    });

    const emit = defineEmits(['update:modelValue']);

    const editor = useEditor({
        content: props.modelValue || '',
        extensions: [
            StarterKit,
            Image.configure({
                inline: false,
                allowBase64: true,
            }),
        ],
        editorProps: {
            attributes: {
                class: 'rich-text-prosemirror',
            },
        },
        onUpdate: ({ editor }) => {
            emit('update:modelValue', editor.getHTML());
        },
    });

    const editorMinHeight = computed(() => `${props.minHeight}px`);

    watch(() => props.modelValue, (value) => {
        if (! editor.value) {
            return;
        }

        if (editor.value.getHTML() === (value || '')) {
            return;
        }

        editor.value.commands.setContent(value || '', {
            emitUpdate: false,
        });
    });

    const buttonClass = (name, attributes = {}) => {
        return editor.value?.isActive(name, attributes) ? 'btn-primary' : 'btn-outline-secondary';
    };

    const setLink = () => {
        const previousUrl = editor.value?.getAttributes('link').href || '';
        const url = window.prompt('Masukkan URL link', previousUrl);

        if (url === null) {
            return;
        }

        if (url === '') {
            editor.value.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }

        editor.value.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
    };

    const setImage = () => {
        const url = window.prompt('Masukkan URL gambar');

        if (! url) {
            return;
        }

        editor.value.chain().focus().setImage({ src: url }).run();
    };
</script>

<style scoped>
    .rich-text-editor {
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        background: #fff;
        overflow: hidden;
    }

    .rich-text-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        padding: 0.5rem;
        border-bottom: 1px solid #e5e7eb;
        background: #f8fafc;
    }

    .rich-text-content {
        min-height: v-bind(editorMinHeight);
    }

    :deep(.rich-text-prosemirror) {
        min-height: v-bind(editorMinHeight);
        padding: 0.875rem 1rem;
        outline: none;
    }

    :deep(.rich-text-prosemirror p) {
        margin-bottom: 0.75rem;
    }

    :deep(.rich-text-prosemirror ul),
    :deep(.rich-text-prosemirror ol) {
        padding-left: 1.25rem;
    }

    :deep(.rich-text-prosemirror img) {
        max-width: 100%;
        height: auto;
        border-radius: 0.35rem;
    }

    :deep(.rich-text-prosemirror blockquote) {
        padding-left: 1rem;
        border-left: 4px solid #cbd5e1;
        color: #475569;
    }
</style>
