<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import GroupSessionController from '@/actions/App/Http/Controllers/GroupSessionController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

/** The new date and time of a postponed or cancelled session. */
defineProps<{
    groupId: number;
    sessionId: number;
    submitLabel: string;
}>();

const emit = defineEmits<{ success: [] }>();
</script>

<template>
    <Form
        v-bind="
            GroupSessionController.postpone.form({
                group: groupId,
                classSession: sessionId,
            })
        "
        :options="{ preserveScroll: true }"
        v-slot="{ errors, processing }"
        class="mt-3 grid gap-4 sm:grid-cols-3"
        @success="emit('success')"
    >
        <div class="grid gap-2">
            <Label :for="`postpone-date-${sessionId}`" required>
                تاريخ الحصة التعويضية
            </Label>
            <Input
                :id="`postpone-date-${sessionId}`"
                name="date"
                type="date"
                required
                dir="ltr"
                class="text-start"
            />
            <InputError :message="errors.date" />
        </div>

        <div class="grid gap-2">
            <Label :for="`postpone-start-${sessionId}`" required> من </Label>
            <Input
                :id="`postpone-start-${sessionId}`"
                name="start_time"
                type="time"
                required
                dir="ltr"
                class="text-start"
            />
            <InputError :message="errors.start_time" />
        </div>

        <div class="grid gap-2">
            <Label :for="`postpone-end-${sessionId}`" required> إلى </Label>
            <Input
                :id="`postpone-end-${sessionId}`"
                name="end_time"
                type="time"
                required
                dir="ltr"
                class="text-start"
            />
            <InputError :message="errors.end_time" />
        </div>

        <p class="text-muted-foreground sm:col-span-3">
            بعد الحفظ هتتجهز رسالة بالميعاد الجديد لكل ولي أمر في المجموعة.
        </p>

        <Button
            type="submit"
            variant="outline"
            class="w-full sm:col-span-3 sm:w-fit"
            :disabled="processing"
            data-test="postpone-session-button"
        >
            <Spinner v-if="processing" />
            {{ submitLabel }}
        </Button>
    </Form>
</template>
