<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import TemplateEditor from '@/components/messages/TemplateEditor.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index as messagesIndex } from '@/routes/messages';
import { edit, update } from '@/routes/notifications';
import type {
    ChangeMessageSettings,
    MessageTemplates,
    NotificationSettings,
    PaymentReminderSettings,
} from '@/types';

const props = defineProps<{
    notifications: NotificationSettings;
    templates: MessageTemplates;
    reminders: PaymentReminderSettings;
    changes: ChangeMessageSettings[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الإشعارات', href: edit() }],
    },
});

function changeTemplates(): Record<string, string> {
    return Object.fromEntries(
        props.changes.flatMap((change) =>
            change.texts.map((text) => [text.key, text.template]),
        ),
    );
}

function changeEnabled(type: ChangeMessageSettings['type']): boolean {
    return (
        props.changes.find((change) => change.type === type)?.enabled ?? true
    );
}

const form = useForm({
    absence: props.notifications.absence,
    lateness: props.notifications.lateness,
    absence_template: props.templates.templates.absence,
    lateness_template: props.templates.templates.lateness,
    payment_reminder: props.reminders.enabled,
    reminder_before_days: props.reminders.before_days,
    reminder_after_days: props.reminders.after_days,
    payment_reminder_template: props.reminders.template,
    session_change: changeEnabled('session_change'),
    group_change: changeEnabled('group_change'),
    change_templates: changeTemplates(),
});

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

const changeSections = {
    session_change: {
        title: 'رسائل تغيير الحصص',
        hint: 'رسالة لكل ولي أمر في المجموعة لما حصة تتلغي أو تتأجل أو يتحدد لها ميعاد بديل أو تتضاف حصة جديدة، ورسالة للي وصله خبر الإلغاء لو الحصة رجعت.',
    },
    group_change: {
        title: 'رسائل تغيير المجموعات',
        hint: 'رسالة لكل ولي أمر لما المجموعة تتوقف أو مواعيدها الأسبوعية تتغير، ورسالة للي وصله خبر الإيقاف لما ترجع.',
    },
};

// The errors of the nested texts come back under "change_templates.<key>".
function changeError(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[
        `change_templates.${key}`
    ];
}

function submit(): void {
    form.patch(update.url(), {
        preserveScroll: true,
        onSuccess: () => {
            // An empty text goes back to the built-in one on the server.
            form.absence_template = props.templates.templates.absence;
            form.lateness_template = props.templates.templates.lateness;
            form.payment_reminder_template = props.reminders.template;
            form.change_templates = changeTemplates();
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

                <TemplateEditor
                    :id="section.field"
                    v-model="form[section.field]"
                    :default-text="templates.defaults[section.key]"
                    :placeholders="templates.placeholders"
                    :error="form.errors[section.field]"
                />
            </section>

            <section
                v-for="change in changes"
                :key="change.type"
                class="space-y-4"
                :data-test="`${change.type}-section`"
            >
                <div class="flex items-start gap-3">
                    <Checkbox :id="change.type" v-model="form[change.type]" />
                    <div class="grid gap-1">
                        <Label :for="change.type">{{
                            changeSections[change.type].title
                        }}</Label>
                        <p class="text-sm text-muted-foreground">
                            {{ changeSections[change.type].hint }}
                        </p>
                    </div>
                </div>

                <details
                    v-for="text in change.texts"
                    :key="text.key"
                    class="rounded-md border"
                    :open="changeError(text.key) !== undefined"
                >
                    <summary class="cursor-pointer p-3 text-sm font-medium">
                        {{ text.label }}
                    </summary>
                    <div class="border-t p-3">
                        <TemplateEditor
                            :id="text.key"
                            v-model="form.change_templates[text.key]"
                            :default-text="text.default_template"
                            :placeholders="text.placeholders"
                            :error="changeError(text.key)"
                        />
                    </div>
                </details>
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

                <TemplateEditor
                    id="payment_reminder_template"
                    v-model="form.payment_reminder_template"
                    :default-text="reminders.default_template"
                    :placeholders="reminders.placeholders"
                    :error="form.errors.payment_reminder_template"
                />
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
