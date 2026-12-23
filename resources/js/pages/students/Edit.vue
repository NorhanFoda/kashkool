<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import StudentController from '@/actions/App/Http/Controllers/StudentController';
import Heading from '@/components/Heading.vue';
import StudentForm from '@/components/students/StudentForm.vue';
import { index } from '@/routes/students';
import type { Student } from '@/types';

const props = defineProps<{
    student: Student;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'الطلاب', href: index() },
            { title: 'تعديل الطالب', href: index() },
        ],
    },
});
</script>

<template>
    <Head :title="`تعديل ${props.student.name}`" />

    <div class="mx-auto w-full max-w-2xl p-4">
        <Heading
            :title="props.student.name"
            description="عدّل بيانات الطالب وأولياء أمره."
        />

        <StudentForm
            :form-props="StudentController.update.form(props.student.id)"
            :student="props.student"
            submit-label="حفظ التعديلات"
        />
    </div>
</template>
