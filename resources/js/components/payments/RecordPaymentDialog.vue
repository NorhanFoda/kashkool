<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { store } from '@/routes/charges/payments';
import type { Charge, PaymentMethodOption } from '@/types';

const props = defineProps<{
    charge: Charge | null;
    methods: PaymentMethodOption[];
}>();

const emit = defineEmits<{
    close: [];
}>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const today = new Date().toLocaleDateString('en-CA');

const form = useForm({
    amount: '',
    discount: '',
    method: props.methods[0]?.value ?? 'cash',
    paid_at: today,
});

// Every time a charge is picked the form starts again with its balance as the amount.
watch(
    () => props.charge,
    (charge) => {
        form.reset();
        form.clearErrors();

        if (charge !== null) {
            form.amount = String(charge.balance);
        }
    },
);

function save(): void {
    if (props.charge === null) {
        return;
    }

    form.post(store.url({ charge: props.charge.id }), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <Dialog
        :open="charge !== null"
        @update:open="(open: boolean) => !open && emit('close')"
    >
        <DialogContent v-if="charge" class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle
                    >تسجيل دفعة · {{ charge.student_name }}</DialogTitle
                >
                <DialogDescription>
                    {{ charge.description }} · المتبقي
                    {{ formatMoney(charge.balance) }}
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
                        @click="emit('close')"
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
