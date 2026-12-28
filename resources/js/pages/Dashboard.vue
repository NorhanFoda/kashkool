<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import Heading from '@/components/Heading.vue';
import { formatMoney } from '@/lib/money';
import { dashboard } from '@/routes';
import { index as overdueIndex } from '@/routes/overdue';
import { index as sessionsIndex, show as sessionShow } from '@/routes/sessions';
import { edit as editStudent, index as studentsIndex } from '@/routes/students';
import type { DaySession, FrequentAbsentee } from '@/types';

defineProps<{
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

const cardClass = 'transition-colors hover:bg-muted/40';
</script>

<template>
    <Head title="الرئيسية" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="الرئيسية"
            description="نظرة سريعة على المركز النهاردة"
        />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card
                v-if="canSeeMoney && collected !== null"
                data-test="card-collected"
            >
                <CardHeader>
                    <CardDescription>المحصّل الشهر ده</CardDescription>
                    <CardTitle class="text-2xl">
                        {{ formatMoney(collected) }}
                    </CardTitle>
                </CardHeader>
            </Card>

            <Link
                v-if="canSeeMoney && overdue !== null"
                :href="overdueIndex()"
                data-test="card-overdue"
            >
                <Card :class="cardClass">
                    <CardHeader>
                        <CardDescription>المتأخرات</CardDescription>
                        <CardTitle
                            class="text-2xl"
                            :class="overdue.total > 0 ? 'text-destructive' : ''"
                        >
                            {{ formatMoney(overdue.total) }}
                        </CardTitle>
                        <CardDescription>
                            {{ overdue.count }} مستحقات متأخرة
                        </CardDescription>
                    </CardHeader>
                </Card>
            </Link>

            <Link :href="studentsIndex()" data-test="card-students">
                <Card :class="cardClass">
                    <CardHeader>
                        <CardDescription>الطلاب النشطين</CardDescription>
                        <CardTitle class="text-2xl">
                            {{ studentsCount }}
                        </CardTitle>
                    </CardHeader>
                </Card>
            </Link>

            <Link :href="sessionsIndex()" data-test="card-sessions">
                <Card :class="cardClass">
                    <CardHeader>
                        <CardDescription>حصص النهارده</CardDescription>
                        <CardTitle class="text-2xl">
                            {{ sessions.length }}
                        </CardTitle>
                    </CardHeader>
                </Card>
            </Link>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>حصص النهارده</CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        v-if="sessions.length === 0"
                        class="text-sm text-muted-foreground"
                        data-test="no-sessions"
                    >
                        مفيش حصص النهارده.
                    </p>
                    <ul v-else class="divide-y" data-test="today-sessions">
                        <li v-for="session in sessions" :key="session.id">
                            <Link
                                :href="
                                    sessionShow({ classSession: session.id })
                                "
                                class="flex items-center justify-between gap-3 py-3"
                            >
                                <span class="flex flex-col">
                                    <span class="font-medium">
                                        {{ session.group_name }}
                                    </span>
                                    <span
                                        class="text-sm text-muted-foreground"
                                        dir="ltr"
                                    >
                                        {{ session.start_time }} -
                                        {{ session.end_time }}
                                    </span>
                                </span>
                                <Badge variant="outline">
                                    {{ session.status_label }}
                                </Badge>
                            </Link>
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>طلاب بيغيبوا كتير</CardTitle>
                    <CardDescription>
                        غابوا {{ absenteeRule.min }} مرات أو أكتر في آخر
                        {{ absenteeRule.days }} يوم
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <p
                        v-if="absentees.length === 0"
                        class="text-sm text-muted-foreground"
                        data-test="no-absentees"
                    >
                        مفيش طلاب غيابهم متكرر.
                    </p>
                    <ul v-else class="divide-y" data-test="absentees">
                        <li v-for="student in absentees" :key="student.id">
                            <Link
                                :href="editStudent({ student: student.id })"
                                class="flex items-center justify-between gap-3 py-3"
                            >
                                <span class="font-medium">
                                    {{ student.name }}
                                </span>
                                <Badge variant="destructive">
                                    {{ student.absences }} غياب
                                </Badge>
                            </Link>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
