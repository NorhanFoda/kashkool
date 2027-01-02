<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { discountMonths } from '@/lib/discounts';
import { formatMoney } from '@/lib/money';
import { create, edit, index, status } from '@/routes/admin/discounts';
import type { Discount } from '@/types';

defineProps<{
    discounts: Discount[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الخصومات', href: index() }],
    },
});

function toggle(discount: Discount): void {
    router.patch(
        status.url({ discount: discount.id }),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="الخصومات" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                class="mb-0"
                title="الخصومات"
                description="سعر أقل على باقة لمدة محددة، للمراكز الجديدة بس."
            />
            <Button as-child data-test="new-discount">
                <Link :href="create()"><Plus class="h-4 w-4" /> خصم جديد</Link>
            </Button>
        </div>

        <p
            v-if="discounts.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش خصومات لسه.
        </p>
        <ul v-else class="flex flex-col gap-3" data-test="discounts-list">
            <li
                v-for="discount in discounts"
                :key="discount.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-md border bg-card p-4"
                data-test="discount"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{
                            discount.plan_name
                        }}</span>
                        <Badge
                            :variant="
                                discount.status === 'running'
                                    ? 'default'
                                    : 'outline'
                            "
                            >{{ discount.status_label }}</Badge
                        >
                    </div>
                    <span class="text-sm">
                        {{ formatMoney(discount.price) }} بدل
                        <s class="text-muted-foreground">{{
                            formatMoney(discount.plan_price)
                        }}</s>
                        {{ discountMonths(discount.months) }}
                    </span>
                    <span class="text-sm text-muted-foreground">
                        من {{ discount.starts_at }} لحد {{ discount.ends_at }}
                    </span>
                </div>
                <div class="flex items-center gap-1">
                    <Button
                        v-if="discount.status !== 'ended'"
                        size="sm"
                        variant="outline"
                        data-test="toggle-discount"
                        @click="toggle(discount)"
                        >{{ discount.is_active ? 'إيقاف' : 'تفعيل' }}</Button
                    >
                    <Button size="icon" variant="ghost" as-child>
                        <Link
                            :href="edit({ discount: discount.id })"
                            :aria-label="`تعديل خصم ${discount.plan_name}`"
                            ><Pencil class="h-4 w-4"
                        /></Link>
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
