<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, edit, index } from '@/routes/exams';
import { update } from '@/routes/exams/grades';
import { index as questionsIndex } from '@/routes/exams/questions';
import type { Exam, ExamStudent } from '@/types';

const props = defineProps<{
    exam: Exam;
    students: ExamStudent[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الامتحانات', href: index() }],
    },
});

const form = useForm<{
    notify: boolean;
    grades: Record<number, string>;
}>({
    notify: true,
    grades: Object.fromEntries(
        props.students.map((student) => [
            student.id,
            student.score === null ? '' : String(student.score),
        ]),
    ),
});

const graded = computed(
    () =>
        Object.values(form.grades).filter(
            (score) => score !== '' && !Number.isNaN(Number(score)),
        ).length,
);

const average = computed(() => {
    const scores = Object.values(form.grades)
        .filter((score) => score !== '' && !Number.isNaN(Number(score)))
        .map(Number);

    return scores.length === 0
        ? null
        : Math.round(
              (scores.reduce((sum, score) => sum + score, 0) / scores.length) *
                  100,
          ) / 100;
});

function save(): void {
    form.put(update.url({ exam: props.exam.id }), { preserveScroll: true });
}

function remove(): void {
    if (confirm(`هتحذف امتحان "${props.exam.title}" وكل درجاته. متأكد؟`)) {
        router.delete(destroy.url({ exam: props.exam.id }));
    }
}

function gradeError(studentId: number): string | undefined {
    const errors: Record<string, string | undefined> = form.errors;

    return errors[`grades.${studentId}`];
}
</script>

<template>
    <Head :title="exam.title" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <Heading
                class="mb-0"
                :title="exam.title"
                :description="`${exam.group_name} · ${exam.date} · الدرجة النهائية ${exam.max_score}`"
            />
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <Link
                        :href="questionsIndex.url({ exam: exam.id })"
                        data-test="exam-paper-link"
                    >
                        ورقة الامتحان
                    </Link>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <Link :href="edit(exam.id)" data-test="edit-exam">
                        تعديل
                    </Link>
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    data-test="delete-exam"
                    @click="remove"
                >
                    حذف
                </Button>
            </div>
        </div>

        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 text-sm"
            data-test="exam-summary"
        >
            <span data-test="graded-count">
                {{ graded }} من {{ students.length }} طالب اتسجلت درجتهم
            </span>
            <span v-if="average !== null" data-test="exam-average">
                المتوسط {{ average }} من {{ exam.max_score }}
            </span>
        </div>

        <p
            v-if="students.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="exam-no-students"
        >
            مفيش طلاب مسجلين في المجموعة دي في تاريخ الامتحان.
        </p>

        <form v-else class="flex flex-col gap-4" @submit.prevent="save">
            <p class="text-sm text-muted-foreground">
                سيب الدرجة فاضية للطالب اللي ما امتحنش، ومش هيتبعت له رسالة.
            </p>

            <div class="flex flex-col gap-2" data-test="grades-list">
                <div
                    v-for="student in students"
                    :key="student.id"
                    class="flex items-center justify-between gap-3 rounded-md border p-3"
                    data-test="grade-row"
                >
                    <div class="flex flex-col gap-1">
                        <span class="font-medium">{{ student.name }}</span>
                        <Badge
                            v-if="student.was_absent"
                            variant="outline"
                            class="w-fit"
                        >
                            كان غايب يوم الامتحان
                        </Badge>
                        <InputError :message="gradeError(student.id)" />
                    </div>
                    <div class="flex items-center gap-2">
                        <Input
                            v-model="form.grades[student.id]"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            :max="exam.max_score"
                            step="0.25"
                            class="w-24 text-center"
                            :aria-label="`درجة ${student.name}`"
                            data-test="grade-input"
                        />
                        <span class="text-sm text-muted-foreground">
                            / {{ exam.max_score }}
                        </span>
                    </div>
                </div>
            </div>

            <InputError :message="form.errors.grades" />

            <div class="flex items-center gap-2">
                <Checkbox id="notify" v-model="form.notify" />
                <Label for="notify"> جهّز رسالة بالدرجة لولي أمر كل طالب </Label>
            </div>

            <Button
                type="submit"
                :disabled="form.processing"
                data-test="save-grades"
            >
                <Spinner v-if="form.processing" />
                حفظ الدرجات
            </Button>
        </form>
    </div>
</template>
