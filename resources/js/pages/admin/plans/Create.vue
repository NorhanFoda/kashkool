<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PlanForm from '@/components/plans/PlanForm.vue';
import { create, index } from '@/routes/admin/plans';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'الباقات', href: index() },
            { title: 'باقة جديدة', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="باقة جديدة" />

    <div class="mx-auto w-full max-w-6xl p-4">
        <Heading
            title="باقة جديدة"
            description="السعر بالجنيه في الشهر، وحد فاضي معناه من غير حد."
        />

        <PlanForm submit-label="إضافة الباقة" />
    </div>
</template>
