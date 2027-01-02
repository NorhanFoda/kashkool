<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ExamController from '@/actions/App/Http/Controllers/ExamController';
import ExamForm from '@/components/exams/ExamForm.vue';
import Heading from '@/components/Heading.vue';
import { create, index } from '@/routes/exams';
import type { GroupOption } from '@/types';

defineProps<{
    groups: GroupOption[];
    group_id: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'الامتحانات', href: index() },
            { title: 'امتحان جديد', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="امتحان جديد" />

    <div class="mx-auto w-full max-w-6xl p-4">
        <Heading
            title="امتحان جديد"
            description="اختار المجموعة وحدد الدرجة النهائية، وبعد الحفظ تسجّل درجات الطلاب."
        />

        <ExamForm
            :form-props="ExamController.store.form()"
            :groups="groups"
            :group-id="group_id"
            submit-label="إضافة الامتحان"
        />
    </div>
</template>
