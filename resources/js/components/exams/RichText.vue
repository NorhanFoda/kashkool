<script setup lang="ts">
// Shows rich text of an exam question. The html was cleaned on the server before it was stored
// (SanitizeRichText keeps only bold, italic, underline and lists, without attributes), so nothing
// else can reach this element.
defineProps<{
    html: string;
}>();
</script>

<template>
    <!-- eslint-disable-next-line vue/no-v-html -->
    <div class="rich-text" v-html="html" />
</template>

<style>
.rich-text p {
    margin: 0 0 0.25rem;
}

.rich-text ul {
    list-style: disc;
    padding-inline-start: 1.5rem;
}

.rich-text ol {
    list-style: decimal;
    padding-inline-start: 1.5rem;
}

.rich-text u {
    text-decoration: underline;
}
</style>
