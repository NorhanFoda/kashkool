<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { index } from '@/routes/charges';
import type { Receipt } from '@/types';

const props = defineProps<{
    payment: Receipt;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المدفوعات', href: index() }],
    },
});

const rows = computed(() => {
    const list = [
        { label: 'الطالب', value: props.payment.student_name },
        { label: 'المجموعة', value: props.payment.group_name },
        { label: 'عن', value: props.payment.description },
        {
            label: 'قيمة الرسم',
            value: formatMoney(props.payment.charge_amount),
        },
        { label: 'المبلغ المدفوع', value: formatMoney(props.payment.amount) },
    ];

    if (props.payment.discount > 0) {
        list.push({
            label: 'الخصم',
            value: formatMoney(props.payment.discount),
        });
    }

    list.push(
        { label: 'المتبقي', value: formatMoney(props.payment.balance) },
        { label: 'طريقة الدفع', value: props.payment.method_label },
        { label: 'التاريخ', value: props.payment.paid_at },
    );

    if (props.payment.received_by) {
        list.push({ label: 'استلمها', value: props.payment.received_by });
    }

    return list;
});

function print(): void {
    window.print();
}

// A plain text copy of the receipt for WhatsApp; the guardian's number is chosen there.
const shareUrl = computed(() => {
    const lines = [
        `${props.payment.center_name} - إيصال رقم ${props.payment.receipt_no}`,
        ...rows.value.map((row) => `${row.label}: ${row.value}`),
    ];

    return `https://wa.me/?text=${encodeURIComponent(lines.join('\n'))}`;
});
</script>

<template>
    <Head :title="`إيصال ${payment.receipt_no}`" />

    <div class="mx-auto flex w-full max-w-md flex-col gap-4 p-4">
        <div class="flex flex-wrap gap-2 print:hidden">
            <Button data-test="print-receipt" @click="print"> طباعة </Button>
            <Button as-child variant="secondary">
                <a
                    :href="shareUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    data-test="share-receipt"
                >
                    مشاركة على واتساب
                </a>
            </Button>
            <Button as-child variant="ghost">
                <Link :href="index()">رجوع للمدفوعات</Link>
            </Button>
        </div>

        <article class="receipt rounded-md border p-6" data-test="receipt">
            <header class="mb-4 border-b pb-4 text-center">
                <h1 class="text-lg font-semibold">
                    {{ payment.center_name }}
                </h1>
                <p class="text-sm text-muted-foreground">إيصال استلام نقدية</p>
                <p class="mt-1 font-mono text-sm" data-test="receipt-no">
                    رقم {{ payment.receipt_no }}
                </p>
            </header>

            <dl class="grid gap-2 text-sm">
                <div
                    v-for="row in rows"
                    :key="row.label"
                    class="flex items-start justify-between gap-4"
                >
                    <dt class="text-muted-foreground">{{ row.label }}</dt>
                    <dd class="text-end font-medium">{{ row.value }}</dd>
                </div>
            </dl>
        </article>
    </div>
</template>

<style>
@media print {
    body * {
        visibility: hidden;
    }

    .receipt,
    .receipt * {
        visibility: visible;
    }

    .receipt {
        position: absolute;
        inset-inline: 0;
        top: 0;
        border: 0;
    }
}
</style>
