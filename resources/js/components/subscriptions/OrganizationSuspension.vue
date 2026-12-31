<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store } from '@/routes/admin/organizations/suspension';
import type { OrganizationSuspension } from '@/types';

const props = defineProps<{
    organizationId: number;
    suspension: OrganizationSuspension | null;
}>();

const textareaClass =
    'min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const form = useForm({
    reason: props.suspension?.reason ?? '',
    contact: props.suspension?.contact ?? '',
});

function suspend(): void {
    form.post(store.url({ organization: props.organizationId }), {
        preserveScroll: true,
    });
}

function resume(): void {
    router.delete(destroy.url({ organization: props.organizationId }), {
        preserveScroll: true,
    });
}
</script>

<template>
    <section class="flex flex-col gap-3" data-test="organization-suspension">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-medium">إيقاف الحساب</h2>
            <Badge v-if="suspension" variant="destructive"
                >موقوف من {{ suspension.suspended_at }}</Badge
            >
        </div>

        <p class="text-sm text-muted-foreground">
            الإيقاف اليدوي بيقفل الحساب مهما كان اشتراكه. السبب وبيانات التواصل
            بيظهروا لصاحب المركز.
        </p>

        <form
            class="grid gap-3 rounded-md border p-3 sm:max-w-md"
            data-test="suspension-form"
            @submit.prevent="suspend"
        >
            <div class="grid gap-2">
                <Label for="suspension-reason">سبب الإيقاف (اختياري)</Label>
                <textarea
                    id="suspension-reason"
                    v-model="form.reason"
                    :class="textareaClass"
                    maxlength="500"
                />
                <InputError :message="form.errors.reason" />
            </div>
            <div class="grid gap-2">
                <Label for="suspension-contact">بيانات التواصل (اختياري)</Label>
                <Input
                    id="suspension-contact"
                    v-model="form.contact"
                    maxlength="255"
                    placeholder="رقم موبايل أو واتساب أو إيميل"
                />
                <InputError :message="form.errors.contact" />
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="submit"
                    variant="destructive"
                    :disabled="form.processing"
                    >{{ suspension ? 'تعديل السبب' : 'إيقاف الحساب' }}</Button
                >
                <Button
                    v-if="suspension"
                    type="button"
                    variant="outline"
                    data-test="resume-organization"
                    @click="resume"
                    >رفع الإيقاف</Button
                >
            </div>
        </form>
    </section>
</template>
