<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { nextTick } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index as messagesIndex } from '@/routes/messages';
import { edit, update } from '@/routes/notifications';
import { Input } from '@/components/ui/input';
import type {
    MessageTemplates,
    NotificationSettings,
    PaymentReminderSettings,
} from '@/types';

type TemplateField =
    | 'absence_template'
    | 'lateness_template'
    | 'payment_reminder_template';

const props = defineProps<{
    notifications: NotificationSettings;
    templates: MessageTemplates;
    reminders: PaymentReminderSettings;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الإشعارات', href: edit() }],
    },
});

const form = useForm({
    absence: props.notifications.absence,
    lateness: props.notifications.lateness,
    absence_template: props.templates.templates.absence,
    lateness_template: props.templates.templates.lateness,
    payment_reminder: props.reminders.enabled,
    reminder_before_days: props.reminders.before_days,
    reminder_after_days: props.reminders.after_days,
    payment_reminder_template: props.reminders.template,
});

const textareaClass =
    'min-h-32 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const sections = [
    {
        toggle: 'absence' as const,
        field: 'absence_template' as const,
        key: 'absence' as const,
        title: 'رسائل الغياب',
        hint: 'رسالة لولي الأمر لما الطالب يتسجل غايب.',
    },
    {
        toggle: 'lateness' as const,
        field: 'lateness_template' as const,
        key: 'lateness' as const,
        title: 'رسائل التأخير',
        hint: 'رسالة لولي الأمر لما الطالب يتسجل متأخر.',
    },
];

function preview(
    text: string,
    placeholders = props.templates.placeholders,
): string {
    return placeholders.reduce(
        (result, placeholder) =>
            result.replaceAll(placeholder.key, placeholder.sample),
        text,
    );
}

function insert(field: TemplateField, token: string): void {
    const element = document.getElementById(
        field,
    ) as HTMLTextAreaElement | null;
    const value = form[field];
    const start = element?.selectionStart ?? value.length;
    const end = element?.selectionEnd ?? start;

    form[field] = value.slice(0, start) + token + value.slice(end);

    nextTick(() => {
        element?.focus();
        element?.setSelectionRange(start + token.length, start + token.length);
    });
}

function submit(): void {
    form.patch(update.url(), {
        preserveScroll: true,
        onSuccess: () => {
            // An empty text goes back to the built-in one on the server.
            form.absence_template = props.templates.templates.absence;
            form.lateness_template = props.templates.templates.lateness;
            form.payment_reminder_template = props.reminders.template;
        },
    });
}
</script>

<template>
    <Head title="الإشعارات" />

    <h1 class="sr-only">الإشعارات</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="الإشعارات"
            description="تحكم في الرسائل اللي بتتجهز لأولياء الأمور وفي نصها. لو قفلت نوع، مش هيتجهز أي رسائل منه."
        />

        <p class="text-sm text-muted-foreground">
            الرسائل الجاهزة للإرسال لكل ولي أمر موجودة في
            <Link :href="messagesIndex()" class="underline">
                صفحة الرسائل الجاهزة
            </Link>
            .
        </p>

        <form class="space-y-10" @submit.prevent="submit">
            <section
                v-for="section in sections"
                :key="section.field"
                class="space-y-4"
            >
                <div class="flex items-start gap-3">
                    <Checkbox
                        :id="section.toggle"
                        v-model="form[section.toggle]"
                    />
                    <div class="grid gap-1">
                        <Label :for="section.toggle">{{ section.title }}</Label>
                        <p class="text-sm text-muted-foreground">
                            {{ section.hint }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label :for="section.field">نص الرسالة</Label>
                    <textarea
                        :id="section.field"
                        v-model="form[section.field]"
                        :class="textareaClass"
                        maxlength="1000"
                        :data-test="section.field"
                    />
                    <p
                        v-if="form.errors[section.field]"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors[section.field] }}
                    </p>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm text-muted-foreground">
                            أضف للنص:
                        </span>
                        <Button
                            v-for="placeholder in templates.placeholders"
                            :key="placeholder.key"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="insert(section.field, placeholder.key)"
                        >
                            {{ placeholder.label }}
                        </Button>
                    </div>

                    <div class="flex">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="
                                form[section.field] =
                                    templates.defaults[section.key]
                            "
                        >
                            الرجوع للنص الأصلي
                        </Button>
                    </div>

                    <div class="rounded-md border border-dashed p-3 text-sm">
                        <p class="mb-1 text-xs text-muted-foreground">
                            شكل الرسالة (بأمثلة):
                        </p>
                        <p class="whitespace-pre-line">
                            {{ preview(form[section.field]) }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="space-y-4" data-test="payment-reminders">
                <div class="flex items-start gap-3">
                    <Checkbox
                        id="payment_reminder"
                        v-model="form.payment_reminder"
                    />
                    <div class="grid gap-1">
                        <Label for="payment_reminder">تذكيرات الدفع</Label>
                        <p class="text-sm text-muted-foreground">
                            كل صباح بيتجهز تذكير لولي الأمر للرسوم اللي ميعادها
                            قرب أو عدّى. التذكير بيقف لما الرسم يتدفع كامل.
                        </p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="reminder_before_days">
                            قبل الميعاد بكام يوم
                        </Label>
                        <Input
                            id="reminder_before_days"
                            v-model="form.reminder_before_days"
                            type="number"
                            min="0"
                            max="14"
                            data-test="reminder-before-days"
                        />
                        <p
                            v-if="form.errors.reminder_before_days"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.reminder_before_days }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="reminder_after_days">
                            بعد الميعاد بكام يوم
                        </Label>
                        <Input
                            id="reminder_after_days"
                            v-model="form.reminder_after_days"
                            type="number"
                            min="0"
                            max="30"
                            data-test="reminder-after-days"
                        />
                        <p
                            v-if="form.errors.reminder_after_days"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.reminder_after_days }}
                        </p>
                    </div>
                </div>
                <p class="text-sm text-muted-foreground">
                    وبيتجهز تذكير كمان يوم الميعاد نفسه.
                </p>

                <div class="grid gap-2">
                    <Label for="payment_reminder_template">نص الرسالة</Label>
                    <textarea
                        id="payment_reminder_template"
                        v-model="form.payment_reminder_template"
                        :class="textareaClass"
                        maxlength="1000"
                        data-test="payment_reminder_template"
                    />
                    <p
                        v-if="form.errors.payment_reminder_template"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.payment_reminder_template }}
                    </p>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm text-muted-foreground">
                            أضف للنص:
                        </span>
                        <Button
                            v-for="placeholder in reminders.placeholders"
                            :key="placeholder.key"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="
                                insert(
                                    'payment_reminder_template',
                                    placeholder.key,
                                )
                            "
                        >
                            {{ placeholder.label }}
                        </Button>
                    </div>

                    <div class="flex">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="
                                form.payment_reminder_template =
                                    reminders.default_template
                            "
                        >
                            الرجوع للنص الأصلي
                        </Button>
                    </div>

                    <div class="rounded-md border border-dashed p-3 text-sm">
                        <p class="mb-1 text-xs text-muted-foreground">
                            شكل الرسالة (بأمثلة):
                        </p>
                        <p class="whitespace-pre-line">
                            {{
                                preview(
                                    form.payment_reminder_template,
                                    reminders.placeholders,
                                )
                            }}
                        </p>
                    </div>
                </div>
            </section>

            <Button
                type="submit"
                :disabled="form.processing"
                data-test="save-notifications"
            >
                <Spinner v-if="form.processing" />
                حفظ
            </Button>
        </form>
    </div>
</template>
