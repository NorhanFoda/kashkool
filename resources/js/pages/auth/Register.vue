<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';
import type { Plan } from '@/types';
import { discountMonths } from '@/lib/discounts';
import { formatMoney } from '@/lib/money';

const props = defineProps<{
    passwordRules: string;
    organizationTypes: { value: string; label: string }[];
    plans: Plan[];
}>();

// The default plan comes first and is preselected.
const orderedPlans = computed(() =>
    [...props.plans].sort(
        (a, b) => Number(b.is_default) - Number(a.is_default),
    ),
);
const selectedPlanId = computed(() => orderedPlans.value[0]?.id);

function students(plan: Plan): string {
    return plan.student_limit === null
        ? 'طلاب من غير حد'
        : `حتى ${plan.student_limit} طالب`;
}

defineOptions({
    layout: {
        title: 'إنشاء حساب جديد',
        description: 'سجّل مركزك أو حسابك كمدرس لتبدأ في إدارة المجموعات والطلاب',
        wide: true,
    },
});
</script>

<template>
    <Head title="إنشاء حساب" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid items-start gap-6 md:grid-cols-2">
            <div class="grid gap-2">
                <Label for="organization_name" required>اسم المركز</Label>
                <Input
                    id="organization_name"
                    type="text"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="organization"
                    name="organization_name"
                    placeholder="مثال: مركز النور التعليمي"
                />
                <InputError :message="errors.organization_name" />
            </div>

            <fieldset class="grid gap-2">
                <legend class="text-sm leading-none font-medium">
                    نوع الحساب <RequiredMark />
                </legend>
                <div class="grid grid-cols-2 gap-2">
                    <label
                        v-for="(type, index) in organizationTypes"
                        :key="type.value"
                        class="cursor-pointer"
                    >
                        <input
                            type="radio"
                            name="organization_type"
                            :value="type.value"
                            :checked="index === 0"
                            :tabindex="2"
                            class="peer sr-only"
                        />
                        <span
                            class="flex h-9 items-center justify-center rounded-md border border-input text-sm transition-colors peer-checked:border-primary peer-checked:bg-primary peer-checked:text-primary-foreground peer-focus-visible:ring-[3px] peer-focus-visible:ring-ring/50"
                        >
                            {{ type.label }}
                        </span>
                    </label>
                </div>
                <InputError :message="errors.organization_type" />
            </fieldset>

            <div class="grid gap-2">
                <Label for="name" required>اسمك</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    :tabindex="3"
                    autocomplete="name"
                    name="name"
                    placeholder="الاسم بالكامل"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="phone" required>رقم الموبايل</Label>
                <Input
                    id="phone"
                    type="tel"
                    inputmode="numeric"
                    dir="ltr"
                    required
                    :tabindex="4"
                    autocomplete="tel"
                    name="phone"
                    placeholder="01012345678"
                    class="text-start"
                />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2 md:col-span-2">
                <Label for="email" required>البريد الإلكتروني</Label>
                <Input
                    id="email"
                    type="email"
                    dir="ltr"
                    required
                    :tabindex="5"
                    autocomplete="email"
                    name="email"
                    placeholder="email@example.com"
                    class="text-start"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password" required>كلمة المرور</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="6"
                    autocomplete="new-password"
                    name="password"
                    placeholder="كلمة المرور"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation" required
                    >تأكيد كلمة المرور</Label
                >
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="7"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="أعد كتابة كلمة المرور"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <fieldset
                v-if="orderedPlans.length > 0"
                class="grid gap-2 md:col-span-2 md:grid-cols-2"
                data-test="plan-picker"
            >
                <legend class="text-sm leading-none font-medium">
                    الباقة <RequiredMark />
                </legend>
                <label
                    v-for="plan in orderedPlans"
                    :key="plan.id"
                    class="cursor-pointer"
                    data-test="plan-option"
                >
                    <input
                        type="radio"
                        name="plan_id"
                        :value="plan.id"
                        :checked="plan.id === selectedPlanId"
                        :tabindex="8"
                        class="peer sr-only"
                    />
                    <span
                        class="flex flex-col gap-1 rounded-md border border-input p-3 text-sm transition-colors peer-checked:border-primary peer-checked:bg-primary/5 peer-focus-visible:ring-[3px] peer-focus-visible:ring-ring/50"
                    >
                        <span class="flex items-center justify-between gap-2">
                            <span class="font-medium">{{ plan.name }}</span>
                            <span class="font-medium">
                                <s
                                    v-if="plan.discount"
                                    class="font-normal text-muted-foreground"
                                    >{{ formatMoney(plan.price) }}</s
                                >
                                {{
                                    formatMoney(
                                        plan.discount?.price ?? plan.price,
                                    )
                                }}
                                / شهر</span
                            >
                        </span>
                        <span
                            v-if="plan.discount"
                            class="font-medium text-primary"
                            data-test="plan-discount"
                        >
                            خصم {{ discountMonths(plan.discount.months) }} لو
                            فعّلت اشتراكك لحد {{ plan.discount.ends_at }}، وبعدها
                            {{ formatMoney(plan.price) }}.
                        </span>
                        <span class="text-muted-foreground">
                            {{ students(plan) }}
                            <template v-if="plan.group_limit !== null">
                                · حتى {{ plan.group_limit }} مجموعة</template
                            >
                            · تجربة مجانية {{ plan.trial_days }} يوم
                        </span>
                        <span
                            v-if="plan.description"
                            class="text-muted-foreground"
                            >{{ plan.description }}</span
                        >
                    </span>
                </label>
                <InputError class="md:col-span-2" :message="errors.plan_id" />
            </fieldset>

            <Button
                type="submit"
                class="mt-2 w-full md:col-span-2"
                tabindex="9"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                إنشاء الحساب
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            لديك حساب بالفعل؟
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="10"
                >تسجيل الدخول</TextLink
            >
        </div>
    </Form>
</template>
