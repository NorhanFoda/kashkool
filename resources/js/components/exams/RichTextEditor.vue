<script setup lang="ts">
import { Bold, Italic, List, ListOrdered, Underline } from '@lucide/vue';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { watch } from 'vue';
import { Button } from '@/components/ui/button';

// A small word-processor box: bold, italic, underline and two kinds of lists, nothing else. The server
// cleans whatever is sent (SanitizeRichText), so this only has to be pleasant to type in.
const props = defineProps<{
    id?: string;
    invalid?: boolean;
}>();

const model = defineModel<string>({ default: '' });

const editor = useEditor({
    content: model.value,
    extensions: [
        StarterKit.configure({
            blockquote: false,
            code: false,
            codeBlock: false,
            heading: false,
            horizontalRule: false,
            link: false,
            strike: false,
        }),
    ],
    editorProps: {
        attributes: {
            ...(props.id ? { id: props.id } : {}),
            dir: 'rtl',
            class: 'rich-text min-h-24 px-3 py-2 text-base outline-none md:text-sm',
        },
    },
    onUpdate: ({ editor: current }) => {
        model.value = current.isEmpty ? '' : current.getHTML();
    },
});

// When the form is reset or another question is opened, the box follows the value.
watch(model, (value) => {
    const current = editor.value;

    if (current === undefined) {
        return;
    }

    const html = current.isEmpty ? '' : current.getHTML();

    if (value !== html) {
        current.commands.setContent(value, { emitUpdate: false });
    }
});
</script>

<template>
    <div
        class="rounded-md border border-input bg-transparent shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 dark:bg-input/30"
        :class="{ 'border-destructive': invalid }"
    >
        <div v-if="editor" class="flex gap-1 border-b p-1">
            <Button
                type="button"
                size="icon-sm"
                :variant="editor.isActive('bold') ? 'secondary' : 'ghost'"
                aria-label="عريض"
                @click="editor.chain().focus().toggleBold().run()"
            >
                <Bold />
            </Button>
            <Button
                type="button"
                size="icon-sm"
                :variant="editor.isActive('italic') ? 'secondary' : 'ghost'"
                aria-label="مائل"
                @click="editor.chain().focus().toggleItalic().run()"
            >
                <Italic />
            </Button>
            <Button
                type="button"
                size="icon-sm"
                :variant="editor.isActive('underline') ? 'secondary' : 'ghost'"
                aria-label="تحته خط"
                @click="editor.chain().focus().toggleUnderline().run()"
            >
                <Underline />
            </Button>
            <Button
                type="button"
                size="icon-sm"
                :variant="editor.isActive('bulletList') ? 'secondary' : 'ghost'"
                aria-label="قائمة نقطية"
                @click="editor.chain().focus().toggleBulletList().run()"
            >
                <List />
            </Button>
            <Button
                type="button"
                size="icon-sm"
                :variant="
                    editor.isActive('orderedList') ? 'secondary' : 'ghost'
                "
                aria-label="قائمة مرقمة"
                @click="editor.chain().focus().toggleOrderedList().run()"
            >
                <ListOrdered />
            </Button>
        </div>
        <EditorContent :editor="editor" />
    </div>
</template>
