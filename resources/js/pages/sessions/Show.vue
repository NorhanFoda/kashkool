<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Lock, LockOpen } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { show as showGroup } from '@/routes/groups';
import { index } from '@/routes/sessions';
import { prepare } from '@/routes/sessions/messages';
import { present, update } from '@/routes/sessions/attendance';
import type { AttendanceStatus, RosterStudent, SessionDetails } from '@/types';

const props = defineProps<{
    session: SessionDetails;
    students: RosterStudent[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الحصص', href: index() }],
    },
});

const next: Record<AttendanceStatus, AttendanceStatus> = {
    present: 'absent',
    absent: 'late',
    late: 'present',
};

const labels: Record<AttendanceStatus, string> = {
    present: 'حاضر',
    absent: 'غايب',
    late: 'متأخر',
};

const styles: Record<AttendanceStatus, string> = {
    present:
        'border-green-600 bg-green-100 text-green-900 dark:bg-green-950 dark:text-green-100',
    absent: 'border-red-600 bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-100',
    late: 'border-amber-600 bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-100',
};

// A guard against accidental taps: while editing is locked no row can be changed. It resets on reload.
const editingLocked = ref(false);

function toggleLock(): void {
    editingLocked.value = !editingLocked.value;

    if (editingLocked.value) {
        toast.info(
            'التعديل مقفول. مفيش حاجة هتتغير في الحضور لحد ما تفتحه تاني.',
        );
    } else {
        toast.success('التعديل مفتوح. تقدر تغيّر الحضور دلوقتي.');
    }
}

// The screen changes at once and the server catches up; the props replace this after every response.
const statuses = ref<Record<number, AttendanceStatus | null>>({});

watch(
    () => props.students,
    (students) => {
        statuses.value = Object.fromEntries(
            students.map((student) => [student.id, student.status]),
        );
    },
    { immediate: true, deep: true },
);

const counts = computed(() => {
    const result = { present: 0, absent: 0, late: 0, unmarked: 0 };

    for (const student of props.students) {
        const status = statuses.value[student.id] ?? null;

        if (status === null) {
            result.unmarked += 1;
        } else {
            result[status] += 1;
        }
    }

    return result;
});

function tap(student: RosterStudent): void {
    if (!props.session.can_mark || editingLocked.value) {
        return;
    }

    const current = statuses.value[student.id] ?? null;
    const target: AttendanceStatus =
        current === null ? 'present' : next[current];

    statuses.value[student.id] = target;

    router.put(
        update.url({ classSession: props.session.id, student: student.id }),
        { status: target },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['session', 'students'],
        },
    );
}

function markAllPresent(): void {
    router.post(
        present.url({ classSession: props.session.id }),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            only: ['session', 'students'],
        },
    );
}

function prepareMessages(): void {
    router.post(prepare.url({ classSession: props.session.id }));
}
</script>

<template>
    <Head :title="`حضور ${session.group_name}`" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                class="mb-0"
                :title="session.group_name"
                :description="`${session.weekday_label} ${session.date} · ${session.start_time} - ${session.end_time}`"
            />

            <Button
                v-if="session.can_mark"
                type="button"
                :variant="editingLocked ? 'default' : 'outline'"
                data-test="toggle-editing"
                :data-locked="editingLocked"
                @click="toggleLock"
            >
                <component :is="editingLocked ? Lock : LockOpen" />
                {{ editingLocked ? 'فتح التعديل' : 'قفل التعديل' }}
            </Button>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-sm">
            <Badge variant="secondary">{{ session.status_label }}</Badge>
            <span class="text-muted-foreground">
                حاضر {{ counts.present }} · غايب {{ counts.absent }} · متأخر
                {{ counts.late }} · لم يسجل {{ counts.unmarked }}
            </span>
        </div>

        <p
            v-if="!session.can_mark"
            class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            data-test="attendance-locked"
        >
            الحضور مقفول للحصة دي: يا إما لسه ما بدأتش، يا إما اتلغت أو اتأجلت.
        </p>

        <div v-if="session.can_mark" class="flex flex-wrap gap-2">
            <Button
                variant="outline"
                :disabled="counts.unmarked === 0 || editingLocked"
                data-test="mark-all-present"
                @click="markAllPresent"
            >
                الكل حاضر
            </Button>

            <Button
                variant="outline"
                :disabled="counts.absent + counts.late === 0"
                data-test="prepare-messages"
                @click="prepareMessages"
            >
                رسائل الغياب والتأخير
            </Button>
        </div>

        <div
            v-if="students.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش طلاب مشتركين في المجموعة دي في اليوم ده.
        </div>

        <ul v-else class="grid gap-2" data-test="roster">
            <li v-for="student in students" :key="student.id">
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-3 rounded-md border px-4 py-3 text-start transition-colors disabled:opacity-60"
                    :class="
                        statuses[student.id]
                            ? styles[statuses[student.id] as AttendanceStatus]
                            : 'hover:bg-accent'
                    "
                    :disabled="!session.can_mark || editingLocked"
                    :data-status="statuses[student.id] ?? 'none'"
                    data-test="attendance-row"
                    @click="tap(student)"
                >
                    <span class="font-medium">{{ student.name }}</span>
                    <span class="text-sm">
                        {{
                            statuses[student.id]
                                ? labels[
                                      statuses[student.id] as AttendanceStatus
                                  ]
                                : 'اضغط للتسجيل'
                        }}
                    </span>
                </button>
            </li>
        </ul>

        <div class="flex flex-wrap gap-2">
            <Button as-child variant="ghost" class="w-fit">
                <Link :href="index({ query: { date: session.date } })">
                    رجوع للحصص
                </Link>
            </Button>
            <Button as-child variant="ghost" class="w-fit">
                <Link :href="showGroup(session.group_id)"> صفحة المجموعة </Link>
            </Button>
        </div>
    </div>
</template>
