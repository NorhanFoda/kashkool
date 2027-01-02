<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { discountMonths } from '@/lib/discounts';
import { formatMoney } from '@/lib/money';
import { create, destroy, edit, index } from '@/routes/admin/plans';
import type { Plan } from '@/types';

defineProps<{
    plans: Plan[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الباقات', href: index() }],
    },
});

function remove(plan: Plan): void {
    if (confirm(`هتحذف باقة "${plan.name}"؟`)) {
        router.delete(destroy.url({ plan: plan.id }), { preserveScroll: true });
    }
}

function limit(value: number | null): string {
    return value === null ? 'من غير حد' : String(value);
}
</script>

<template>
    <Head title="الباقات" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-center justify-between gap-3">
            <Heading
                class="mb-0"
                title="الباقات"
                description="الباقات اللي بتبيعها للمراكز."
            />
            <Button as-child data-test="new-plan">
                <Link :href="create()"
                    ><Plus class="h-4 w-4" /> باقة جديدة</Link
                >
            </Button>
        </div>

        <ul class="flex flex-col gap-3" data-test="plans-list">
            <li
                v-for="plan in plans"
                :key="plan.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-md border p-4"
                data-test="plan"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ plan.name }}</span>
                        <Badge v-if="plan.is_default">افتراضية</Badge>
                        <Badge v-if="!plan.is_active" variant="outline"
                            >متوقفة</Badge
                        >
                    </div>
                    <span class="text-sm text-muted-foreground">
                        {{ formatMoney(plan.price) }} في الشهر · تجربة
                        {{ plan.trial_days }} يوم
                    </span>
                    <span
                        v-if="plan.discount"
                        class="text-sm font-medium text-primary"
                        data-test="plan-discount"
                    >
                        خصم شغّال: {{ formatMoney(plan.discount.price) }}
                        {{ discountMonths(plan.discount.months) }}، لحد
                        {{ plan.discount.ends_at }}
                    </span>
                    <span class="text-sm text-muted-foreground">
                        طلاب: {{ limit(plan.student_limit) }} · مجموعات:
                        {{ limit(plan.group_limit) }}
                    </span>
                </div>
                <div class="flex items-center gap-1">
                    <Button size="icon" variant="ghost" as-child>
                        <Link :href="edit({ plan: plan.id })"
                            ><Pencil class="h-4 w-4"
                        /></Link>
                    </Button>
                    <Button
                        size="icon"
                        variant="ghost"
                        data-test="delete-plan"
                        @click="remove(plan)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
