<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import GroupController from '@/actions/App/Http/Controllers/GroupController';
import GroupForm from '@/components/groups/GroupForm.vue';
import Heading from '@/components/Heading.vue';
import { index } from '@/routes/groups';
import type { Group, Option, UpcomingSession } from '@/types';

defineProps<{
    group: Group;
    weekdays: Option<number>[];
    feeTypes: Option<string>[];
    upcomingSessions: UpcomingSession[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المجموعات', href: index() }],
    },
});
</script>

<template>
    <Head :title="`تعديل ${group.name}`" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-8 p-4">
        <div>
            <Heading :title="`تعديل ${group.name}`"
                description="لو غيّرت المواعيد، الحصص القادمة اللي لسه مفيهاش حضور هتتحدث." />

            <GroupForm :form-props="GroupController.update.form(group.id)"
                :group="group" :weekdays="weekdays" :fee-types="feeTypes"
                submit-label="حفظ التعديلات" />
        </div>

        <section class="grid gap-3">
            <Heading variant="small" title="الحصص القادمة"
                description="أقرب 8 حصص مجهّزة للمجموعة دي." />

            <p v-if="upcomingSessions.length === 0" class="text-sm text-muted-foreground">
                مفيش حصص قادمة.
            </p>

            <ul v-else class="divide-y rounded-md border">
                <li v-for="session in upcomingSessions" :key="session.id"
                    class="flex items-center justify-between px-3 py-2 text-sm">
                    <span>{{ session.weekday_label }}</span>
                    <span dir="ltr" class="text-muted-foreground">
                        {{ session.date }} · {{ session.start_time }} - {{ session.end_time }}
                    </span>
                </li>
            </ul>
        </section>
    </div>
</template>
