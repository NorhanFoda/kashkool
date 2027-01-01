<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import type { PlanUsage } from '@/types';

defineProps<{
    usage: PlanUsage;
    /** What is counted, for example "طالب نشط". */
    unit: string;
}>();

// An unlimited plan shows nothing; a full one shows the alert with the WhatsApp link.
const page = usePage();
const whatsappUrl = computed(() => page.props.subscription?.whatsapp.url);
</script>

<template>
    <Alert
        v-if="usage.reached"
        class="flex flex-wrap items-center justify-between gap-3 border-amber-600 bg-amber-400 text-amber-950"
        data-test="plan-limit-reached"
    >
        <p class="font-medium">
            وصلت للحد الأقصى في باقة {{ usage.plan_name }}: {{ usage.used }} من
            {{ usage.limit }} {{ unit }}.
        </p>
        <Button
            v-if="whatsappUrl"
            as-child
            size="sm"
            class="bg-amber-950 text-white hover:bg-amber-900"
        >
            <a :href="whatsappUrl" target="_blank" rel="noopener noreferrer"
                >كبّر باقتك على واتساب</a
            >
        </Button>
    </Alert>
    <p
        v-else-if="usage.limit !== null"
        class="text-sm text-muted-foreground"
        data-test="plan-usage"
    >
        {{ usage.used }} من {{ usage.limit }} {{ unit }} في باقة
        {{ usage.plan_name }}
    </p>
</template>
