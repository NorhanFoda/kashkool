<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Clock, Trash2, TimerOff, UserPlus } from '@lucide/vue';
import type { Component } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    index,
    read as markRead,
    readAll as markAllRead,
    show,
} from '@/routes/admin/notifications';
import type {
    AdminNotification,
    AdminNotificationType,
    Paginated,
} from '@/types';

const props = defineProps<{
    notifications: Paginated<AdminNotification>;
    filters: { status: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الإشعارات', href: index() }],
    },
});

const tabs = [
    { value: 'all', label: 'الكل' },
    { value: 'unread', label: 'غير المقروءة' },
    { value: 'read', label: 'المقروءة' },
];

const icons: Record<AdminNotificationType, Component> = {
    trial_started: UserPlus,
    trial_ended: TimerOff,
    deletion_warning: Clock,
    center_deleted: Trash2,
};

function filterBy(status: string): void {
    router.get(
        index.url(),
        { status: status === 'all' ? undefined : status },
        { preserveState: true, replace: true },
    );
}

function readAll(): void {
    router.patch(markAllRead.url(), {}, { preserveScroll: true });
}

function readOne(notification: AdminNotification): void {
    router.patch(
        markRead.url({ notification: notification.id }),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="الإشعارات" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                class="mb-0"
                title="الإشعارات"
                description="التجارب الجديدة والتجارب اللي خلصت من غير اشتراك. الدفع بره السيستم: تابع مع المركز وفعّل له الباقة بعد ما تستلم الفلوس."
            />
            <Button
                variant="outline"
                size="sm"
                data-test="read-all"
                @click="readAll"
                >تعليم الكل كمقروء</Button
            >
        </div>

        <div class="flex flex-wrap gap-2" data-test="notification-filters">
            <Button
                v-for="tab in tabs"
                :key="tab.value"
                size="sm"
                :variant="
                    props.filters.status === tab.value ? 'default' : 'outline'
                "
                :data-test="`filter-${tab.value}`"
                @click="filterBy(tab.value)"
                >{{ tab.label }}</Button
            >
        </div>

        <div
            v-if="notifications.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="notifications-empty"
        >
            مفيش إشعارات.
        </div>

        <ul v-else class="flex flex-col gap-3" data-test="notifications-list">
            <li
                v-for="notification in notifications.data"
                :key="notification.id"
                class="flex flex-wrap items-start justify-between gap-3 rounded-md border p-4"
                :class="
                    notification.is_read
                        ? 'bg-card'
                        : 'border-s-4 border-s-amber-500 bg-amber-50 dark:bg-amber-500/10'
                "
                :data-test="
                    notification.is_read
                        ? 'notification-read'
                        : 'notification-unread'
                "
            >
                <div class="flex gap-3">
                    <component
                        :is="icons[notification.type]"
                        class="mt-1 size-5 shrink-0 text-muted-foreground"
                    />
                    <div class="flex flex-col gap-1">
                        <span
                            class="text-sm"
                            :class="notification.is_read ? '' : 'font-semibold'"
                            data-test="notification-message"
                            >{{ notification.message }}</span
                        >
                        <span
                            v-if="notification.owner"
                            class="text-sm text-muted-foreground"
                            data-test="notification-owner"
                        >
                            {{ notification.owner.name }} ·
                            <a
                                v-if="notification.owner.phone"
                                :href="`tel:${notification.owner.phone}`"
                                dir="ltr"
                                class="underline"
                                >{{ notification.owner.phone }}</a
                            >
                            ·
                            <span dir="ltr">{{
                                notification.owner.email
                            }}</span>
                        </span>
                        <span class="text-xs text-muted-foreground" dir="ltr">{{
                            notification.created_at
                        }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="notification.type === 'deletion_warning'"
                        size="sm"
                        as-child
                    >
                        <Link
                            :href="show({ notification: notification.id })"
                            data-test="open-deletions"
                            >قائمة المراكز اللي هتتمسح</Link
                        >
                    </Button>
                    <Button
                        v-else-if="notification.organization_id"
                        size="sm"
                        as-child
                    >
                        <Link
                            :href="show({ notification: notification.id })"
                            data-test="open-center"
                            >فتح المركز</Link
                        >
                    </Button>
                    <Button
                        v-if="notification.whatsapp_url"
                        size="sm"
                        variant="secondary"
                        as-child
                    >
                        <a
                            :href="notification.whatsapp_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-test="notification-whatsapp"
                            >رسالة واتساب للمركز</a
                        >
                    </Button>
                    <Button
                        v-if="!notification.is_read"
                        size="sm"
                        variant="outline"
                        data-test="mark-read"
                        @click="readOne(notification)"
                        >تعليم كمقروء</Button
                    >
                </div>
            </li>
        </ul>

        <div
            v-if="notifications.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!notifications.links.prev"
            >
                <Link
                    v-if="notifications.links.prev"
                    :href="notifications.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ notifications.meta.current_page }} /
                {{ notifications.meta.last_page }} ·
                {{ notifications.meta.total }} إشعار
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!notifications.links.next"
            >
                <Link
                    v-if="notifications.links.next"
                    :href="notifications.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>
</template>
