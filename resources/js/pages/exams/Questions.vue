<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp, Pencil, Printer, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ExamPaperFile from '@/components/exams/ExamPaperFile.vue';
import RichText from '@/components/exams/RichText.vue';
import RichTextEditor from '@/components/exams/RichTextEditor.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index, show } from '@/routes/exams';
import { print } from '@/routes/exams/paper';
import { destroy, move, store, update } from '@/routes/exams/questions';
import type { Exam, ExamQuestion } from '@/types';

const props = defineProps<{
    exam: Exam;
    questions: ExamQuestion[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الامتحانات', href: index() }],
    },
});

const editing = ref<ExamQuestion | null>(null);

const form = useForm({
    question: '',
    answer: '',
    points: '',
});

const totalPoints = computed(
    () =>
        Math.round(
            props.questions.reduce((sum, item) => sum + item.points, 0) * 100,
        ) / 100,
);

function resetForm(): void {
    form.reset();
    form.clearErrors();
    editing.value = null;
}

function save(): void {
    const options = {
        preserveScroll: true,
        onSuccess: resetForm,
    };

    if (editing.value === null) {
        form.post(store.url({ exam: props.exam.id }), options);

        return;
    }

    form.put(
        update.url({ exam: props.exam.id, question: editing.value.id }),
        options,
    );
}

function edit(item: ExamQuestion): void {
    editing.value = item;
    form.clearErrors();
    form.question = item.question;
    form.answer = item.answer ?? '';
    form.points = String(item.points);

    document
        .getElementById('question-form')
        ?.scrollIntoView({ behavior: 'smooth' });
}

function shift(item: ExamQuestion, direction: 'up' | 'down'): void {
    router.patch(
        move.url({ exam: props.exam.id, question: item.id }),
        { direction },
        { preserveScroll: true },
    );
}

function remove(item: ExamQuestion): void {
    if (!confirm('هتحذف السؤال ده. متأكد؟')) {
        return;
    }

    router.delete(destroy.url({ exam: props.exam.id, question: item.id }), {
        preserveScroll: true,
        onSuccess: () => {
            if (editing.value?.id === item.id) {
                resetForm();
            }
        },
    });
}
</script>

<template>
    <Head :title="`ورقة ${exam.title}`" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <Heading
                class="mb-0"
                :title="`ورقة الامتحان: ${exam.title}`"
                :description="`${exam.group_name} · ${exam.date}`"
            />
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <Link :href="show(exam.id)" data-test="back-to-grades">
                        الدرجات
                    </Link>
                </Button>
                <Button
                    v-if="questions.length > 0"
                    as-child
                    size="sm"
                    data-test="print-paper"
                >
                    <Link :href="print.url({ exam: exam.id })">
                        <Printer />
                        طباعة الورقة
                    </Link>
                </Button>
            </div>
        </div>

        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 text-sm"
            data-test="points-summary"
        >
            <span>
                مجموع درجات الأسئلة {{ totalPoints }} من
                {{ exam.max_score }}
            </span>
            <span
                v-if="questions.length > 0 && totalPoints !== exam.max_score"
                class="text-amber-600 dark:text-amber-500"
                data-test="points-warning"
            >
                المجموع مختلف عن الدرجة النهائية للامتحان
            </span>
        </div>

        <p
            v-if="questions.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="no-questions"
        >
            لسه ما ضفتش أسئلة. اكتب أول سؤال من تحت.
        </p>

        <ol v-else class="flex flex-col gap-3">
            <li
                v-for="(item, position) in questions"
                :key="item.id"
                class="flex flex-col gap-2 rounded-md border p-4"
                data-test="question-row"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-1 gap-2">
                        <span class="font-semibold">{{ position + 1 }}.</span>
                        <div class="flex-1">
                            <RichText
                                class="font-semibold"
                                :html="item.question"
                            />
                            <RichText
                                v-if="item.answer"
                                class="mt-1"
                                :html="item.answer"
                            />
                        </div>
                    </div>
                    <span
                        class="text-sm whitespace-nowrap text-muted-foreground"
                    >
                        {{ item.points }} درجة
                    </span>
                </div>
                <div class="flex flex-wrap gap-1">
                    <Button
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        :disabled="position === 0"
                        aria-label="فوق"
                        data-test="move-up"
                        @click="shift(item, 'up')"
                    >
                        <ChevronUp />
                    </Button>
                    <Button
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        :disabled="position === questions.length - 1"
                        aria-label="تحت"
                        data-test="move-down"
                        @click="shift(item, 'down')"
                    >
                        <ChevronDown />
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        data-test="edit-question"
                        @click="edit(item)"
                    >
                        <Pencil />
                        تعديل
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        data-test="delete-question"
                        @click="remove(item)"
                    >
                        <Trash2 />
                        حذف
                    </Button>
                </div>
            </li>
        </ol>

        <form
            id="question-form"
            class="flex flex-col gap-4 rounded-md border p-4"
            data-test="question-form"
            @submit.prevent="save"
        >
            <h2 class="text-base font-semibold">
                {{ editing ? 'تعديل السؤال' : 'سؤال جديد' }}
            </h2>

            <div class="grid gap-2">
                <Label for="question" required>السؤال</Label>
                <RichTextEditor
                    id="question"
                    v-model="form.question"
                    :invalid="Boolean(form.errors.question)"
                />
                <InputError :message="form.errors.question" />
            </div>

            <div class="grid gap-2">
                <Label for="answer">الإجابة أو الاختيارات</Label>
                <RichTextEditor
                    id="answer"
                    v-model="form.answer"
                    :invalid="Boolean(form.errors.answer)"
                />
                <InputError :message="form.errors.answer" />
            </div>

            <div class="grid gap-2 sm:max-w-40">
                <Label for="points" required>درجة السؤال</Label>
                <Input
                    id="points"
                    v-model="form.points"
                    type="number"
                    inputmode="decimal"
                    min="0.01"
                    step="any"
                    required
                    data-test="question-points"
                />
                <InputError :message="form.errors.points" />
            </div>

            <div class="flex flex-wrap gap-2">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    data-test="save-question"
                >
                    <Spinner v-if="form.processing" />
                    {{ editing ? 'حفظ التعديل' : 'إضافة السؤال' }}
                </Button>
                <Button
                    v-if="editing"
                    type="button"
                    variant="ghost"
                    @click="resetForm"
                >
                    إلغاء التعديل
                </Button>
            </div>
        </form>

        <ExamPaperFile :exam="exam" />
    </div>
</template>
