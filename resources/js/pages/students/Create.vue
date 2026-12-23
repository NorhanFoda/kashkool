<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import StudentController from '@/actions/App/Http/Controllers/StudentController';
import Heading from '@/components/Heading.vue';
import StudentForm from '@/components/students/StudentForm.vue';
import { create, index } from '@/routes/students';
import type { GroupOption } from '@/types';

defineProps<{
    groups: GroupOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'الطلاب', href: index() },
            { title: 'طالب جديد', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="طالب جديد" />

    <div class="mx-auto w-full max-w-2xl p-4">
        <Heading
            title="طالب جديد"
            description="بيانات الطالب وأولياء أمره، وتقدر تشتركه في مجموعة على طول."
        />

        <StudentForm
            :form-props="StudentController.store.form()"
            :groups="groups"
            submit-label="إضافة الطالب"
        />
    </div>
</template>
