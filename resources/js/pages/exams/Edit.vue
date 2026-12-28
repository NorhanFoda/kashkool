<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ExamController from '@/actions/App/Http/Controllers/ExamController';
import ExamForm from '@/components/exams/ExamForm.vue';
import Heading from '@/components/Heading.vue';
import { index } from '@/routes/exams';
import type { Exam } from '@/types';

defineProps<{
    exam: Exam;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'الامتحانات', href: index() },
            { title: 'تعديل الامتحان', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="تعديل الامتحان" />

    <div class="mx-auto w-full max-w-2xl p-4">
        <Heading
            title="تعديل الامتحان"
            description="لو غيرت الاسم أو التاريخ، الرسائل اللي لسه ما اتفتحتش بتتحدث."
        />

        <ExamForm
            :form-props="ExamController.update.form({ exam: exam.id })"
            :exam="exam"
            submit-label="حفظ التعديلات"
        />
    </div>
</template>
