<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/groups';
import type { FeeType, Group, GroupSlot, Option } from '@/types';

const props = defineProps<{
    formProps: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    weekdays: Option<number>[];
    feeTypes: Option<string>[];
    submitLabel: string;
    group?: Group;
}>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const feeType = ref<FeeType>(props.group?.fee_type ?? 'monthly');

// en-CA formats the local date as YYYY-MM-DD, which is what a date input expects.
const today = new Date().toLocaleDateString('en-CA');

const slots = ref<GroupSlot[]>(
    props.group?.schedules.length
        ? props.group.schedules.map((slot) => ({ ...slot }))
        : [
              {
                  weekday: props.weekdays[0].value,
                  start_time: '16:00',
                  end_time: '17:30',
              },
          ],
);

function addSlot(): void {
    const last = slots.value[slots.value.length - 1];

    slots.value.push({
        weekday: last?.weekday ?? props.weekdays[0].value,
        start_time: last?.start_time ?? '16:00',
        end_time: last?.end_time ?? '17:30',
    });
}

function removeSlot(position: number): void {
    slots.value.splice(position, 1);
}
</script>

<template>
    <Form
        v-bind="formProps"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6 border border-t-4 border-t-primary bg-card p-4 shadow-sm sm:p-6 lg:p-8"
    >
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="grid gap-2 sm:col-span-2 lg:col-span-1">
                <Label for="name" required>اسم المجموعة</Label>
                <Input
                    id="name"
                    name="name"
                    type="text"
                    required
                    v-focus
                    :default-value="group?.name"
                    placeholder="مثال: رياضيات - الصف الخامس"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="subject" required>المادة</Label>
                <Input
                    id="subject"
                    name="subject"
                    type="text"
                    required
                    :default-value="group?.subject"
                    placeholder="مثال: رياضيات"
                />
                <InputError :message="errors.subject" />
            </div>

            <div class="grid gap-2">
                <Label for="level" required>المرحلة</Label>
                <Input
                    id="level"
                    name="level"
                    type="text"
                    required
                    :default-value="group?.level ?? ''"
                    placeholder="مثال: الصف الخامس"
                />
                <InputError :message="errors.level" />
            </div>
        </div>

        <div class="grid items-start gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="grid gap-2">
                <Label for="fee_type" required>نوع الرسوم</Label>
                <select
                    id="fee_type"
                    v-model="feeType"
                    name="fee_type"
                    :class="selectClass"
                >
                    <option
                        v-for="type in feeTypes"
                        :key="type.value"
                        :value="type.value"
                    >
                        {{ type.label }}
                    </option>
                </select>
                <InputError :message="errors.fee_type" />
            </div>

            <div class="grid gap-2">
                <Label for="fee_amount" required>
                    {{
                        feeType === 'monthly'
                            ? 'الرسوم الشهرية (جنيه)'
                            : 'سعر الحصة (جنيه)'
                    }}
                </Label>
                <Input
                    id="fee_amount"
                    name="fee_amount"
                    type="number"
                    inputmode="decimal"
                    min="1"
                    required
                    dir="ltr"
                    class="text-start"
                    :default-value="group?.fee_amount"
                />
                <InputError :message="errors.fee_amount" />
            </div>

            <div v-if="feeType === 'monthly'" class="grid gap-2">
                <Label for="due_day" required
                    >آخر موعد للدفع (يوم 1 - 7 من الشهر اللي بعده)</Label
                >
                <Input
                    id="due_day"
                    name="due_day"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="7"
                    step="1"
                    required
                    dir="ltr"
                    class="text-start"
                    :default-value="group?.due_day ?? 1"
                />
                <InputError :message="errors.due_day" />
            </div>
        </div>

        <div class="grid gap-2">
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="starts_on" required>تبدأ الحصص من</Label>
                    <Input
                        id="starts_on"
                        name="starts_on"
                        type="date"
                        required
                        dir="ltr"
                        class="text-start"
                        :default-value="group?.starts_on ?? today"
                    />
                    <InputError :message="errors.starts_on" />
                </div>

                <div class="grid gap-2">
                    <Label for="term_months" required>عدد الشهور</Label>
                    <Input
                        id="term_months"
                        name="term_months"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        max="12"
                        step="1"
                        required
                        dir="ltr"
                        class="text-start"
                        :default-value="group?.term_months ?? 3"
                    />
                    <InputError :message="errors.term_months" />
                </div>
            </div>

            <p class="text-sm text-muted-foreground">
                الحصص بتتجهز من تاريخ البداية لحد آخر الفترة وبعدها بتقف. لما
                الفترة تخلص، عدّل التاريخ وعدد الشهور عشان تجدد.
            </p>
        </div>

        <fieldset class="grid gap-3">
            <legend class="mb-1 text-sm leading-none font-medium">
                المواعيد الأسبوعية <RequiredMark />
            </legend>

            <div class="grid gap-3 xl:grid-cols-2">
                <div
                    v-for="(slot, position) in slots"
                    :key="position"
                    class="grid grid-cols-2 items-end gap-2 rounded-md border p-3 sm:grid-cols-[1fr_8rem_8rem_auto]"
                >
                    <div class="grid gap-1.5">
                        <Label :for="`weekday-${position}`" required
                            >اليوم</Label
                        >
                        <select
                            :id="`weekday-${position}`"
                            v-model.number="slot.weekday"
                            :name="`schedules[${position}][weekday]`"
                            :class="selectClass"
                        >
                            <option
                                v-for="day in weekdays"
                                :key="day.value"
                                :value="day.value"
                            >
                                {{ day.label }}
                            </option>
                        </select>
                        <InputError
                            :message="errors[`schedules.${position}.weekday`]"
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label :for="`start-${position}`" required>من</Label>
                        <Input
                            :id="`start-${position}`"
                            v-model="slot.start_time"
                            :name="`schedules[${position}][start_time]`"
                            type="time"
                            required
                            dir="ltr"
                            class="text-start"
                        />
                        <InputError
                            :message="
                                errors[`schedules.${position}.start_time`]
                            "
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label :for="`end-${position}`" required>إلى</Label>
                        <Input
                            :id="`end-${position}`"
                            v-model="slot.end_time"
                            :name="`schedules[${position}][end_time]`"
                            type="time"
                            required
                            dir="ltr"
                            class="text-start"
                        />
                        <InputError
                            :message="errors[`schedules.${position}.end_time`]"
                        />
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="col-start-2 row-start-1 justify-self-end sm:col-start-auto sm:row-start-auto"
                        :disabled="slots.length === 1"
                        aria-label="حذف الموعد"
                        @click="removeSlot(position)"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </div>

            <InputError :message="errors.schedules" />

            <Button
                type="button"
                variant="outline"
                class="w-full sm:w-fit"
                @click="addSlot"
            >
                <Plus />
                إضافة موعد
            </Button>
        </fieldset>

        <InputError :message="errors.plan_limit" data-test="plan-limit-error" />

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-start">
            <Button as-child variant="ghost">
                <Link :href="index()">إلغاء</Link>
            </Button>
            <Button
                type="submit"
                :disabled="processing"
                data-test="save-group-button"
            >
                <Spinner v-if="processing" />
                {{ submitLabel }}
            </Button>
        </div>
    </Form>
</template>
