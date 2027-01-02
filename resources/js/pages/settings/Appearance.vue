<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'المظهر',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="المظهر" />

    <h1 class="sr-only">المظهر</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="المظهر"
            description="اختار شكل السيستم: فاتح أو غامق أو زي جهازك"
        />
        <AppearanceTabs />
    </div>
</template>
