<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';

/** One figure shown as a school notebook: a colored cover, a stapled spine and the white name label. */
defineProps<{
    label: string;
    value: string | number;
    hint?: string;
    color: 'blue' | 'red' | 'green' | 'yellow';
    /** Makes the whole notebook open a page. */
    href?: InertiaLinkProps['href'];
}>();
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        v-bind="href ? { href } : {}"
        class="notebook-cover"
        :class="[`notebook-cover-${color}`, { 'notebook-cover-link': href }]"
    >
        <span class="notebook-label">
            <span class="text-sm">{{ label }}</span>
            <span
                class="text-2xl leading-tight font-bold break-words sm:text-3xl"
                >{{ value }}</span
            >
            <span class="notebook-label-line">{{ hint }}</span>
        </span>
    </component>
</template>
