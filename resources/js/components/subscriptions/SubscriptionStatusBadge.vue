<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { SubscriptionStatus } from '@/types';

defineProps<{
    status: SubscriptionStatus;
    label: string;
}>();

const variants = {
    trial: 'secondary',
    active: 'default',
    expired: 'destructive',
    cancelled: 'outline',
} as const;
</script>

<template>
    <Badge :variant="variants[status]">{{ label }}</Badge>
</template>
