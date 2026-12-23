<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import StudentController from '@/actions/App/Http/Controllers/StudentController';
import Heading from '@/components/Heading.vue';
import StudentEnrollments from '@/components/students/StudentEnrollments.vue';
import StudentForm from '@/components/students/StudentForm.vue';
import { index } from '@/routes/students';
import type { GroupOption, Student } from '@/types';

const props = defineProps<{
    student: Student;
    groups: GroupOption[];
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

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-10 p-4">
        <div>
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

        <StudentEnrollments :student="props.student" :groups="groups" />
    </div>
</template>
