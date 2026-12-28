<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { index } from '@/routes/admin';

defineProps<{
    counts: { organizations: number; owners: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'إدارة المنصة', href: index() }],
    },
});
</script>

<template>
    <Head title="إدارة المنصة" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="إدارة المنصة"
            description="نظرة سريعة على المراكز المشتركة في كشكول"
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <Card data-test="card-organizations">
                <CardHeader>
                    <CardDescription>المراكز</CardDescription>
                    <CardTitle class="text-2xl">
                        {{ counts.organizations }}
                    </CardTitle>
                </CardHeader>
            </Card>
            <Card data-test="card-owners">
                <CardHeader>
                    <CardDescription>أصحاب المراكز</CardDescription>
                    <CardTitle class="text-2xl">{{ counts.owners }}</CardTitle>
                </CardHeader>
            </Card>
        </div>
    </div>
</template>
