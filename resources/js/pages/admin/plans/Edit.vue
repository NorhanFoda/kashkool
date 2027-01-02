<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PlanForm from '@/components/plans/PlanForm.vue';
import { index } from '@/routes/admin/plans';
import type { Plan } from '@/types';

const props = defineProps<{
    plan: Plan;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الباقات', href: index() }],
    },
});
</script>

<template>
    <Head :title="plan.name" />

    <div class="mx-auto w-full max-w-6xl p-4">
        <Heading
            :title="plan.name"
            description="تغيير السعر مبيأثرش على الاشتراكات الحالية."
        />

        <PlanForm
            :key="props.plan.id"
            :plan="plan"
            submit-label="حفظ التعديلات"
        />
    </div>
</template>
