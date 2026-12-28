<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import MessageList from '@/components/messages/MessageList.vue';
import { Button } from '@/components/ui/button';
import { edit as editNotifications } from '@/routes/notifications';
import { index } from '@/routes/messages';
import type { Paginated, SessionMessage } from '@/types';

const props = defineProps<{
    messages: Paginated<SessionMessage>;
    filters: { status: string; type: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الرسائل', href: index() }],
    },
});

const statusOptions = [
    { value: 'all', label: 'كل الحالات' },
    { value: 'prepared', label: 'جاهزة' },
    { value: 'opened', label: 'اتفتح واتساب' },
    { value: 'sent_marked', label: 'اتبعتت' },
    { value: 'skipped', label: 'اتخطت' },
];

const typeOptions = [
    { value: 'all', label: 'كل الأنواع' },
    { value: 'absence', label: 'غياب' },
    { value: 'lateness', label: 'تأخير' },
    { value: 'payment_reminder', label: 'تذكير دفع' },
    { value: 'grade', label: 'درجة' },
];

function filterUrl(change: { status?: string; type?: string }) {
    const status = change.status ?? props.filters.status;
    const type = change.type ?? props.filters.type;

    return index({
        query: {
            status: status === 'all' ? undefined : status,
            type: type === 'all' ? undefined : type,
        },
    });
}
</script>

<template>
    <Head title="الرسائل" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                class="mb-0"
                title="الرسائل"
                description="كل رسائل الغياب والتأخير وتذكيرات الدفع في مكان واحد، تقدري تفتحي واتساب أو تعدلي النص أو تعلّمي إنها اتبعتت."
            />
            <div class="flex flex-wrap justify-end gap-2">
                <Button as-child variant="ghost">
                    <Link :href="editNotifications()">تعديل نص الرسائل</Link>
                </Button>
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <div class="flex flex-wrap gap-2">
                <Button
                    v-for="option in statusOptions"
                    :key="option.value"
                    as-child
                    size="sm"
                    :variant="
                        filters.status === option.value ? 'default' : 'outline'
                    "
                >
                    <Link
                        :href="filterUrl({ status: option.value })"
                        :data-test="`filter-status-${option.value}`"
                    >
                        {{ option.label }}
                    </Link>
                </Button>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    v-for="option in typeOptions"
                    :key="option.value"
                    as-child
                    size="sm"
                    :variant="
                        filters.type === option.value ? 'default' : 'outline'
                    "
                >
                    <Link
                        :href="filterUrl({ type: option.value })"
                        :data-test="`filter-type-${option.value}`"
                    >
                        {{ option.label }}
                    </Link>
                </Button>
            </div>
        </div>

        <MessageList :messages="messages.data" show-session>
            <template #empty>
                مفيش رسائل. بتظهر هنا لوحدها أول ما تسجلي غياب أو تأخير في
                الحضور.
            </template>
        </MessageList>

        <div
            v-if="messages.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!messages.links.prev"
            >
                <Link v-if="messages.links.prev" :href="messages.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ messages.meta.current_page }} /
                {{ messages.meta.last_page }} · {{ messages.meta.total }} رسالة
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!messages.links.next"
            >
                <Link v-if="messages.links.next" :href="messages.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>
</template>
