<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarCheck, UserPlus, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import NotebookCover from '@/components/notebook/NotebookCover.vue';
import NotebookPage from '@/components/notebook/NotebookPage.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { dashboard } from '@/routes';
import { index as chargesIndex } from '@/routes/charges';
import { index as overdueIndex } from '@/routes/overdue';
import { index as sessionsIndex, show as sessionShow } from '@/routes/sessions';
import {
    create as createStudent,
    edit as editStudent,
    index as studentsIndex,
} from '@/routes/students';
import type { DaySession, FrequentAbsentee, SessionStatus } from '@/types';

const props = defineProps<{
    canSeeMoney: boolean;
    collected: number | null;
    overdue: { total: number; count: number } | null;
    studentsCount: number;
    sessions: DaySession[];
    absentees: FrequentAbsentee[];
    absenteeRule: { days: number; min: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الرئيسية', href: dashboard() }],
    },
});

const today = new Intl.DateTimeFormat('ar-EG-u-nu-latn', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'Africa/Cairo',
}).format(new Date());

const monthName = new Intl.DateTimeFormat('ar-EG-u-nu-latn', {
    month: 'long',
    year: 'numeric',
    timeZone: 'Africa/Cairo',
}).format(new Date());

const waitingCount = computed(
    () =>
        props.sessions.filter((session) => session.status === 'scheduled')
            .length,
);

const summary = computed(() => {
    if (props.sessions.length === 0) {
        return 'مفيش حصص النهارده';
    }

    return waitingCount.value === 0
        ? 'حصص النهارده كلها خلصت'
        : `فاضل ${waitingCount.value} من ${props.sessions.length} حصص النهارده`;
});

const statusVariants: Record<
    SessionStatus,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    scheduled: 'secondary',
    held: 'default',
    cancelled: 'destructive',
    moved: 'outline',
};
</script>

<template>
    <Head title="الرئيسية" />

    <div class="flex flex-col gap-6 p-4 lg:p-6">
        <NotebookPage class="notebook-spiral" data-test="dashboard-header">
            <p class="notebook-row">
                <span class="text-sm text-muted-foreground">التاريخ</span>
                <span class="font-script text-xl sm:text-2xl">{{ today }}</span>
            </p>
            <h2 class="notebook-row">
                <span class="text-sm font-normal text-muted-foreground"
                    >الموضوع</span
                >
                <span class="font-script text-2xl text-primary sm:text-3xl">{{
                    summary
                }}</span>
            </h2>
            <div class="flex flex-wrap gap-2 py-1">
                <Button as-child>
                    <Link :href="sessionsIndex()"
                        ><CalendarCheck />تسجيل الحضور</Link
                    >
                </Button>
                <Button as-child variant="secondary">
                    <Link :href="chargesIndex()"><Wallet />تسجيل دفعة</Link>
                </Button>
                <Button as-child variant="outline">
                    <Link :href="createStudent()"><UserPlus />طالب جديد</Link>
                </Button>
            </div>
        </NotebookPage>

        <div
            class="grid grid-cols-2 gap-3 sm:gap-5"
            :class="{ 'xl:grid-cols-4': canSeeMoney }"
        >
            <NotebookCover
                v-if="canSeeMoney && collected !== null"
                color="green"
                label="المحصّل الشهر ده"
                :value="formatMoney(collected)"
                :hint="monthName"
                data-test="card-collected"
            />
            <NotebookCover
                v-if="canSeeMoney && overdue !== null"
                color="red"
                label="المتأخرات"
                :value="formatMoney(overdue.total)"
                :hint="
                    overdue.count === 0
                        ? 'مفيش متأخرات'
                        : `${overdue.count} مستحقات`
                "
                :href="overdueIndex()"
                data-test="card-overdue"
            />
            <NotebookCover
                color="blue"
                label="الطلاب النشطين"
                :value="studentsCount"
                :href="studentsIndex()"
                data-test="card-students"
            />
            <NotebookCover
                color="yellow"
                label="حصص النهارده"
                :value="sessions.length"
                :href="sessionsIndex()"
                data-test="card-sessions"
            />
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
            <NotebookPage title="حصص النهارده">
                <p
                    v-if="sessions.length === 0"
                    class="notebook-row text-muted-foreground"
                    data-test="no-sessions"
                >
                    مفيش حصص النهارده.
                </p>
                <ul v-else data-test="today-sessions">
                    <li v-for="session in sessions" :key="session.id">
                        <Link
                            :href="sessionShow({ classSession: session.id })"
                            class="notebook-row notebook-row-link"
                        >
                            <span class="notebook-margin-note">{{
                                session.start_time
                            }}</span>
                            <span
                                class="min-w-0 flex-1 truncate font-medium"
                                :class="{
                                    'line-through opacity-60':
                                        session.status === 'cancelled',
                                }"
                                >{{ session.group_name }}</span
                            >
                            <Badge :variant="statusVariants[session.status]">{{
                                session.status_label
                            }}</Badge>
                        </Link>
                    </li>
                </ul>
            </NotebookPage>

            <section class="sticky-note">
                <h3 class="font-script text-2xl">طلاب بيغيبوا كتير</h3>
                <p class="text-sm">
                    غابوا {{ absenteeRule.min }} مرات أو أكتر في آخر
                    {{ absenteeRule.days }} يوم
                </p>
                <p
                    v-if="absentees.length === 0"
                    class="pt-3"
                    data-test="no-absentees"
                >
                    مفيش طلاب غيابهم متكرر.
                </p>
                <ul v-else class="pt-2" data-test="absentees">
                    <li v-for="student in absentees" :key="student.id">
                        <Link
                            :href="editStudent({ student: student.id })"
                            class="flex min-h-12 items-center justify-between gap-3 underline-offset-4 hover:underline"
                        >
                            <span class="min-w-0 truncate font-medium">{{
                                student.name
                            }}</span>
                            <span
                                class="red-pen"
                                :aria-label="`${student.absences} غياب`"
                                >{{ student.absences }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
