<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

const page = usePage();
const access = computed(() => page.props.subscription);
const trial = computed(() => access.value?.trial ?? null);
</script>

<template>
    <div v-if="trial && access" class="p-4 pb-0" data-test="trial-banner">
        <Alert
            class="flex flex-wrap items-center justify-between gap-3 border-amber-600 bg-amber-400 text-amber-950 shadow-md"
        >
            <div class="flex flex-col gap-1">
                <p class="font-medium">
                    حسابك في فترة تجربة<template v-if="trial.plan_name">
                        على باقة {{ trial.plan_name }}</template
                    >
                </p>
                <p data-test="trial-banner-days">
                    مدة التجربة {{ trial.days }} يوم، من
                    {{ trial.starts_at }} إلى {{ trial.ends_at }}، وفاضل
                    {{ trial.days_left }} يوم.
                </p>
                <p
                    v-if="access.deletion_date"
                    class="text-amber-900"
                    data-test="trial-banner-retention"
                >
                    لو ما اشتركتش بعد التجربة، بياناتك بتفضل محفوظة
                    {{ access.retention_months }} شهور من نهايتها، وبعدها (يوم
                    {{ access.deletion_date }}) بتتمسح كلها.
                </p>
            </div>
            <Button
                as-child
                size="sm"
                class="bg-amber-950 text-white hover:bg-amber-900"
            >
                <a
                    :href="access.whatsapp.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    data-test="trial-banner-whatsapp"
                    >اشترك على واتساب</a
                >
            </Button>
        </Alert>
    </div>
</template>
