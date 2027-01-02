<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { Exam, GroupOption } from '@/types';

defineProps<{
    formProps: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    submitLabel: string;
    exam?: Exam;
    // Only when the exam is new: the group of an existing exam never changes.
    groups?: GroupOption[];
    groupId?: number | null;
}>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const today = new Date().toLocaleDateString('en-CA', {
    timeZone: 'Africa/Cairo',
});
</script>

<template>
    <Form
        v-bind="formProps"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6 border border-t-4 border-t-primary bg-card p-4 shadow-sm sm:p-6 lg:p-8"
    >
        <div v-if="groups" class="grid gap-2 lg:w-1/2">
            <Label for="group_id" required>المجموعة</Label>
            <select
                id="group_id"
                name="group_id"
                required
                :class="selectClass"
                :value="groupId ?? ''"
                data-test="exam-group"
            >
                <option value="" disabled>اختار المجموعة</option>
                <option
                    v-for="group in groups"
                    :key="group.value"
                    :value="group.value"
                >
                    {{ group.label }}
                </option>
            </select>
            <InputError :message="errors.group_id" />
        </div>
        <p v-else class="text-sm text-muted-foreground">
            المجموعة: {{ exam?.group_name }}
        </p>

        <div class="grid items-start gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <div class="grid gap-2 sm:col-span-2">
                <Label for="title" required>اسم الامتحان</Label>
                <Input
                    id="title"
                    name="title"
                    type="text"
                    required
                    maxlength="120"
                    :default-value="exam?.title"
                    placeholder="مثال: امتحان الشهر الأول"
                    data-test="exam-title"
                />
                <InputError :message="errors.title" />
            </div>
            <div class="grid gap-2">
                <Label for="date" required>تاريخ الامتحان</Label>
                <Input
                    id="date"
                    name="date"
                    type="date"
                    required
                    :default-value="exam?.date ?? today"
                    data-test="exam-date"
                />
                <InputError :message="errors.date" />
            </div>
            <div class="grid gap-2">
                <Label for="max_score" required>الدرجة النهائية</Label>
                <Input
                    id="max_score"
                    name="max_score"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="1000"
                    required
                    :default-value="exam?.max_score ?? 20"
                    data-test="exam-max-score"
                />
                <InputError :message="errors.max_score" />
            </div>
        </div>

        <Button
            type="submit"
            class="w-full sm:w-fit"
            :disabled="processing"
            data-test="save-exam"
        >
            <Spinner v-if="processing" />
            {{ submitLabel }}
        </Button>
    </Form>
</template>
