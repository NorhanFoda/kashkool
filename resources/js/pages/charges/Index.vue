<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import RecordPaymentDialog from '@/components/payments/RecordPaymentDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { index } from '@/routes/charges';
import type {
    Charge,
    ChargeStatus,
    Paginated,
    PaymentMethodOption,
} from '@/types';

defineProps<{
    charges: Paginated<Charge>;
    filter: string;
    methods: PaymentMethodOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المدفوعات', href: index() }],
    },
});

const filterOptions = [
    { value: 'open', label: 'المطلوب' },
    { value: 'settled', label: 'المدفوع' },
    { value: 'all', label: 'الكل' },
];

const badgeVariants: Record<
    ChargeStatus,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    paid: 'default',
    partial: 'secondary',
    unpaid: 'outline',
};

const paying = ref<Charge | null>(null);
</script>

<template>
    <Head title="المدفوعات" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="المدفوعات"
            description="الرسوم المطلوبة من كل طالب وتسجيل اللي اتدفع، كامل أو جزء منه، وإيصال لكل دفعة."
        />

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="option in filterOptions"
                :key="option.value"
                as-child
                size="sm"
                :variant="filter === option.value ? 'default' : 'outline'"
            >
                <Link
                    :href="index({ query: { filter: option.value } })"
                    :data-test="`filter-${option.value}`"
                >
                    {{ option.label }}
                </Link>
            </Button>
        </div>

        <p
            v-if="charges.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="charges-empty"
        >
            مفيش رسوم هنا. الرسوم الشهرية بتظهر لوحدها قبل آخر الشهر بـ 3 أيام،
            ورسوم الحصص بتظهر أول ما تسجلي الحضور.
        </p>

        <div v-else class="flex flex-col gap-3" data-test="charges-list">
            <article
                v-for="charge in charges.data"
                :key="charge.id"
                class="flex flex-col gap-3 rounded-md border p-4"
                data-test="charge-row"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-medium">{{ charge.student_name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ charge.group_name }} · {{ charge.description }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            آخر ميعاد للدفع {{ charge.due_date }}
                        </p>
                    </div>
                    <Badge :variant="badgeVariants[charge.status]">
                        {{ charge.status_label }}
                    </Badge>
                </div>

                <dl class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-muted-foreground">المطلوب</dt>
                        <dd>{{ formatMoney(charge.amount) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">المدفوع</dt>
                        <dd>{{ formatMoney(charge.paid) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">الخصم</dt>
                        <dd>{{ formatMoney(charge.discount) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">المتبقي</dt>
                        <dd class="font-medium" data-test="charge-balance">
                            {{ formatMoney(charge.balance) }}
                        </dd>
                    </div>
                </dl>

                <div v-if="charge.balance > 0">
                    <Button
                        size="sm"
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
