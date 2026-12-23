<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Trash2 } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { create, destroy, edit, index, show } from '@/routes/groups';
import type { Group } from '@/types';

defineProps<{
    groups: Group[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المجموعات', href: index() }],
    },
});

function remove(group: Group): void {
    if (confirm(`هتحذف مجموعة "${group.name}" وكل حصصها. متأكد؟`)) {
        router.delete(destroy.url(group.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="المجموعات" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                class="mb-0"
                title="المجموعات"
                description="مجموعاتك ومواعيدها ورسومها"
            />

            <Button as-child>
                <Link :href="create()">
                    <Plus />
                    مجموعة جديدة
                </Link>
            </Button>
        </div>

        <div
            v-if="groups.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            لسه مفيش مجموعات. أضف أول مجموعة وحدد مواعيدها وهتتجهز الحصص
            تلقائياً.
        </div>

        <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Card v-for="group in groups" :key="group.id">
                <CardHeader>
                    <CardTitle>
                        <Link :href="show(group.id)" class="hover:underline">{{
                            group.name
                        }}</Link>
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ group.subject
                        }}<template v-if="group.level">
                            · {{ group.level }}</template
                        >
                    </p>
                </CardHeader>

                <CardContent class="grid gap-4">
                    <div class="flex flex-wrap gap-2">
                        <Badge
                            v-for="slot in group.schedules"
                            :key="`${slot.weekday}-${slot.start_time}`"
                            variant="secondary"
                        >
                            {{ slot.weekday_label }}
                            <span dir="ltr"
                                >{{ slot.start_time }} -
                                {{ slot.end_time }}</span
                            >
                        </Badge>
                    </div>

                    <dl class="grid gap-1 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted-foreground">الطلاب</dt>
                            <dd>{{ group.students_count }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted-foreground">الرسوم</dt>
                            <dd>
                                {{ group.fee_amount }} جنيه ·
                                {{ group.fee_type_label }}
                                <template v-if="group.due_day">
                                    · آخر موعد يوم {{ group.due_day }} من الشهر
                                    التالي</template
                                >
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted-foreground">الفترة</dt>
                            <dd dir="ltr">
                                {{ group.starts_on }} → {{ group.ends_on }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted-foreground">أقرب حصة</dt>
                            <dd dir="ltr">
                                {{ group.next_session_date ?? '-' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="flex gap-2">
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            class="flex-1"
                        >
                            <Link :href="show(group.id)">
                                <Eye />
                                عرض
                            </Link>
                        </Button>
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            class="flex-1"
                        >
                            <Link :href="edit(group.id)">
                                <Pencil />
                                تعديل
                            </Link>
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            aria-label="حذف المجموعة"
                            @click="remove(group)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
