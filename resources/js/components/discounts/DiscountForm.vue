<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { discountMonths } from '@/lib/discounts';
import { formatMoney } from '@/lib/money';
import { index, store, update } from '@/routes/admin/discounts';
import type { Discount, PlanOption } from '@/types';

const props = defineProps<{
    discount?: Discount;
    plans?: PlanOption[];
    submitLabel: string;
}>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const form = useForm({
    plan_id: String(
        props.plans?.find((plan) => plan.is_default)?.value ??
            props.plans?.[0]?.value ??
            '',
    ),
    price: props.discount ? String(props.discount.price) : '',
    starts_at:
        props.discount?.starts_at ?? new Date().toLocaleDateString('en-CA'),
    ends_at: props.discount?.ends_at ?? '',
    months: String(props.discount?.months ?? 3),
    is_active: props.discount?.is_active ?? true,
});

const planPrice = computed(
    () =>
        props.discount?.plan_price ??
        props.plans?.find((plan) => String(plan.value) === form.plan_id)?.price,
);

const summary = computed(() => {
    const months = Number(form.months);

    if (form.price === '' || !months || planPrice.value === undefined) {
        return null;
    }

    return `المركز هيدفع ${formatMoney(Number(form.price))} في الشهر ${discountMonths(months)}، وبعدها ${formatMoney(planPrice.value)}.`;
});

function submit(): void {
    const options = { preserveScroll: true };

    if (props.discount) {
        form.put(update.url({ discount: props.discount.id }), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <form
        class="flex flex-col gap-5 border border-t-4 border-t-primary bg-card p-4 shadow-sm sm:p-6 lg:p-8"
        data-test="discount-form"
        @submit.prevent="submit"
    >
        <div class="grid items-start gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div class="grid gap-2">
                <Label for="plan_id" :required="!discount">الباقة</Label>
                <Input
                    v-if="discount"
                    id="plan_id"
                    :model-value="`${discount.plan_name} (${formatMoney(discount.plan_price)})`"
                    disabled
                />
                <select
                    v-else
                    id="plan_id"
                    v-model="form.plan_id"
                    :class="selectClass"
                >
                    <option
                        v-for="plan in plans"
                        :key="plan.value"
                        :value="String(plan.value)"
                    >
                        {{ plan.label }} ({{ formatMoney(plan.price) }})
                    </option>
                </select>
                <InputError :message="form.errors.plan_id" />
            </div>

            <div class="grid gap-2">
                <Label for="price" required>سعر الخصم في الشهر (جنيه)</Label>
                <Input
                    id="price"
                    v-model="form.price"
                    type="number"
                    step="0.01"
                    min="0"
                    dir="ltr"
                />
                <InputError :message="form.errors.price" />
            </div>

            <div class="grid gap-2">
                <Label for="months" required>عدد الشهور بسعر الخصم</Label>
                <Input
                    id="months"
                    v-model="form.months"
                    type="number"
                    min="1"
                    max="60"
                    dir="ltr"
                />
                <InputError :message="form.errors.months" />
            </div>

            <div class="grid gap-2">
                <Label for="starts_at" required>أول يوم في الخصم</Label>
                <Input id="starts_at" v-model="form.starts_at" type="date" />
                <InputError :message="form.errors.starts_at" />
            </div>

            <div class="grid gap-2">
                <Label for="ends_at" required>آخر يوم في الخصم</Label>
                <Input id="ends_at" v-model="form.ends_at" type="date" />
                <InputError :message="form.errors.ends_at" />
            </div>
        </div>

        <p
            v-if="summary"
            class="rounded-md bg-muted p-3 text-sm"
            data-test="discount-summary"
        >
            {{ summary }}
        </p>

        <div class="flex items-center gap-2">
            <Checkbox id="is_active" v-model="form.is_active" />
            <Label for="is_active">مفعّل</Label>
        </div>
        <InputError :message="form.errors.is_active" />

        <div class="flex gap-2">
            <Button
                type="submit"
                :disabled="form.processing"
                data-test="save-discount"
            >
                <Spinner v-if="form.processing" />
                {{ submitLabel }}
            </Button>
            <Button
                type="button"
                variant="outline"
                @click="router.visit(index())"
            >
                رجوع
            </Button>
        </div>
    </form>
</template>
