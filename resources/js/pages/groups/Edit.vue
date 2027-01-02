<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import GroupController from '@/actions/App/Http/Controllers/GroupController';
import GroupSessionController from '@/actions/App/Http/Controllers/GroupSessionController';
import GroupForm from '@/components/groups/GroupForm.vue';
import NewDateForm from '@/components/groups/NewDateForm.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/groups';
import type { Group, Option, UpcomingSession } from '@/types';

const props = defineProps<{
    group: Group;
    weekdays: Option<number>[];
    feeTypes: Option<string>[];
    upcomingSessions: UpcomingSession[];
}>();

const postponingId = ref<number | null>(null);

function togglePostpone(session: UpcomingSession): void {
    postponingId.value = postponingId.value === session.id ? null : session.id;
}

function cancelSession(session: UpcomingSession): void {
    if (
        confirm(
            `هتلغي حصة ${session.weekday_label} ${session.date}، وهتتجهز رسالة لكل ولي أمر في المجموعة. متأكد؟`,
        )
    ) {
        router.patch(
            GroupSessionController.cancel.url({
                group: props.group.id,
                classSession: session.id,
            }),
            {},
            { preserveScroll: true },
        );
    }
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المجموعات', href: index() }],
    },
});
</script>

<template>
    <Head :title="`تعديل ${group.name}`" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-8 p-4">
        <div>
            <Heading
                :title="`تعديل ${group.name}`"
                description="لو غيّرت المواعيد، الحصص القادمة اللي لسه مفيهاش حضور هتتحدث، وهتتجهز رسالة بالمواعيد الجديدة لكل ولي أمر."
            />

            <GroupForm
                :form-props="GroupController.update.form(group.id)"
                :group="group"
                :weekdays="weekdays"
                :fee-types="feeTypes"
                submit-label="حفظ التعديلات"
            />
        </div>

        <section class="grid gap-3">
            <Heading
                variant="small"
                title="الحصص القادمة"
                description="أقرب 8 حصص مجهّزة للمجموعة دي."
            />

            <p
                v-if="upcomingSessions.length === 0"
                class="text-sm text-muted-foreground"
            >
                مفيش حصص قادمة.
            </p>

            <ul v-else class="divide-y rounded-md border">
                <li
                    v-for="session in upcomingSessions"
                    :key="session.id"
                    class="px-3 py-2 text-sm"
                >
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            {{ session.weekday_label }}
                            <Badge
                                v-if="session.source !== 'scheduled'"
                                variant="secondary"
                            >
                                {{ session.source_label }}
                            </Badge>
                        </span>
                        <span class="flex items-center gap-3">
                            <span dir="ltr" class="text-muted-foreground">
                                {{ session.date }} · {{ session.start_time }} -
                                {{ session.end_time }}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                data-test="postpone-session-toggle"
                                @click="togglePostpone(session)"
                            >
                                تأجيل
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-destructive"
                                data-test="cancel-session-button"
                                @click="cancelSession(session)"
                            >
                                إلغاء
                            </Button>
                        </span>
                    </div>

                    <NewDateForm
                        v-if="postponingId === session.id"
                        :group-id="group.id"
                        :session-id="session.id"
                        submit-label="تأجيل الحصة"
                        @success="postponingId = null"
                    />
                </li>
            </ul>
        </section>

        <section v-if="group.status === 'active'" class="grid gap-3">
            <Heading
                variant="small"
                title="إضافة حصة لمرة واحدة"
                description="حصة خارج الجدول الأسبوعي، زي حصة إضافية يوم الجمعة. مش بتتأثر لما الجدول يتعدل، وهتتجهز رسالة بميعادها لكل ولي أمر."
            />

            <Form
                v-bind="GroupSessionController.store.form(group.id)"
                reset-on-success
                v-slot="{ errors, processing }"
                class="grid gap-4 sm:grid-cols-3"
            >
                <div class="grid gap-2">
                    <Label for="extra-date" required>التاريخ</Label>
                    <Input
                        id="extra-date"
                        name="date"
                        type="date"
                        required
                        dir="ltr"
                        class="text-start"
                    />
                    <InputError :message="errors.date" />
                </div>

                <div class="grid gap-2">
                    <Label for="extra-start" required>من</Label>
                    <Input
                        id="extra-start"
                        name="start_time"
                        type="time"
                        required
                        dir="ltr"
                        class="text-start"
                    />
                    <InputError :message="errors.start_time" />
                </div>

                <div class="grid gap-2">
                    <Label for="extra-end" required>إلى</Label>
                    <Input
                        id="extra-end"
                        name="end_time"
                        type="time"
                        required
                        dir="ltr"
                        class="text-start"
                    />
                    <InputError :message="errors.end_time" />
                </div>

                <Button
                    type="submit"
                    variant="outline"
                    class="w-full sm:col-span-3 sm:w-fit"
                    :disabled="processing"
                    data-test="add-session-button"
                >
                    <Spinner v-if="processing" />
                    إضافة الحصة
                </Button>
            </Form>
        </section>
    </div>
</template>
