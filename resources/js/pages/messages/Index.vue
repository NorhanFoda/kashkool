<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import MessageList from '@/components/messages/MessageList.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { edit as editNotifications } from '@/routes/notifications';
import { index } from '@/routes/messages';
import type { Paginated, SessionMessage } from '@/types';

const props = defineProps<{
    messages: Paginated<SessionMessage>;
    filters: {
        status: string;
        type: string;
        q: string;
        from: string | null;
        to: string | null;
    };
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
    { value: 'skipped', label: 'موقوفة' },
];

const typeOptions = [
    { value: 'all', label: 'كل الأنواع' },
    { value: 'absence', label: 'غياب' },
    { value: 'lateness', label: 'تأخير' },
    { value: 'payment_reminder', label: 'تذكير دفع' },
    { value: 'grade', label: 'درجة' },
    { value: 'session_change', label: 'تغيير حصة' },
    { value: 'group_change', label: 'تغيير مجموعة' },
    { value: 'monthly_report', label: 'تقرير شهري' },
];

const search = ref(props.filters.q);
const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');

const hasSearch = () =>
    search.value !== '' || from.value !== '' || to.value !== '';

function filterUrl(change: { status?: string; type?: string }) {
    const status = change.status ?? props.filters.status;
    const type = change.type ?? props.filters.type;

    return index({
        query: {
            status: status === 'all' ? undefined : status,
            type: type === 'all' ? undefined : type,
            q: props.filters.q || undefined,
            from: props.filters.from || undefined,
            to: props.filters.to || undefined,
        },
    });
}

function applySearch(): void {
    router.get(
        index.url(),
        {
            status:
                props.filters.status === 'all'
                    ? undefined
                    : props.filters.status,
            type: props.filters.type === 'all' ? undefined : props.filters.type,
            q: search.value || undefined,
            from: from.value || undefined,
            to: to.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function clearSearch(): void {
    search.value = '';
    from.value = '';
    to.value = '';
    applySearch();
}
</script>

<template>
    <Head title="الرسائل" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                class="mb-0"
                title="الرسائل"
                description="سجل كل الرسايل: لمين، عن إيه، إمتى، وحالتها. ابحثي لو ولي أمر قال إن الرسالة ماوصلتوش."
            />
            <div class="flex flex-wrap justify-end gap-2">
                <Button as-child variant="ghost">
                    <Link :href="editNotifications()">تعديل نص الرسائل</Link>
                </Button>
            </div>
        </div>

        <form
            class="flex flex-col gap-2 sm:flex-row sm:items-end"
            data-test="messages-search"
            @submit.prevent="applySearch"
        >
            <Input
                v-model="search"
                type="search"
                placeholder="ابحث باسم ولي الأمر أو الطالب أو الموبايل"
                class="sm:max-w-sm"
                data-test="search-input"
            />
            <label class="flex flex-col gap-1 text-xs text-muted-foreground">
                من تاريخ
                <Input
                    v-model="from"
                    type="date"
                    dir="ltr"
                    class="w-full text-start sm:w-40"
                    data-test="from-input"
                />
            </label>
            <label class="flex flex-col gap-1 text-xs text-muted-foreground">
                لحد تاريخ
                <Input
                    v-model="to"
                    type="date"
                    dir="ltr"
                    class="w-full text-start sm:w-40"
                    data-test="to-input"
                />
            </label>
            <Button type="submit" variant="secondary">بحث</Button>
            <Button
                v-if="hasSearch()"
                type="button"
                variant="ghost"
                data-test="clear-search"
                @click="clearSearch"
            >
                مسح
            </Button>
        </form>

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
