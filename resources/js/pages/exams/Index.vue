<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/exams';
import type { Exam, GroupOption, Paginated } from '@/types';

const props = defineProps<{
    exams: Paginated<Exam>;
    groups: GroupOption[];
    filters: { group_id: number | null };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الامتحانات', href: index() }],
    },
});

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30 sm:w-64';

function changeGroup(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;

    router.get(
        index({ query: { group_id: value === '' ? undefined : value } }),
    );
}
</script>

<template>
    <Head title="الامتحانات" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <Heading
                class="mb-0"
                title="الامتحانات"
                description="الامتحانات ودرجات الطلاب، وكل ولي أمر بيوصله درجة ابنه بس."
            />
            <Button as-child>
                <Link
                    :href="
                        create({
                            query: {
                                group_id: props.filters.group_id ?? undefined,
                            },
                        })
                    "
                    data-test="new-exam"
                >
                    <Plus class="size-4" />
                    امتحان جديد
                </Link>
            </Button>
        </div>

        <select
            :value="filters.group_id ?? ''"
            :class="selectClass"
            data-test="filter-group"
            @change="changeGroup"
        >
            <option value="">كل المجموعات</option>
            <option
                v-for="group in groups"
                :key="group.value"
                :value="group.value"
            >
                {{ group.label }}
            </option>
        </select>

        <p
            v-if="exams.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
            data-test="exams-empty"
        >
            لسه مفيش امتحانات.
        </p>

        <div v-else class="flex flex-col gap-3" data-test="exams-list">
            <Link
                v-for="exam in exams.data"
                :key="exam.id"
                :href="show(exam.id)"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4 hover:bg-muted/50"
                data-test="exam-row"
            >
                <div>
                    <p class="font-medium">{{ exam.title }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ exam.group_name }} · {{ exam.date }} · من
                        {{ exam.max_score }}
                    </p>
                </div>
                <Badge variant="secondary">
                    {{ exam.graded_count }} درجة متسجلة
                </Badge>
            </Link>
        </div>

        <div
            v-if="exams.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!exams.links.prev"
            >
                <Link v-if="exams.links.prev" :href="exams.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ exams.meta.current_page }} / {{ exams.meta.last_page }} ·
                {{ exams.meta.total }} امتحان
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!exams.links.next"
            >
                <Link v-if="exams.links.next" :href="exams.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>
    </div>
</template>
