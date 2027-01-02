<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import NewDateForm from '@/components/groups/NewDateForm.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { edit, index, show } from '@/routes/groups';
import { show as showSession } from '@/routes/sessions';
import { index as sessionMessages } from '@/routes/sessions/messages';
import { edit as editStudent } from '@/routes/students';
import type {
    Group,
    GroupSession,
    GroupStudent,
    Paginated,
    SessionStatus,
} from '@/types';

const props = defineProps<{
    group: Group;
    students: GroupStudent[];
    sessions: Paginated<GroupSession>;
    sessionCounts: Partial<Record<SessionStatus, number>>;
    filters: { status: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المجموعات', href: index() }],
    },
});

// The cancelled session whose new date is being chosen. Its form opens above the table, so it fits a phone.
const newDateFor = ref<GroupSession | null>(null);
const newDatePanel = useTemplateRef<HTMLElement>('newDatePanel');

function chooseNewDate(session: GroupSession): void {
    newDateFor.value = session;
    void nextTick(() =>
        newDatePanel.value?.scrollIntoView({ block: 'center' }),
    );
}

const statusOptions: { value: string; label: string }[] = [
    { value: 'all', label: 'الكل' },
    { value: 'scheduled', label: 'مجدولة' },
    { value: 'held', label: 'تمت' },
    { value: 'cancelled', label: 'ملغاة' },
    { value: 'moved', label: 'مؤجلة' },
];

const badgeVariants: Record<
    SessionStatus,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    scheduled: 'outline',
    held: 'default',
    cancelled: 'destructive',
    moved: 'secondary',
};

const totalSessions = computed(() =>
    Object.values(props.sessionCounts).reduce(
        (sum, count) => sum + (count ?? 0),
        0,
    ),
);

function countFor(value: string): number {
    return value === 'all'
        ? totalSessions.value
        : (props.sessionCounts[value as SessionStatus] ?? 0);
}

function filterUrl(value: string) {
    return show(props.group.id, {
        query: { status: value === 'all' ? undefined : value },
    });
}

function feeLabel(student: GroupStudent): string {
    if (student.custom_fee === null) {
        return 'سعر المجموعة';
    }

    return student.custom_fee === 0 ? 'معفي' : `${student.custom_fee} جنيه`;
}

function hasAttendance(session: GroupSession): boolean {
    return (
        session.present_count + session.absent_count + session.late_count > 0
    );
}
</script>

