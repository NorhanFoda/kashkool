<script setup lang="ts">
/** A ruled notebook page with the red margin. Every direct child row is one or more rules high. */
defineProps<{
    title?: string;
    hint?: string;
}>();
</script>

<template>
    <section class="notebook-page">
        <header v-if="title" class="notebook-row">
            <h3 class="font-script text-2xl text-primary">{{ title }}</h3>
            <span v-if="hint" class="truncate text-sm text-muted-foreground">{{
                hint
            }}</span>
        </header>
        <slot />
    </section>
</template>
