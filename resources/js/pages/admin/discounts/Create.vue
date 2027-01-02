<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DiscountForm from '@/components/discounts/DiscountForm.vue';
import Heading from '@/components/Heading.vue';
import { create, index } from '@/routes/admin/discounts';
import type { PlanOption } from '@/types';

defineProps<{
    plans: PlanOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'الخصومات', href: index() },
            { title: 'خصم جديد', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="خصم جديد" />

    <div class="mx-auto w-full max-w-6xl p-4">
        <Heading
            title="خصم جديد"
            description="بياخده المركز الجديد اللي يتفعّل اشتراكه في أيام الخصم. المشتركين القدام مش بيتأثروا."
        />

        <DiscountForm :plans="plans" submit-label="إضافة الخصم" />
    </div>
</template>
