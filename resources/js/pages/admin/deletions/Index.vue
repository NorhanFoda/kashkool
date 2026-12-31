<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show } from '@/routes/admin/organizations';
import {
    exempt,
    index,
    unexempt,
    warningDays as warningDaysRoute,
} from '@/routes/admin/deletions';
import type { PendingDeletion } from '@/types';

const props = defineProps<{
    centers: PendingDeletion[];
    warningDays: number;
    maxWarningDays: number;
    maxExemptDays: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'قيد المسح', href: index() }],
    },
});

const settingsForm = useForm({ days: props.warningDays });

function saveWarningDays(): void {
    settingsForm.patch(warningDaysRoute.url(), { preserveScroll: true });
}

// The number of days typed for each center's exemption.
const exemptDays = reactive<Record<number, number>>({});

function daysFor(center: PendingDeletion): number {
    return exemptDays[center.id] ?? 30;
}

function exemptCenter(center: PendingDeletion): void {
    router.post(
        exempt.url({ organization: center.id }),
        { days: daysFor(center) },
        { preserveScroll: true },
    );
}

function removeExemption(center: PendingDeletion): void {
    router.delete(unexempt.url({ organization: center.id }), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="قيد المسح" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="المراكز اللي هتتمسح"
            description="المراكز اللي استخدمت التجربة بس وبياناتها قربت تتمسح نهائياً. تقدر تستثني مركز من المسح لمدة تحددها، وتبعت له رسالة واتساب بنقرة."
        />

        <form
            class="grid gap-2 rounded-md border p-3 sm:max-w-md"
            data-test="warning-days-form"
            @submit.prevent="saveWarningDays"
        >
            <Label for="warning-days"
                >أنبّهني قبل المسح بكام يوم (وتظهر هنا المراكز اللي فاضل لها
                الأيام دي أو أقل)</Label
            >
            <div class="flex gap-2">
                <Input
                    id="warning-days"
                    v-model="settingsForm.days"
                    type="number"
                    min="1"
                    :max="maxWarningDays"
                    dir="ltr"
                    class="w-28"
                />
                <Button
                    type="submit"
                    :disabled="settingsForm.processing"
                    data-test="save-warning-days"
                    >حفظ</Button
                >
            </div>
            <InputError :message="settingsForm.errors.days" />
        </form>

        <div
            v-if="centers.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="deletions-empty"
        >
            مفيش مراكز قربت تتمسح.
        </div>

        <ul v-else class="flex flex-col gap-3" data-test="deletions-list">
            <li
                v-for="center in centers"
                :key="center.id"
                class="flex flex-col gap-3 rounded-md border p-4"
                data-test="deletion-center"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="flex flex-col gap-1">
                        <Link
                            :href="show({ organization: center.id })"
                            class="font-medium underline-offset-4 hover:underline"
                            >{{ center.name }}</Link
                        >
                        <span
                            v-if="center.owner"
                            class="text-sm text-muted-foreground"
                        >
                            {{ center.owner.name }} ·
                            <span dir="ltr">{{ center.owner.phone }}</span>
                            <template v-if="center.plan_name">
                                · {{ center.plan_name }}</template
                            >
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge
                            v-if="center.exempt_until"
                            variant="secondary"
                            data-test="exempt-badge"
                            >مستثنى لحد {{ center.exempt_until }}</Badge
                        >
                        <Badge variant="destructive" data-test="deletion-date"
                            >هيتمسح يوم {{ center.deletion_date }} (فاضل
                            {{ center.days_left }} يوم)</Badge
                        >
                    </div>
                </div>

                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-1">
                        <Label :for="`days-${center.id}`"
                            >استثناء من المسح (أيام)</Label
                        >
                        <div class="flex gap-2">
                            <Input
                                :id="`days-${center.id}`"
                                :model-value="daysFor(center)"
                                type="number"
                                min="1"
                                :max="maxExemptDays"
                                dir="ltr"
                                class="w-24"
                                @update:model-value="
                                    exemptDays[center.id] = Number($event)
                                "
                            />
                            <Button
                                size="sm"
                                data-test="exempt-center"
                                @click="exemptCenter(center)"
                                >استثناء</Button
                            >
                        </div>
                    </div>
                    <Button
                        v-if="center.exempt_until"
                        size="sm"
                        variant="outline"
                        data-test="remove-exemption"
                        @click="removeExemption(center)"
                        >إلغاء الاستثناء</Button
                    >
                    <Button
                        v-if="center.whatsapp_warning_url"
                        size="sm"
                        variant="secondary"
                        as-child
                    >
                        <a
                            :href="center.whatsapp_warning_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-test="whatsapp-warning"
                            >واتساب: بياناتك هتتمسح</a
                        >
                    </Button>
                    <Button
                        v-if="center.whatsapp_exempt_url"
                        size="sm"
                        variant="secondary"
                        as-child
                    >
                        <a
                            :href="center.whatsapp_exempt_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-test="whatsapp-exempt"
                            >واتساب: تم استثناؤك</a
                        >
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
