<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- Three students side by side, drawn from the letter sheen in the middle of the name. -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 64 64"
        :class="className"
        v-bind="$attrs"
    >
        <path
            d="M54 33v8a11 11 0 0 1-22 0v-8 8a11 11 0 0 1-22 0v-8"
            fill="none"
            stroke="currentColor"
            stroke-width="9"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <circle cx="54" cy="18" r="6" fill="#c4262e" />
        <circle cx="32" cy="11" r="6" fill="#f0a81c" />
        <circle cx="10" cy="18" r="6" fill="#0f7f4f" />
    </svg>
</template>
