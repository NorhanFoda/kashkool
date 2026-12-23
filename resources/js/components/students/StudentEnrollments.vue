<script setup lang="ts">
import { Form, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import StudentEnrollmentController from '@/actions/App/Http/Controllers/StudentEnrollmentController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { GroupOption, Student, StudentEnrollment } from '@/types';

const props = defineProps<{
    student: Student;
    groups: GroupOption[];
}>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const enrollments = computed(() => props.student.enrollments ?? []);

const availableGroups = computed(() =>
    props.groups.filter(
        (group) =>
            !enrollments.value.some(
                (enrollment) => enrollment.group_id === group.value,
            ),
    ),
);

const groupId = ref<number | ''>('');

const selectedGroup = computed(() =>
    availableGroups.value.find((group) => group.value === groupId.value),
);

function feeLabel(enrollment: StudentEnrollment): string {
    if (enrollment.custom_fee === null) {
        return `سعر المجموعة (${enrollment.group_fee} جنيه · ${enrollment.fee_type_label})`;
    }

    return enrollment.custom_fee === 0
        ? 'معفي'
        : `${enrollment.custom_fee} جنيه`;
}

function leave(enrollment: StudentEnrollment): void {
    if (
        confirm(
            `هتنهي اشتراك "${props.student.name}" في "${enrollment.group_name}"؟ السجل القديم هيفضل محفوظ.`,
        )
    ) {
        router.delete(
            StudentEnrollmentController.destroy.url({
                student: props.student.id,
                enrollment: enrollment.id,
            }),
            { preserveScroll: true },
        );
    }
}
</script>

<template>
    <section class="flex flex-col gap-4" data-test="student-enrollments">
        <div>
            <h2 class="text-lg font-semibold">المجموعات</h2>
            <p class="text-sm text-muted-foreground">
                المجموعات اللي الطالب مشترك فيها دلوقتي، وتقدر تضيفه لمجموعة
                جديدة.
            </p>
        </div>

        <p
            v-if="enrollments.length === 0"
            class="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground"
        >
            الطالب مش مشترك في أي مجموعة.
        </p>

        <ul v-else class="grid gap-3">
            <li
                v-for="enrollment in enrollments"
                :key="enrollment.id"
                class="grid gap-3 rounded-md border p-3"
                data-test="enrollment-row"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-medium">{{ enrollment.group_name }}</p>
                        <p class="text-sm text-muted-foreground">
                            من {{ enrollment.started_at }} ·
                            {{ feeLabel(enrollment) }}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        data-test="leave-group"
                        @click="leave(enrollment)"
                    >
                        إنهاء الاشتراك
                    </Button>
                </div>

                <Form
                    v-bind="
                        StudentEnrollmentController.update.form({
                            student: student.id,
                            enrollment: enrollment.id,
                        })
                    "
                    v-slot="{ errors, processing }"
                    class="flex flex-wrap items-end gap-2"
                >
                    <div class="grid gap-1.5">
                        <Label :for="`fee-${enrollment.id}`"
                            >السعر الخاص (جنيه)</Label
                        >
                        <Input
                            :id="`fee-${enrollment.id}`"
                            name="custom_fee"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            step="0.01"
                            dir="ltr"
                            class="w-36 text-start"
                            :default-value="enrollment.custom_fee ?? ''"
                            placeholder="سعر المجموعة"
                        />
                        <InputError :message="errors.custom_fee" />
                    </div>
                    <Button
                        type="submit"
                        variant="secondary"
                        size="sm"
                        :disabled="processing"
                    >
                        <Spinner v-if="processing" />
                        حفظ السعر
                    </Button>
                    <p class="basis-full text-xs text-muted-foreground">
                        سيبه فاضي لسعر المجموعة، واكتب 0 لو الطالب معفي.
                    </p>
                </Form>
            </li>
        </ul>

        <Form
            v-if="availableGroups.length"
            v-bind="StudentEnrollmentController.store.form(student.id)"
            v-slot="{ errors, processing }"
            class="grid gap-4 rounded-md border p-3"
            @success="groupId = ''"
        >
            <p class="text-sm font-medium">إضافة لمجموعة</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="enroll-group" required>المجموعة</Label>
                    <select
                        id="enroll-group"
                        v-model="groupId"
                        name="group_id"
                        required
                        :class="selectClass"
                        data-test="enroll-group"
                    >
                        <option value="" disabled>اختار مجموعة</option>
                        <option
                            v-for="group in availableGroups"
                            :key="group.value"
                            :value="group.value"
                        >
                            {{ group.label }}
                        </option>
                    </select>
                    <InputError :message="errors.group_id" />
                </div>

                <div v-if="selectedGroup" class="grid gap-1.5">
                    <Label for="enroll-fee">السعر الخاص (جنيه) - اختياري</Label>
                    <Input
                        id="enroll-fee"
                        name="custom_fee"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="0.01"
                        dir="ltr"
                        class="text-start"
                    />
                    <InputError :message="errors.custom_fee" />
                    <p class="text-xs text-muted-foreground">
                        سيبه فاضي لسعر المجموعة ({{
                            selectedGroup.fee_amount
                        }}
                        جنيه · {{ selectedGroup.fee_type_label }}). اكتب 0 لو
                        معفي.
                    </p>
                </div>
            </div>

            <Button
                type="submit"
                class="w-fit"
                :disabled="processing || groupId === ''"
                data-test="enroll-button"
            >
                <Spinner v-if="processing" />
                إضافة للمجموعة
            </Button>
        </Form>

        <p
            v-else-if="groups.length === 0"
            class="text-sm text-muted-foreground"
        >
            مفيش مجموعات لسه. أضف مجموعة الأول.
        </p>
    </section>
</template>
