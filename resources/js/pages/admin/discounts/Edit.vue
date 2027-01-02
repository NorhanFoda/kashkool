<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DiscountForm from '@/components/discounts/DiscountForm.vue';
import Heading from '@/components/Heading.vue';
import { index } from '@/routes/admin/discounts';
import type { Discount } from '@/types';

defineProps<{
    discount: Discount;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الخصومات', href: index() }],
    },
});
</script>

<template>
    <Head :title="`خصم ${discount.plan_name}`" />

    <div class="mx-auto w-full max-w-6xl p-4">
        <Heading
            :title="`خصم ${discount.plan_name}`"
            description="التعديل بيأثر على المشتركين الجداد بس. اللي خد الخصم هيكمّل على سعره وشهوره."
        />

        <DiscountForm
            :key="discount.id"
            :discount="discount"
            submit-label="حفظ التعديلات"
        />
    </div>
</template>
