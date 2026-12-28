<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import RecordPaymentDialog from '@/components/payments/RecordPaymentDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { index } from '@/routes/overdue';
import { store as remind } from '@/routes/charges/reminders';
import type {
    Charge,
    GroupOption,
    OverdueCharge,
    Paginated,
    PaymentMethodOption,
} from '@/types';

const props = defineProps<{
    charges: Paginated<OverdueCharge>;
    summary: { total: number; count: number };
    groups: GroupOption[];
    filters: { group_id: number | null; age: string; sort: string };
    methods: PaymentMethodOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المتأخرات', href: index() }],
    },
});

const ageOptions = [
    { value: 'all', label: 'كل المدد' },
    { value: 'week', label: 'لحد أسبوع' },
    { value: 'month', label: 'من أسبوع لشهر' },
    { value: 'older', label: 'أكتر من شهر' },
];

const sortOptions = [
    { value: 'amount', label: 'الأكبر مبلغًا' },
    { value: 'days', label: 'الأقدم تأخيرًا' },
];

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30 sm:w-64';

const paying = ref<Charge | null>(null);

function filterUrl(change: {
    group_id?: number | null;
    age?: string;
    sort?: string;
}) {
    const groupId =
        change.group_id === undefined
            ? props.filters.group_id
            : change.group_id;
    const age = change.age ?? props.filters.age;
    const sort = change.sort ?? props.filters.sort;

    return index({
        query: {
            group_id: groupId ?? undefined,
            age: age === 'all' ? undefined : age,
            sort: sort === 'amount' ? undefined : sort,
        },
    });
}

function changeGroup(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    router.get(filterUrl({ group_id: value === '' ? null : Number(value) }));
}

// Prepares the reminder for the student's guardians and opens the reminders list.
function sendReminder(charge: OverdueCharge): void {
    router.post(remind.url({ charge: charge.id }));
}
</script>

<template>
    <Head title="المتأخرات" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="المتأخرات"
            description="الرسوم اللي عدّى ميعادها ولسه ما اتدفعتش، ومعاها تذكير جاهز لولي الأمر على واتساب."
        />

        <div
            class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4"
            data-test="overdue-summary"
        >
            <div>
                <p class="text-sm text-muted-foreground">إجمالي المتأخر</p>
                <p class="text-xl font-semibold" data-test="overdue-total">
                    {{ formatMoney(summary.total) }}
                </p>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ summary.count }} رسم متأخر
            </p>
        </div>

        <div class="flex flex-col gap-3">
            <select
                :value="filters.group_id ?? ''"
                :class="selectClass"
                data-test="filter-group"
                @change="changeGroup"
            >
                <option value="">كل المجموعات</option>
                <option
                    v-for="group in groups"
                    :key="group.value"
                    :value="group.value"
                >
                    {{ group.label }}
                </option>
            </select>

            <div class="flex flex-wrap gap-2">
                <Button
                    v-for="option in ageOptions"
                    :key="option.value"
                    as-child
                    size="sm"
                    :variant="
                        filters.age === option.value ? 'default' : 'outline'
                    "
                >
                    <Link
                        :href="filterUrl({ age: option.value })"
                        :data-test="`filter-age-${option.value}`"
                    >
                        {{ option.label }}
                    </Link>
                </Button>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button
                    v-for="option in sortOptions"
                    :key="option.value"
                    as-child
                    size="sm"
                    :variant="
                        filters.sort === option.value ? 'default' : 'outline'
                    "
                >
                    <Link
                        :href="filterUrl({ sort: option.value })"
                        :data-test="`sort-${option.value}`"
                    >
                        {{ option.label }}
                    </Link>
                </Button>
            </div>
        </div>

        <p
            v-if="charges.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="overdue-empty"
        >
            مفيش متأخرات بالفلاتر دي.
        </p>

        <div v-else class="flex flex-col gap-3" data-test="overdue-list">
            <article
                v-for="charge in charges.data"
                :key="charge.id"
                class="flex flex-col gap-3 rounded-md border p-4"
                data-test="overdue-row"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-medium">{{ charge.student_name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ charge.group_name }} · {{ charge.description }}
                        </p>
                    </div>
                    <Badge variant="destructive">
                        متأخر {{ charge.days_late }} يوم
                    </Badge>
                </div>

                <dl class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-muted-foreground">آخر ميعاد</dt>
                        <dd>{{ charge.due_date }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">المطلوب</dt>
                        <dd>{{ formatMoney(charge.amount) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">المتبقي</dt>
                        <dd class="font-medium" data-test="overdue-balance">
                            {{ formatMoney(charge.balance) }}
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap gap-2">
                    <Button
                        size="sm"
                        data-test="send-reminder"
                        @click="sendReminder(charge)"
                    >
                        تذكير ولي الأمر
                    </Button>
                    <Button
                        size="sm"
                        variant="secondary"
                        data-test="record-payment"
                        @click="paying = charge"
                    >
                        تسجيل دفعة
                    </Button>
                </div>
            </article>
        </div>

        <div
            v-if="charges.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!charges.links.prev"
            >
                <Link v-if="charges.links.prev" :href="charges.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ charges.meta.current_page }} / {{ charges.meta.last_page }} ·
                {{ charges.meta.total }} رسم
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!charges.links.next"
            >
                <Link v-if="charges.links.next" :href="charges.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>

    <RecordPaymentDialog
        :charge="paying"
        :methods="methods"
        @close="paying = null"
    />
</template>
