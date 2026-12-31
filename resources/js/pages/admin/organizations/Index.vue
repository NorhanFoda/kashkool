<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import SubscriptionStatusBadge from '@/components/subscriptions/SubscriptionStatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/admin/organizations';
import type { Organization, Paginated } from '@/types';

const props = defineProps<{
    organizations: Paginated<Organization>;
    filters: { q: string; subscription: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المراكز', href: index() }],
    },
});

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30 sm:w-48';

const search = ref(props.filters.q);
const subscription = ref(props.filters.subscription);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            q: search.value || undefined,
            subscription:
                subscription.value === 'all' ? undefined : subscription.value,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="المراكز" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="المراكز"
            description="كل المراكز المسجلة على المنصة وأصحابها واشتراكاتها."
        />

        <form
            class="flex flex-col gap-2 sm:flex-row"
            @submit.prevent="applyFilters"
        >
            <Input
                v-model="search"
                type="search"
                placeholder="ابحث باسم المركز أو اسم أو إيميل أو موبايل صاحبه"
                class="sm:max-w-md"
            />
            <select
                v-model="subscription"
                :class="selectClass"
                data-test="filter-subscription"
                @change="applyFilters"
            >
                <option value="all">كل الاشتراكات</option>
                <option value="trial">تجربة</option>
                <option value="active">مفعّل</option>
                <option value="expired">منتهي</option>
                <option value="none">من غير اشتراك</option>
                <option value="suspended">موقوف</option>
            </select>
            <Button type="submit" variant="secondary">بحث</Button>
        </form>

        <div
            v-if="organizations.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش مراكز مطابقة.
        </div>

        <ul v-else class="flex flex-col gap-3" data-test="organizations-list">
            <li
                v-for="organization in organizations.data"
                :key="organization.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-md border p-4"
                data-test="organization"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ organization.name }}</span>
                        <Badge variant="outline">{{
                            organization.type_label
                        }}</Badge>
                        <SubscriptionStatusBadge
                            v-if="organization.subscription"
                            :status="organization.subscription.status"
                            :label="organization.subscription.status_label"
                        />
                        <Badge v-else variant="outline">من غير اشتراك</Badge>
                        <Badge
                            v-if="organization.suspension"
                            variant="destructive"
                            data-test="suspended-badge"
                            >موقوف</Badge
                        >
                    </div>
                    <span
                        v-if="organization.owner"
                        class="text-sm text-muted-foreground"
                    >
                        {{ organization.owner.name }} ·
                        <span dir="ltr">{{ organization.owner.email }}</span>
                    </span>
                    <span class="text-sm text-muted-foreground">
                        طلاب: {{ organization.students_count }} · مجموعات:
                        {{ organization.groups_count }} · مساعدين:
                        {{ organization.assistants_count }}
                    </span>
                </div>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="show({ organization: organization.id })"
                        >عرض</Link
                    >
                </Button>
            </li>
        </ul>

        <div
            v-if="organizations.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!organizations.links.prev"
            >
                <Link
                    v-if="organizations.links.prev"
                    :href="organizations.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ organizations.meta.current_page }} /
                {{ organizations.meta.last_page }} ·
                {{ organizations.meta.total }} مركز
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!organizations.links.next"
            >
                <Link
                    v-if="organizations.links.next"
                    :href="organizations.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>
</template>
