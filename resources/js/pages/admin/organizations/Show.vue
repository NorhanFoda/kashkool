<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import OrganizationSubscription from '@/components/subscriptions/OrganizationSubscription.vue';
import OrganizationSuspension from '@/components/subscriptions/OrganizationSuspension.vue';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { index } from '@/routes/admin/organizations';
import type {
    Organization,
    OrganizationGroup,
    OrganizationStudent,
    Paginated,
    PlanOption,
    Subscription,
} from '@/types';

const props = defineProps<{
    organization: Organization;
    groups: OrganizationGroup[];
    students: Paginated<OrganizationStudent>;
    subscriptions: Subscription[];
    plans: PlanOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المراكز', href: index() }],
    },
});

const counts = [
    { label: 'طلاب', value: props.organization.students_count },
    { label: 'مجموعات', value: props.organization.groups_count },
    { label: 'مساعدين', value: props.organization.assistants_count },
];
</script>

<template>
    <Head :title="organization.name" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                class="mb-0"
                :title="organization.name"
                :description="`${organization.type_label} · سجّل في ${organization.created_at ?? '-'}`"
            />
            <Button variant="outline" as-child>
                <Link :href="index()">رجوع للمراكز</Link>
            </Button>
        </div>

        <div class="grid grid-cols-3 gap-3" data-test="organization-counts">
            <div
                v-for="count in counts"
                :key="count.label"
                class="rounded-md border p-4 text-center"
            >
                <div class="text-2xl font-semibold">{{ count.value }}</div>
                <div class="text-sm text-muted-foreground">
                    {{ count.label }}
                </div>
            </div>
        </div>

        <OrganizationSubscription
            :organization-id="organization.id"
            :subscriptions="subscriptions"
            :plans="plans"
        />

        <OrganizationSuspension
            :organization-id="organization.id"
            :suspension="organization.suspension"
        />

        <section class="flex flex-col gap-2">
            <h2 class="font-medium">الفريق</h2>
            <ul class="flex flex-col gap-2" data-test="organization-members">
                <li
                    v-for="member in organization.members"
                    :key="member.id"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-sm"
                >
                    <span class="flex items-center gap-2">
                        <span class="font-medium">{{ member.name }}</span>
                        <Badge variant="secondary">{{
                            member.role_label
                        }}</Badge>
                    </span>
                    <span class="text-muted-foreground" dir="ltr">
                        {{ member.email }}
                        <template v-if="member.phone">
                            · {{ member.phone }}</template
                        >
                    </span>
                </li>
            </ul>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="font-medium">المجموعات</h2>
            <p
                v-if="groups.length === 0"
                class="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                مفيش مجموعات.
            </p>
            <ul
                v-else
                class="flex flex-col gap-2"
                data-test="organization-groups"
            >
                <li
                    v-for="group in groups"
                    :key="group.id"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-sm"
                >
                    <span>
                        <span class="font-medium">{{ group.name }}</span>
                        <span class="text-muted-foreground">
                            · {{ group.subject
                            }}<template v-if="group.level">
                                · {{ group.level }}</template
                            >
                        </span>
                    </span>
                    <span class="text-muted-foreground">
                        {{ group.students_count }} طالب ·
                        {{ group.fee_type_label }}
                        {{ formatMoney(group.fee) }}
                    </span>
                </li>
            </ul>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="font-medium">الطلاب</h2>
            <p
                v-if="students.data.length === 0"
                class="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                مفيش طلاب.
            </p>
            <ul
                v-else
                class="flex flex-col gap-2"
                data-test="organization-students"
            >
                <li
                    v-for="student in students.data"
                    :key="student.id"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-sm"
                    :class="{ 'opacity-70': student.status === 'inactive' }"
                >
                    <span class="font-medium">{{ student.name }}</span>
                    <span class="flex items-center gap-2 text-muted-foreground">
                        {{ student.guardians_count }} ولي أمر
                        <Badge
                            :variant="
                                student.status === 'active'
                                    ? 'secondary'
                                    : 'outline'
                            "
                            >{{ student.status_label }}</Badge
                        >
                    </span>
                </li>
            </ul>

            <div
                v-if="students.meta.last_page > 1"
                class="flex items-center justify-between gap-2 text-sm"
            >
                <Button
                    as-child
                    variant="outline"
                    size="sm"
                    :disabled="!students.links.prev"
                >
                    <Link v-if="students.links.prev" :href="students.links.prev"
                        >السابق</Link
                    >
                    <span v-else>السابق</span>
                </Button>
                <span class="text-muted-foreground">
                    {{ students.meta.current_page }} /
                    {{ students.meta.last_page }} ·
                    {{ students.meta.total }} طالب
                </span>
                <Button
                    as-child
                    variant="outline"
                    size="sm"
                    :disabled="!students.links.next"
                >
                    <Link v-if="students.links.next" :href="students.links.next"
                        >التالي</Link
                    >
                    <span v-else>التالي</span>
                </Button>
            </div>
        </section>
    </div>
</template>
