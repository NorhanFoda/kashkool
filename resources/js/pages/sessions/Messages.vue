<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import MessageList from '@/components/messages/MessageList.vue';
import { Button } from '@/components/ui/button';
import { show as showGroup } from '@/routes/groups';
import { index as messagesIndex } from '@/routes/messages';
import { edit as editNotifications } from '@/routes/notifications';
import { index, show } from '@/routes/sessions';
import type {
    NotificationSettings,
    SessionDetails,
    SessionMessage,
} from '@/types';

const props = defineProps<{
    session: SessionDetails;
    messages: SessionMessage[];
    notifications: NotificationSettings;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الحصص', href: index() }],
    },
});
// A cancelled or postponed session has no attendance: its messages tell the guardians about the change.
const isChanged = computed(
    () =>
        props.session.status === 'cancelled' ||
        props.session.status === 'moved',
);
</script>

<template>
    <Head :title="`رسائل ${session.group_name}`" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                class="mb-0"
                :title="`رسائل ${session.group_name}`"
                :description="`${session.weekday_label} ${session.date} · ${session.start_time} - ${session.end_time} · ${session.status_label}`"
            />

            <div class="flex flex-wrap justify-end gap-2">
                <Button as-child variant="ghost">
                    <Link :href="editNotifications()">تعديل نص الرسائل</Link>
                </Button>
                <Button as-child variant="ghost">
                    <Link :href="messagesIndex()">كل الرسائل</Link>
                </Button>
            </div>
        </div>

        <p
            v-if="
                !isChanged &&
                (!notifications.absence || !notifications.lateness)
            "
            class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
            data-test="notifications-off"
        >
            <template v-if="!notifications.absence && !notifications.lateness">
                رسائل الغياب والتأخير مقفولة، فمش هيتجهز أي رسائل.
            </template>
            <template v-else-if="!notifications.absence">
                رسائل الغياب مقفولة، فمش هيتجهز رسائل للغياب.
            </template>
            <template v-else>
                رسائل التأخير مقفولة، فمش هيتجهز رسائل للتأخير.
            </template>
            <Link :href="editNotifications()" class="underline">
                تغيير الإعدادات
            </Link>
        </p>

        <MessageList :messages="messages">
            <template #empty>
                <template v-if="isChanged">مفيش رسائل عن الحصة دي.</template>
                <template v-else
                    >مفيش رسائل. سجّل الغياب أو التأخير في الحضور، وبعدها اضغط
                    "تحديث الرسائل حسب الحضور".</template
                >
            </template>
        </MessageList>

        <Button as-child variant="ghost" class="w-fit">
            <Link v-if="isChanged" :href="showGroup(session.group_id)"
                >رجوع للمجموعة</Link
            >
            <Link v-else :href="show(session.id)">رجوع للحضور</Link>
        </Button>
    </div>
</template>
