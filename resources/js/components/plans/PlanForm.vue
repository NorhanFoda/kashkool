<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index, store, update } from '@/routes/admin/plans';
import type { Plan } from '@/types';

const props = defineProps<{
    plan?: Plan;
    submitLabel: string;
}>();

const form = useForm({
    name: props.plan?.name ?? '',
    description: props.plan?.description ?? '',
    price: props.plan ? String(props.plan.price) : '',
    trial_days: String(props.plan?.trial_days ?? 14),
    student_limit: props.plan?.student_limit
        ? String(props.plan.student_limit)
        : '',
    group_limit: props.plan?.group_limit ? String(props.plan.group_limit) : '',
    is_active: props.plan?.is_active ?? true,
    is_default: props.plan?.is_default ?? false,
    sort_order: String(props.plan?.sort_order ?? 0),
});

function submit(): void {
    const options = { preserveScroll: true };

    if (props.plan) {
        form.put(update.url({ plan: props.plan.id }), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <form
        class="flex flex-col gap-5 border border-t-4 border-t-primary bg-card p-4 shadow-sm sm:p-6 lg:p-8"
        data-test="plan-form"
        @submit.prevent="submit"
    >
        <div class="grid items-start gap-5 lg:grid-cols-2">
            <div class="grid gap-2">
                <Label for="name" required>اسم الباقة</Label>
                <Input id="name" v-model="form.name" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="description">الوصف</Label>
                <Input id="description" v-model="form.description" />
                <InputError :message="form.errors.description" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="grid gap-2">
                <Label for="price" required>السعر الشهري (جنيه)</Label>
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
                <Label for="trial_days" required>أيام التجربة</Label>
                <Input
                    id="trial_days"
                    v-model="form.trial_days"
                    type="number"
                    min="0"
                    dir="ltr"
                />
                <InputError :message="form.errors.trial_days" />
            </div>
            <div class="grid gap-2">
                <Label for="student_limit">حد الطلاب</Label>
                <Input
                    id="student_limit"
                    v-model="form.student_limit"
                    type="number"
                    min="1"
                    dir="ltr"
                    placeholder="من غير حد"
                />
                <InputError :message="form.errors.student_limit" />
            </div>
            <div class="grid gap-2">
                <Label for="group_limit">حد المجموعات</Label>
                <Input
                    id="group_limit"
                    v-model="form.group_limit"
                    type="number"
                    min="1"
                    dir="ltr"
                    placeholder="من غير حد"
                />
                <InputError :message="form.errors.group_limit" />
            </div>
            <div class="grid gap-2">
                <Label for="sort_order" required>الترتيب</Label>
                <Input
                    id="sort_order"
                    v-model="form.sort_order"
                    type="number"
                    min="0"
                    dir="ltr"
                />
                <InputError :message="form.errors.sort_order" />
            </div>
        </div>

        <div class="flex items-center gap-2">
            <Checkbox id="is_active" v-model="form.is_active" />
            <Label for="is_active">مفعّلة</Label>
        </div>
        <InputError :message="form.errors.is_active" />

        <div class="flex items-center gap-2">
            <Checkbox id="is_default" v-model="form.is_default" />
            <Label for="is_default">الباقة الافتراضية للمراكز الجديدة</Label>
        </div>
        <InputError :message="form.errors.is_default" />

        <div class="flex gap-2">
            <Button
                type="submit"
                :disabled="form.processing"
                data-test="save-plan"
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
