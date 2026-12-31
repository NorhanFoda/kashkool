<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, show } from '@/routes/admin/organizations';
import type { Organization, Paginated } from '@/types';

const props = defineProps<{
    organizations: Paginated<Organization>;
    filters: { q: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المراكز', href: index() }],
    },
});

const search = ref(props.filters.q);

function applyFilters(): void {
    router.get(
        index.url(),
        { q: search.value || undefined },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="المراكز" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="المراكز"
            description="كل المراكز المسجلة على المنصة وأصحابها. للعرض فقط."
        />

        <form
            class="flex flex-col gap-2 sm:flex-row"
            @submit.prevent="applyFilters"
        >
            <Input
                v-model="search"
                type="search"
                placeholder="ابحث باسم المركز أو اسم أو إيميل أو موبايل صاحبه"
                class="sm:max-w-md"
            />
            <Button type="submit" variant="secondary">بحث</Button>
        </form>

        <div
            v-if="organizations.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش مراكز مطابقة.
        </div>

        <ul v-else class="flex flex-col gap-3" data-test="organizations-list">
            <li
                v-for="organization in organizations.data"
                :key="organization.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-md border p-4"
                data-test="organization"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ organization.name }}</span>
                        <Badge variant="outline">{{
                            organization.type_label
                        }}</Badge>
                    </div>
                    <span
                        v-if="organization.owner"
                        class="text-sm text-muted-foreground"
                    >
                        {{ organization.owner.name }} ·
                        <span dir="ltr">{{ organization.owner.email }}</span>
                    </span>
                    <span class="text-sm text-muted-foreground">
                        طلاب: {{ organization.students_count }} · مجموعات:
                        {{ organization.groups_count }} · مساعدين:
                        {{ organization.assistants_count }}
                    </span>
                </div>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="show({ organization: organization.id })"
                        >عرض</Link
                    >
                </Button>
            </li>
        </ul>

        <div
            v-if="organizations.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!organizations.links.prev"
            >
                <Link
                    v-if="organizations.links.prev"
                    :href="organizations.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ organizations.meta.current_page }} /
                {{ organizations.meta.last_page }} ·
                {{ organizations.meta.total }} مركز
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!organizations.links.next"
            >
                <Link
                    v-if="organizations.links.next"
                    :href="organizations.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>
</template>
