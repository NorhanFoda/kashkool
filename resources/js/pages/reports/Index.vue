<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { index as messagesIndex } from '@/routes/messages';
import { index } from '@/routes/reports';
import { store as prepareAll } from '@/routes/reports/messages';
import { store as prepareOne } from '@/routes/reports/students/messages';
import type { GroupOption, Paginated, StudentReport } from '@/types';

const props = defineProps<{
    students: Paginated<StudentReport>;
    groups: GroupOption[];
    filters: { month: string; group_id: number | null };
    monthLabel: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'التقارير الشهرية', href: index() }],
    },
});

const inputClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30 sm:w-56';

const month = ref(props.filters.month);
const busy = ref(false);

function query() {
    return {
        month: props.filters.month,
        group_id: props.filters.group_id ?? undefined,
    };
}

function go(change: { month?: string; group_id?: number | null }): void {
    const groupId =
        change.group_id === undefined
            ? props.filters.group_id
            : change.group_id;

    router.get(
        index({
            query: {
                month: change.month ?? props.filters.month,
                group_id: groupId ?? undefined,
            },
        }),
    );
}

function changeMonth(): void {
    if (month.value !== '' && month.value !== props.filters.month) {
        go({ month: month.value });
    }
}

function changeGroup(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    go({ group_id: value === '' ? null : Number(value) });
}

const post = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
};

function prepareStudent(student: StudentReport): void {
    router.post(
        prepareOne.url({ student: student.id }),
        { month: props.filters.month },
        post,
    );
}

function prepareEveryone(): void {
    router.post(prepareAll.url(), query(), post);
}

function pageUrl(url: string | null): string {
    return url ?? '#';
}
</script>

<template>
    <Head title="التقارير الشهرية" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="التقارير الشهرية"
            description="تقرير لكل طالب عن الشهر: الحضور والمدفوعات والدرجات، وتجهيز رسالة لولي الأمر تقدري تعدّليها وتضيفي ملاحظتك."
        />

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <input
                v-model="month"
                type="month"
                :class="inputClass"
                data-test="filter-month"
                @change="changeMonth"
            />
            <select
                :value="filters.group_id ?? ''"
                :class="inputClass"
                data-test="filter-group"
                @change="changeGroup"
            >
                <option value="">كل المجموعات</option>
                <option
                    v-for="group in groups"
                    :key="group.value"
                    :value="group.value"
                >
                    {{ group.label }}
                </option>
            </select>
        </div>

        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4"
        >
            <p class="font-medium" data-test="report-month">
                تقرير شهر {{ monthLabel }}
            </p>
            <div class="flex flex-wrap gap-2">
                <Button
                    :disabled="busy || students.data.length === 0"
                    data-test="prepare-all"
                    @click="prepareEveryone"
                >
                    تجهيز رسائل كل الطلاب
                </Button>
                <Button as-child variant="outline">
                    <Link
                        :href="
                            messagesIndex({ query: { type: 'monthly_report' } })
                        "
                        data-test="open-report-messages"
                    >
                        رسائل التقارير
                    </Link>
                </Button>
            </div>
        </div>

        <p
            v-if="students.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="report-empty"
        >
            مفيش طلاب في التقرير ده.
        </p>

        <div v-else class="flex flex-col gap-3" data-test="report-list">
            <article
                v-for="student in students.data"
                :key="student.id"
                class="flex flex-col gap-3 rounded-md border p-4"
                data-test="report-row"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <p class="font-medium">{{ student.name }}</p>
                    <Badge v-if="student.messages > 0" variant="secondary">
                        رسالة جاهزة
                    </Badge>
                </div>

                <dl class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-5">
                    <div>
                        <dt class="text-muted-foreground">حضر</dt>
                        <dd data-test="figure-present">
                            {{ student.present }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">اتأخر</dt>
                        <dd data-test="figure-late">{{ student.late }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">غاب</dt>
                        <dd data-test="figure-absent">{{ student.absent }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">اتدفع في الشهر</dt>
                        <dd data-test="figure-paid">
                            {{ formatMoney(student.paid) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">المتبقي</dt>
                        <dd class="font-medium" data-test="figure-balance">
                            {{ formatMoney(student.balance) }}
                        </dd>
                    </div>
                </dl>

                <ul
                    v-if="student.grades.length > 0"
                    class="flex flex-col gap-1 text-sm"
                    data-test="figure-grades"
                >
                    <li
                        v-for="grade in student.grades"
                        :key="grade.title + grade.date"
                    >
                        {{ grade.title }}:
                        <span dir="ltr"
                            >{{ grade.score }} / {{ grade.max }}</span
                        >
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    مفيش امتحانات الشهر ده.
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        size="sm"
                        :disabled="busy || student.guardians_count === 0"
                        data-test="prepare-one"
                        @click="prepareStudent(student)"
                    >
                        {{
                            student.messages > 0
                                ? 'تحديث الرسالة'
                                : 'تجهيز رسالة'
                        }}
                    </Button>
                    <span
                        v-if="student.guardians_count === 0"
                        class="text-xs text-muted-foreground"
                    >
                        مفيش ولي أمر متسجل للطالب ده
                    </span>
                </div>
            </article>
        </div>

        <div
            v-if="students.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!students.links.prev"
            >
                <Link
                    v-if="students.links.prev"
                    :href="pageUrl(students.links.prev)"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ students.meta.current_page }} /
                {{ students.meta.last_page }} · {{ students.meta.total }} طالب
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!students.links.next"
            >
                <Link
                    v-if="students.links.next"
                    :href="pageUrl(students.links.next)"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>
</template>
