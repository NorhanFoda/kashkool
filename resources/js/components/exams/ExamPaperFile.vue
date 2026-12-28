<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, show, store } from '@/routes/exams/paper';
import type { Exam } from '@/types';

const props = defineProps<{
    exam: Exam;
}>();

const form = useForm<{ paper: File | null }>({ paper: null });

const sizeLabel = computed(() =>
    props.exam.paper_size === null
        ? ''
        : `${Math.max(1, Math.round(props.exam.paper_size / 1024))} ك.ب`,
);

function upload(): void {
    form.post(store.url({ exam: props.exam.id }), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function remove(): void {
    if (confirm('هتحذف ملف الامتحان. متأكد؟')) {
        router.delete(destroy.url({ exam: props.exam.id }), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <section
        class="flex flex-col gap-3 rounded-md border p-4"
        data-test="exam-paper-file"
    >
        <h2 class="text-base font-semibold">ملف الامتحان (PDF)</h2>
        <p class="text-sm text-muted-foreground">
            لو الامتحان جاهز عندك برة السيستم، ارفعه PDF (لحد 5 ميجا) وهيتطبع زي
            ما هو.
        </p>

        <div
            v-if="exam.has_paper"
            class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-muted/40 p-3 text-sm"
            data-test="exam-paper-current"
        >
            <span class="break-all"
                >{{ exam.paper_name }} · {{ sizeLabel }}</span
            >
            <div class="flex gap-2">
                <Button as-child variant="outline" size="sm">
                    <a
                        :href="show.url({ exam: exam.id })"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-test="open-paper"
                    >
                        فتح وطباعة
                    </a>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    data-test="remove-paper"
                    @click="remove"
                >
                    حذف الملف
                </Button>
            </div>
        </div>

        <form class="grid gap-2" @submit.prevent="upload">
            <Label for="paper">{{
                exam.has_paper ? 'استبدال الملف' : 'اختار ملف PDF'
            }}</Label>
            <Input
                id="paper"
                type="file"
                accept="application/pdf,.pdf"
                data-test="paper-input"
                @change="
                    form.paper =
                        ($event.target as HTMLInputElement).files?.[0] ?? null
                "
            />
            <InputError :message="form.errors.paper" />
            <Button
                type="submit"
                class="w-fit"
                :disabled="form.processing || form.paper === null"
                data-test="upload-paper"
            >
                <Spinner v-if="form.processing" />
                رفع الملف
            </Button>
        </form>
    </section>
</template>
