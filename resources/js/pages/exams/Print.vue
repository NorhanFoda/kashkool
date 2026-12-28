<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import RichText from '@/components/exams/RichText.vue';
import { Button } from '@/components/ui/button';
import { index as examsIndex } from '@/routes/exams';
import { index as questionsIndex } from '@/routes/exams/questions';
import type { Exam, ExamQuestion } from '@/types';

defineProps<{
    exam: Exam;
    questions: ExamQuestion[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الامتحانات', href: examsIndex() }],
    },
});

function print(): void {
    window.print();
}
</script>

<template>
    <Head :title="`طباعة ${exam.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
        <div class="flex flex-wrap gap-2 print:hidden">
            <Button data-test="print-exam" @click="print">طباعة</Button>
            <Button as-child variant="ghost">
                <Link :href="questionsIndex.url({ exam: exam.id })">
                    رجوع للأسئلة
                </Link>
            </Button>
        </div>

        <article
            class="exam-paper rounded-md border p-6"
            data-test="exam-paper"
        >
            <header class="mb-6 border-b pb-4 text-center">
                <h1 class="text-xl font-bold">{{ exam.center_name }}</h1>
                <p class="mt-1 text-base font-semibold">{{ exam.title }}</p>
                <p class="text-sm">
                    {{ exam.group_name }} · {{ exam.date }} · الدرجة النهائية
                    {{ exam.max_score }}
                </p>
                <p class="mt-4 text-start text-sm">
                    اسم الطالب: ..........................................
                </p>
            </header>

            <ol class="flex flex-col gap-5">
                <li
                    v-for="(item, position) in questions"
                    :key="item.id"
                    class="exam-question flex items-start gap-2"
                    data-test="paper-question"
                >
                    <span class="font-bold">{{ position + 1 }}.</span>
                    <div class="flex-1">
                        <RichText class="font-bold" :html="item.question" />
                        <RichText
                            v-if="item.answer"
                            class="mt-1 font-normal"
                            :html="item.answer"
                        />
                    </div>
                    <span class="text-sm whitespace-nowrap">
                        ({{ item.points }} درجة)
                    </span>
                </li>
            </ol>
        </article>
    </div>
</template>

<style>
.exam-question {
    break-inside: avoid;
}

@media print {
    body * {
        visibility: hidden;
    }

    .exam-paper,
    .exam-paper * {
        visibility: visible;
    }

    .exam-paper {
        position: absolute;
        inset-inline: 0;
        top: 0;
        border: 0;
    }
}
</style>
