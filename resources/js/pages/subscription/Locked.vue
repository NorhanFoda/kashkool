<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';
import type { CenterAccess } from '@/types';

const props = defineProps<{
    access: CenterAccess;
}>();

const plan = computed(() =>
    props.access.plan_name ? ` على باقة ${props.access.plan_name}` : '',
);

const title = computed(() => {
    switch (props.access.reason) {
        case 'suspended':
            return 'حسابك موقوف';
        case 'trial_ended':
            return 'انتهت فترة التجربة';
        case 'subscription_ended':
            return 'انتهى اشتراكك';
        default:
            return 'مفيش اشتراك شغّال على حسابك';
    }
});

const message = computed(() => {
    switch (props.access.reason) {
        case 'suspended':
            return 'تم إيقاف حساب المركز من إدارة المنصة.';
        case 'trial_ended':
            return `انتهت فترة التجربة${plan.value}. اشترك علشان ترجع تستخدم المركز.`;
        case 'subscription_ended':
            return `انتهى الشهر المدفوع${plan.value}. جدّد اشتراكك علشان ترجع تستخدم المركز.`;
        default:
            return 'تواصل معانا علشان نفعّل لك اشتراك.';
    }
});

function handleLogout(): void {
    router.flushAll();
}
</script>

<template>
    <Head :title="title" />

    <div
        class="flex min-h-svh flex-col items-center justify-center bg-background p-6"
        data-test="locked-screen"
    >
        <div class="flex w-full max-w-md flex-col gap-6">
            <div class="flex flex-col items-center gap-3 text-center">
                <AppLogoIcon
                    class="size-9 fill-current text-[var(--foreground)] dark:text-white"
                />
                <h1 class="text-xl font-medium" data-test="locked-title">
                    {{ title }}
                </h1>
                <p class="text-sm text-muted-foreground">{{ message }}</p>
            </div>

            <div
                v-if="access.suspension?.reason || access.suspension?.contact"
                class="flex flex-col gap-2 rounded-md border p-4 text-sm"
                data-test="locked-suspension"
            >
                <p v-if="access.suspension?.reason">
                    <span class="font-medium">السبب:</span>
                    {{ access.suspension.reason }}
                </p>
                <p v-if="access.suspension?.contact">
                    <span class="font-medium">للتواصل:</span>
                    {{ access.suspension.contact }}
                </p>
            </div>

            <p
                v-if="access.deletion_date"
                class="rounded-md border border-destructive/40 p-4 text-sm"
                data-test="locked-deletion"
            >
                بيانات المركز محفوظة لحد يوم
                <span class="font-medium">{{ access.deletion_date }}</span>
                ({{ access.retention_months }} شهور من نهاية التجربة). لو ما
                اشتركتش قبل كده هتتمسح كلها ومش هنقدر نرجعها.
            </p>

            <div class="flex flex-col items-center gap-2">
                <Button as-child class="w-full" size="lg">
                    <a
                        :href="access.whatsapp.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-test="locked-whatsapp"
                        >اشترك على واتساب</a
                    >
                </Button>
                <p class="text-sm text-muted-foreground">
                    رقم الاشتراك:
                    <span dir="ltr" data-test="locked-number">{{
                        access.whatsapp.number
                    }}</span>
                </p>
            </div>

            <div class="text-center">
                <Button as-child variant="ghost" size="sm">
                    <Link
                        :href="logout()"
                        as="button"
                        data-test="logout-button"
                        @click="handleLogout"
                        >تسجيل الخروج</Link
                    >
                </Button>
            </div>
        </div>
    </div>
</template>