<template>
    <Head :title="group.name" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-8 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                class="mb-0"
                :title="group.name"
                :description="
                    group.level
                        ? `${group.subject} · ${group.level}`
                        : group.subject
                "
            />

            <Button as-child variant="outline">
                <Link :href="edit(group.id)">
                    <Pencil />
                    تعديل
                </Link>
            </Button>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>بيانات المجموعة</CardTitle>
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
                            >{{ slot.start_time }} - {{ slot.end_time }}</span
                        >
                    </Badge>
                </div>

                <dl class="grid gap-1 text-sm" data-test="group-details">
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">الحالة</dt>
                        <dd>{{ group.status_label }}</dd>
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
                        <dt class="text-muted-foreground">الطلاب</dt>
                        <dd>{{ students.length }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">الحصص</dt>
                        <dd>{{ totalSessions }}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <section class="flex flex-col gap-3" data-test="group-students">
            <h2 class="text-lg font-semibold">
                الطلاب المشتركين ({{ students.length }})
            </h2>

            <div
                v-if="students.length === 0"
                class="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                مفيش طلاب مشتركين في المجموعة دي.
            </div>

            <div v-else class="overflow-x-auto rounded-md border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-muted-foreground">
                        <tr>
                            <th
                                class="px-4 py-3 text-start font-medium whitespace-nowrap"
                            >
                                الطالب
                            </th>
                            <th
                                class="px-4 py-3 text-start font-medium whitespace-nowrap"
                            >
                                اشترك من
                            </th>
                            <th
                                class="px-4 py-3 text-start font-medium whitespace-nowrap"
                            >
                                السعر
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="student in students"
                            :key="student.id"
                            class="border-t"
                            data-test="group-student-row"
                        >
                            <td class="px-4 py-3">
                                <Link
                                    :href="editStudent(student.id)"
                                    class="font-medium hover:underline"
                                >
                                    {{ student.name }}
                                </Link>
                                <Badge
                                    v-if="student.status === 'inactive'"
                                    variant="secondary"
                                    class="ms-2"
                                >
                                    {{ student.status_label }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap" dir="ltr">
                                {{ student.started_at }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ feeLabel(student) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="flex flex-col gap-3" data-test="group-sessions">
            <h2 class="text-lg font-semibold">الحصص</h2>

            <nav class="flex flex-wrap gap-2" aria-label="حالة الحصة">
                <Button
                    v-for="option in statusOptions"
                    :key="option.value"
                    as-child
                    size="sm"
                    :variant="
                        filters.status === option.value ? 'default' : 'outline'
                    "
                >
                    <Link
                        :href="filterUrl(option.value)"
                        preserve-scroll
                        :data-test="`filter-${option.value}`"
                    >
                        {{ option.label }} ({{ countFor(option.value) }})
                    </Link>
                </Button>
            </nav>

            <div
                v-if="newDateFor"
                ref="newDatePanel"
                class="rounded-md border border-t-4 border-t-primary bg-card p-4 text-sm"
                data-test="new-date-panel"
            >
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-medium">
                        ميعاد بديل لحصة {{ newDateFor.weekday_label }}
                        <span dir="ltr">{{ newDateFor.date }}</span>
                    </h3>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="newDateFor = null"
                        >إغلاق</Button
                    >
                </div>
                <NewDateForm
                    :key="newDateFor.id"
                    :group-id="group.id"
                    :session-id="newDateFor.id"
                    submit-label="حفظ الميعاد البديل"
                    @success="newDateFor = null"
                />
            </div>

            <div
                v-if="sessions.data.length === 0"
                class="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                مفيش حصص بالحالة دي.
            </div>

            <div v-else class="overflow-x-auto rounded-md border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-muted-foreground">
                        <tr>
                            <th
                                class="px-4 py-3 text-start font-medium whitespace-nowrap"
                            >
                                اليوم
                            </th>
                            <th
                                class="px-4 py-3 text-start font-medium whitespace-nowrap"
                            >
                                الميعاد
                            </th>
                            <th
                                class="px-4 py-3 text-start font-medium whitespace-nowrap"
                            >
                                الحالة
                            </th>
                            <th
                                class="px-4 py-3 text-start font-medium whitespace-nowrap"
                            >
                                الحضور
                            </th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="session in sessions.data"
                            :key="session.id"
                            class="border-t"
                            data-test="group-session-row"
                        >
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ session.weekday_label }}
                                <span dir="ltr">{{ session.date }}</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap" dir="ltr">
                                {{ session.start_time }} -
                                {{ session.end_time }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <Badge
                                        :variant="badgeVariants[session.status]"
                                    >
                                        {{ session.status_label }}
                                    </Badge>
                                    <Badge
                                        v-if="session.source !== 'scheduled'"
                                        variant="outline"
                                    >
                                        {{ session.source_label }}
                                    </Badge>
                                    <span
                                        v-if="session.makeup_date"
                                        class="text-xs text-muted-foreground"
                                    >
                                        تعويضها يوم
                                        <span dir="ltr">{{
                                            session.makeup_date
                                        }}</span>
                                    </span>
                                </div>
                            </td>
                            <td
                                class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                            >
                                <template v-if="hasAttendance(session)">
                                    حاضر {{ session.present_count }} · غايب
                                    {{ session.absent_count }} · متأخر
                                    {{ session.late_count }}
                                </template>
                                <template v-else>-</template>
                            </td>
                            <td class="px-4 py-3 text-end whitespace-nowrap">
                                <Button
                                    v-if="
                                        session.status === 'cancelled' &&
                                        group.status === 'active'
                                    "
                                    size="sm"
                                    variant="secondary"
                                    data-test="new-date-button"
                                    @click="chooseNewDate(session)"
                                    >ميعاد بديل</Button
                                >
                                <Button
                                    v-if="
                                        session.status === 'cancelled' ||
                                        session.status === 'moved'
                                    "
                                    as-child
                                    size="sm"
                                    variant="ghost"
                                >
                                    <Link
                                        :href="sessionMessages(session.id)"
                                        data-test="session-messages-link"
                                        >الرسائل</Link
                                    >
                                </Button>
                                <Button
                                    as-child
                                    size="sm"
                                    :variant="
                                        session.can_mark ? 'default' : 'outline'
                                    "
                                >
                                    <Link
                                        :href="showSession(session.id)"
                                        data-test="session-attendance-link"
                                    >
                                        {{
                                            session.can_mark ? 'الحضور' : 'عرض'
                                        }}
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="sessions.meta.last_page > 1"
                class="flex items-center justify-between gap-2 text-sm"
            >
                <Button
                    as-child
                    variant="outline"
                    size="sm"
                    :disabled="!sessions.links.prev"
                >
                    <Link
                        v-if="sessions.links.prev"
                        :href="sessions.links.prev"
                        preserve-scroll
                        >السابق</Link
                    >
                    <span v-else>السابق</span>
                </Button>
                <span class="text-muted-foreground">
                    {{ sessions.meta.current_page }} /
                    {{ sessions.meta.last_page }} · {{ sessions.meta.total }}
                    حصة
                </span>
                <Button
                    as-child
                    variant="outline"
                    size="sm"
                    :disabled="!sessions.links.next"
                >
                    <Link
                        v-if="sessions.links.next"
                        :href="sessions.links.next"
                        preserve-scroll
                        >التالي</Link
                    >
                    <span v-else>التالي</span>
                </Button>
            </div>
        </section>
    </div>
</template>
