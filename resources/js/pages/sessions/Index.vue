<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/sessions';
import type { DaySession } from '@/types';

const props = defineProps<{
    sessions: DaySession[];
    date: string;
    previousDate: string;
    nextDate: string;
    isToday: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الحصص', href: index() }],
    },
});

const th = 'px-4 py-3 text-start font-medium whitespace-nowrap';

function goTo(date: string): void {
    router.get(index.url(), { date }, { preserveState: true });
}

function onPick(event: Event): void {
    const value = (event.target as HTMLInputElement).value;

    if (value) {
        goTo(value);
    }
}

function badgeVariant(
    status: DaySession['status'],
): 'default' | 'secondary' | 'outline' | 'destructive' {
    return {
        scheduled: 'outline',
        held: 'secondary',
        cancelled: 'destructive',
        moved: 'outline',
    }[status] as 'default' | 'secondary' | 'outline' | 'destructive';
}
</script>

<template>
    <Head title="الحصص" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="الحصص"
            description="حصص اليوم وتسجيل الحضور"
        />

        <div class="flex flex-wrap items-center gap-2">
            <Button
                variant="outline"
                size="icon"
                aria-label="اليوم السابق"
                @click="goTo(previousDate)"
            >
                <ChevronRight />
            </Button>
            <Input
                type="date"
                dir="ltr"
                class="w-44 text-start"
                :model-value="date"
                data-test="sessions-date"
                @change="onPick"
            />
            <Button
                variant="outline"
                size="icon"
                aria-label="اليوم التالي"
                @click="goTo(nextDate)"
            >
                <ChevronLeft />
            </Button>
            <Button
                v-if="!isToday"
                variant="ghost"
                @click="router.get(index.url())"
            >
                النهاردة
            </Button>
        </div>

        <div
            v-if="sessions.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش حصص في اليوم ده.
        </div>

        <div v-else class="overflow-x-auto rounded-md border">
            <table class="w-full text-sm" data-test="sessions-table">
                <thead class="bg-muted/50 text-muted-foreground">
                    <tr>
                        <th :class="th">الوقت</th>
                        <th :class="th">المجموعة</th>
                        <th :class="th">الحالة</th>
                        <th :class="th">حاضر</th>
                        <th :class="th">غايب</th>
                        <th :class="th">متأخر</th>
                        <th class="px-4 py-3">
                            <span class="sr-only">إجراءات</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="session in sessions" :key="session.id">
                        <td class="px-4 py-3 whitespace-nowrap" dir="ltr">
                            {{ session.start_time }} - {{ session.end_time }}
                        </td>
                        <td class="px-4 py-3 font-medium whitespace-nowrap">
                            {{ session.group_name }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <Badge :variant="badgeVariant(session.status)">
                                {{ session.status_label }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">{{ session.present_count }}</td>
                        <td class="px-4 py-3">{{ session.absent_count }}</td>
                        <td class="px-4 py-3">{{ session.late_count }}</td>
                        <td class="px-4 py-3 text-end whitespace-nowrap">
                            <Button
                                v-if="session.can_mark"
                                as-child
                                size="sm"
                                data-test="open-attendance"
                            >
                                <Link :href="show(session.id)">الحضور</Link>
                            </Button>
                            <Button
                                v-else-if="
                                    session.status === 'scheduled' ||
                                    session.status === 'held'
                                "
                                as-child
                                size="sm"
                                variant="outline"
                            >
                                <Link :href="show(session.id)">عرض</Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
