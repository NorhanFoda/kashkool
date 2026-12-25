<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney } from '@/lib/money';
import { index } from '@/routes/charges';
import { store } from '@/routes/charges/payments';
import type {
    Charge,
    ChargeStatus,
    Paginated,
    PaymentMethodOption,
} from '@/types';

const props = defineProps<{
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

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const today = new Date().toLocaleDateString('en-CA');

const paying = ref<Charge | null>(null);

const form = useForm({
    amount: '',
    discount: '',
    method: props.methods[0]?.value ?? 'cash',
    paid_at: today,
});

function startPayment(charge: Charge): void {
    paying.value = charge;
    form.reset();
    form.clearErrors();
    form.amount = String(charge.balance);
}

function save(): void {
    if (paying.value === null) {
        return;
    }

    form.post(store.url({ charge: paying.value.id }), {
        preserveScroll: true,
        onSuccess: () => (paying.value = null),
    });
}
</script>

<template>
    <Head title="المدفوعات" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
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
                        @click="startPayment(charge)"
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

    <Dialog
        :open="paying !== null"
        @update:open="(open: boolean) => !open && (paying = null)"
    >
        <DialogContent v-if="paying" class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle
                    >تسجيل دفعة · {{ paying.student_name }}</DialogTitle
                >
                <DialogDescription>
                    {{ paying.description }} · المتبقي
                    {{ formatMoney(paying.balance) }}
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="save">
                <div class="grid gap-1.5">
                    <Label for="payment-amount">المبلغ المدفوع (جنيه)</Label>
                    <Input
                        id="payment-amount"
                        v-model="form.amount"
                        type="number"
                        min="0"
                        step="0.01"
                        inputmode="decimal"
                        data-test="payment-amount"
                    />
                    <InputError :message="form.errors.amount" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="payment-discount">خصم (جنيه)</Label>
                    <Input
                        id="payment-discount"
                        v-model="form.discount"
                        type="number"
                        min="0"
                        step="0.01"
                        inputmode="decimal"
                        data-test="payment-discount"
                    />
                    <InputError :message="form.errors.discount" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="payment-method">طريقة الدفع</Label>
                    <select
                        id="payment-method"
                        v-model="form.method"
                        :class="selectClass"
                        data-test="payment-method"
                    >
                        <option
                            v-for="method in methods"
                            :key="method.value"
                            :value="method.value"
                        >
                            {{ method.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.method" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="payment-date">تاريخ الدفع</Label>
                    <Input
                        id="payment-date"
                        v-model="form.paid_at"
                        type="date"
                        :max="today"
                    />
                    <InputError :message="form.errors.paid_at" />
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="ghost"
                        @click="paying = null"
                    >
                        إلغاء
                    </Button>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        data-test="save-payment"
                    >
                        تسجيل وطباعة الإيصال
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
