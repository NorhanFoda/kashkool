<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import GroupController from '@/actions/App/Http/Controllers/GroupController';
import GroupForm from '@/components/groups/GroupForm.vue';
import Heading from '@/components/Heading.vue';
import { create, index } from '@/routes/groups';
import type { Option } from '@/types';

defineProps<{
    weekdays: Option<number>[];
    feeTypes: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'المجموعات', href: index() },
            { title: 'مجموعة جديدة', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="مجموعة جديدة" />

    <div class="mx-auto w-full max-w-2xl p-4">
        <Heading
            title="مجموعة جديدة"
            description="حدد المادة والمواعيد الأسبوعية، والحصص هتتجهز تلقائياً."
        />

        <GroupForm
            :form-props="GroupController.store.form()"
            :weekdays="weekdays"
            :fee-types="feeTypes"
            submit-label="إنشاء المجموعة"
        />
    </div>
</template>
