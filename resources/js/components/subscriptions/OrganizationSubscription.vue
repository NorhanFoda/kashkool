<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import SubscriptionStatusBadge from '@/components/subscriptions/SubscriptionStatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { discountMonths } from '@/lib/discounts';
import { formatMoney } from '@/lib/money';
import { update as updateTrial } from '@/routes/admin/organizations/trial';
import { store } from '@/routes/admin/organizations/subscriptions';
import { cancel, renew, restore } from '@/routes/admin/subscriptions';
import type { PlanOption, Subscription } from '@/types';

const props = defineProps<{
    organizationId: number;
    subscriptions: Subscription[];
    plans: PlanOption[];
}>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

// The list is newest first: the current period is the first one that is not cancelled.
const current = computed(() =>
    props.subscriptions.find((period) => period.status !== 'cancelled'),
);
const runningTrial = computed(
    () => current.value?.is_trial && current.value.status === 'trial',
);
const hasRunningPaidMonth = computed(
    () => !current.value?.is_trial && current.value?.status === 'active',
);
const canRenew = computed(
    () =>
        current.value &&
        !current.value.is_trial &&
        current.value.status !== 'cancelled',
);

const today = new Date().toLocaleDateString('en-CA');

const assignForm = useForm({
    plan_id: String(
        props.plans.find((plan) => plan.is_default)?.value ??
            props.plans[0]?.value ??
            '',
    ),
    starts_on: today,
});

// Discounts are for centers that never had a paid month (a cancelled one was a mistake).
const isNewSubscriber = computed(
    () =>
        !props.subscriptions.some(
            (period) => !period.is_trial && period.status !== 'cancelled',
        ),
);
const assignPrice = computed(() => {
    const plan = props.plans.find(
        (option) => String(option.value) === assignForm.plan_id,
    );

    if (!plan) {
        return null;
    }

    return plan.discount && isNewSubscriber.value
        ? `المطلوب: ${formatMoney(plan.discount.price)} في الشهر ${discountMonths(plan.discount.months)}، وبعدها ${formatMoney(plan.price)}.`
        : `المطلوب: ${formatMoney(plan.price)} في الشهر.`;
});

const trialForm = useForm({ days: '14' });

function assign(): void {
    assignForm.post(store.url({ organization: props.organizationId }), {
        preserveScroll: true,
    });
}

function changeTrial(): void {
    trialForm.put(updateTrial.url({ organization: props.organizationId }), {
        preserveScroll: true,
    });
}

function renewCurrent(): void {
    if (current.value) {
        router.post(
            renew.url({ subscription: current.value.id }),
            {},
            { preserveScroll: true },
        );
    }
}

function restorePeriod(period: Subscription): void {
    router.patch(
        restore.url({ subscription: period.id }),
        {},
        { preserveScroll: true },
    );
}

function cancelCurrent(): void {
    if (
        current.value &&
        confirm(
            'الإلغاء لتصحيح غلطة في تسجيل الاشتراك، ومش بيقفل الحساب. لقفل مركز استخدم "إيقاف الحساب". تكمّل؟',
        )
    ) {
        router.patch(
            cancel.url({ subscription: current.value.id }),
            {},
            { preserveScroll: true },
        );
    }
}
</script>

<template>
    <section class="flex flex-col gap-3" data-test="organization-subscription">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-medium">الاشتراك</h2>
            <div v-if="current" class="flex items-center gap-2">
                <SubscriptionStatusBadge
                    :status="current.status"
                    :label="current.status_label"
                />
                <span class="text-sm text-muted-foreground">
                    {{ current.plan_name }}
                </span>
            </div>
            <span v-else class="text-sm text-muted-foreground"
                >مفيش اشتراك</span
            >
        </div>

        <p
            v-if="subscriptions.length === 0"
            class="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
            المركز مالوش أي فترة اشتراك لسه.
        </p>
        <ul v-else class="flex flex-col gap-2" data-test="subscription-periods">
            <li
                v-for="period in subscriptions"
                :key="period.id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3 text-sm"
                data-test="subscription-period"
            >
                <span class="flex flex-wrap items-center gap-2">
                    <SubscriptionStatusBadge
                        :status="period.status"
                        :label="period.status_label"
                    />
                    <span>{{ period.plan_name }}</span>
                    <span class="text-muted-foreground">{{
                        formatMoney(period.price)
                    }}</span>
                    <Badge
                        v-if="period.discount_ends_at"
                        variant="outline"
                        data-test="period-discount"
                        >بسعر الخصم لحد {{ period.discount_ends_at }}</Badge
                    >
                </span>
                <span class="flex items-center gap-2">
                    <Button
                        v-if="
                            period.status === 'cancelled' &&
                            period.ends_at > today
                        "
                        size="sm"
                        variant="outline"
                        data-test="restore-subscription"
                        @click="restorePeriod(period)"
                        >استعادة</Button
                    >
                    <span class="text-muted-foreground" dir="ltr">
                        {{ period.starts_at }} → {{ period.ends_at }}
                    </span>
                </span>
            </li>
        </ul>

        <div class="flex flex-wrap gap-2">
            <Button
                v-if="canRenew"
                size="sm"
                data-test="renew-subscription"
                @click="renewCurrent"
                >تجديد لشهر جديد</Button
            >
            <Button
                v-if="current"
                size="sm"
                variant="outline"
                data-test="cancel-subscription"
                @click="cancelCurrent"
                >إلغاء الفترة الحالية (تصحيح غلطة)</Button
            >
        </div>

        <form
            v-if="runningTrial"
            class="grid gap-2 rounded-md border p-3 sm:max-w-sm"
            data-test="trial-form"
            @submit.prevent="changeTrial"
        >
            <Label for="trial-days">مدة التجربة (بالأيام من أول التجربة)</Label>
            <div class="flex gap-2">
                <Input
                    id="trial-days"
                    v-model="trialForm.days"
                    type="number"
                    min="0"
                    max="365"
                />
                <Button type="submit" variant="secondary">تعديل</Button>
            </div>
            <InputError :message="trialForm.errors.days" />
        </form>

        <form
            v-if="!hasRunningPaidMonth"
            class="grid gap-3 rounded-md border p-3 sm:max-w-sm"
            data-test="assign-form"
            @submit.prevent="assign"
        >
            <h3 class="text-sm font-medium">
                تفعيل اشتراك مدفوع (بعد استلام الدفع)
            </h3>
            <div class="grid gap-2">
                <Label for="plan_id">الباقة</Label>
                <select
                    id="plan_id"
                    v-model="assignForm.plan_id"
                    :class="selectClass"
                >
                    <option
                        v-for="plan in plans"
                        :key="plan.value"
                        :value="String(plan.value)"
                    >
                        {{ plan.label }}
                    </option>
                </select>
                <p
                    v-if="assignPrice"
                    class="text-sm text-muted-foreground"
                    data-test="assign-price"
                >
                    {{ assignPrice }}
                </p>
                <InputError :message="assignForm.errors.plan_id" />
            </div>
            <div class="grid gap-2">
                <Label for="starts_on">تاريخ البداية</Label>
                <Input
                    id="starts_on"
                    v-model="assignForm.starts_on"
                    type="date"
                />
                <InputError :message="assignForm.errors.starts_on" />
            </div>
            <Button type="submit" :disabled="assignForm.processing"
                >تفعيل الاشتراك</Button
            >
        </form>
    </section>
</template>
