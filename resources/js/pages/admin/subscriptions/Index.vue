<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import SubscriptionStatusBadge from '@/components/subscriptions/SubscriptionStatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatMoney } from '@/lib/money';
import { show } from '@/routes/admin/organizations';
import { index } from '@/routes/admin/subscriptions';
import type { Paginated, Subscription } from '@/types';

const props = defineProps<{
    subscriptions: Paginated<Subscription>;
    filters: { q: string; status: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الاشتراكات', href: index() }],
    },
});

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30 sm:w-48';

const search = ref(props.filters.q);
const status = ref(props.filters.status);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            q: search.value || undefined,
            status: status.value === 'all' ? undefined : status.value,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="الاشتراكات" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="الاشتراكات"
            description="كل شهور الاشتراك في كل المراكز. التسجيل والتجديد من صفحة المركز."
        />

        <form
            class="flex flex-col gap-2 sm:flex-row"
            @submit.prevent="applyFilters"
        >
            <Input
                v-model="search"
                type="search"
                placeholder="ابحث باسم المركز"
                class="sm:max-w-xs"
            />
            <select
                v-model="status"
                :class="selectClass"
                data-test="filter-status"
                @change="applyFilters"
            >
                <option value="all">كل الحالات</option>
                <option value="trial">تجربة</option>
                <option value="active">مفعّل</option>
                <option value="expired">منتهي</option>
                <option value="cancelled">ملغي</option>
            </select>
            <Button type="submit" variant="secondary">بحث</Button>
        </form>

        <div
            v-if="subscriptions.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش اشتراكات مطابقة.
        </div>

        <ul v-else class="flex flex-col gap-3" data-test="subscriptions-list">
            <li
                v-for="subscription in subscriptions.data"
                :key="subscription.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-md border p-4"
                data-test="subscription"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{
                            subscription.organization?.name
                        }}</span>
                        <SubscriptionStatusBadge
                            :status="subscription.status"
                            :label="subscription.status_label"
                        />
                    </div>
                    <span class="text-sm text-muted-foreground">
                        {{ subscription.plan_name }} ·
                        {{ formatMoney(subscription.price) }}
                    </span>
                    <span class="text-sm text-muted-foreground" dir="ltr">
                        {{ subscription.starts_at }} →
                        {{ subscription.ends_at }}
                    </span>
                </div>
                <Button
                    v-if="subscription.organization"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link
                        :href="
                            show({ organization: subscription.organization.id })
                        "
                        >المركز</Link
                    >
                </Button>
            </li>
        </ul>

        <div
            v-if="subscriptions.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!subscriptions.links.prev"
            >
                <Link
                    v-if="subscriptions.links.prev"
                    :href="subscriptions.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ subscriptions.meta.current_page }} /
                {{ subscriptions.meta.last_page }} ·
                {{ subscriptions.meta.total }} اشتراك
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!subscriptions.links.next"
            >
                <Link
                    v-if="subscriptions.links.next"
                    :href="subscriptions.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>
</template>
