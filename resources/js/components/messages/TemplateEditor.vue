<script setup lang="ts">
import { computed, nextTick, useTemplateRef } from 'vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { MessagePlaceholder } from '@/types';

/** The text of one message type: placeholder buttons, a way back to the built-in text, and a live preview. */
const props = withDefaults(
    defineProps<{
        id: string;
        label?: string;
        defaultText: string;
        placeholders: MessagePlaceholder[];
        error?: string;
    }>(),
    { label: 'نص الرسالة', error: undefined },
);

const text = defineModel<string>({ required: true });
const field = useTemplateRef<HTMLTextAreaElement>('field');

const preview = computed(() =>
    props.placeholders.reduce(
        (result, placeholder) =>
            result.replaceAll(placeholder.key, placeholder.sample),
        text.value,
    ),
);

function insert(token: string): void {
    const start = field.value?.selectionStart ?? text.value.length;
    const end = field.value?.selectionEnd ?? start;

    text.value = text.value.slice(0, start) + token + text.value.slice(end);

    void nextTick(() => {
        field.value?.focus();
        field.value?.setSelectionRange(
            start + token.length,
            start + token.length,
        );
    });
}
</script>

<template>
    <div class="grid gap-2">
        <Label :for="id">{{ label }}</Label>
        <textarea
            :id="id"
            ref="field"
            v-model="text"
            class="min-h-32 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
            maxlength="1000"
            :data-test="id"
        />
        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted-foreground">أضف للنص:</span>
            <Button
                v-for="placeholder in placeholders"
                :key="placeholder.key"
                type="button"
                variant="outline"
                size="sm"
                @click="insert(placeholder.key)"
            >
                {{ placeholder.label }}
            </Button>
        </div>

        <div class="flex">
            <Button
                type="button"
                variant="ghost"
                size="sm"
                @click="text = defaultText"
            >
                الرجوع للنص الأصلي
            </Button>
        </div>

        <div class="rounded-md border border-dashed p-3 text-sm">
            <p class="mb-1 text-xs text-muted-foreground">
                شكل الرسالة (بأمثلة):
            </p>
            <p class="whitespace-pre-line">{{ preview }}</p>
        </div>
    </div>
</template>
