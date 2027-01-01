<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Phone, Plus, Power } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import Heading from '@/components/Heading.vue';
import PlanUsageNotice from '@/components/subscriptions/PlanUsageNotice.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { create, edit, index, status } from '@/routes/students';
import type { Paginated, PlanUsage, Student } from '@/types';

const props = defineProps<{
    students: Paginated<Student>;
    filters: { q: string; status: string };
    usage: PlanUsage;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الطلاب', href: index() }],
    },
});

const search = ref(props.filters.q);
const viewing = ref<Student | null>(null);
const statusFilter = ref(props.filters.status);

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30 sm:w-40';

function applyFilters(): void {
    router.get(
        index.url(),
        { q: search.value || undefined, status: statusFilter.value },
        { preserveState: true, replace: true },
    );
}

function toggleStatus(student: Student): void {
    const message =
        student.status === 'active'
            ? `هتوقف الطالب "${student.name}"؟ بياناته وسجله هيفضلوا محفوظين.`
            : `هتفعّل الطالب "${student.name}"؟`;

    if (confirm(message)) {
        router.patch(
            status.url(student.id),
            {},
            {
                preserveScroll: true,
                onError: (errors) => {
                    if (errors.plan_limit) {
                        toast.error(errors.plan_limit);
                    }
                },
            },
        );
    }
}
</script>

<template>
    <Head title="الطلاب" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                class="mb-0"
                title="الطلاب"
                description="طلابك وأولياء أمورهم ومجموعاتهم"
            />

            <Button as-child>
                <Link :href="create()">
                    <Plus />
                    طالب جديد
                </Link>
            </Button>
        </div>

        <PlanUsageNotice :usage="usage" unit="طالب نشط" />

        <form
            class="flex flex-col gap-2 sm:flex-row"
            @submit.prevent="applyFilters"
        >
            <Input
                v-model="search"
                type="search"
                placeholder="ابحث باسم الطالب أو ولي الأمر أو الموبايل"
                class="sm:max-w-sm"
            />
            <select
                v-model="statusFilter"
                :class="selectClass"
                aria-label="الحالة"
                @change="applyFilters"
            >
                <option value="active">نشط</option>
                <option value="inactive">غير نشط</option>
                <option value="all">الكل</option>
            </select>
            <Button type="submit" variant="secondary">بحث</Button>
        </form>

        <div
            v-if="students.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش طلاب هنا. أضف أول طالب مع ولي أمره.
        </div>

        <div v-else class="overflow-x-auto rounded-md border">
            <table class="w-full text-sm" data-test="students-table">
                <thead class="bg-muted/50 text-muted-foreground">
                    <tr>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            الطالب
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            ولي الأمر الرئيسي
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            الموبايل
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            المجموعات
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            الحالة
                        </th>
                        <th class="px-4 py-3">
                            <span class="sr-only">إجراءات</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr
                        v-for="student in students.data"
                        :key="student.id"
                        :class="{ 'opacity-70': student.status === 'inactive' }"
                    >
                        <td class="px-4 py-3 font-medium whitespace-nowrap">
                            {{ student.name }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <template v-if="student.guardians[0]">
                                {{ student.guardians[0].name }}
                                <span
                                    v-if="student.guardians[0].relation"
                                    class="text-muted-foreground"
                                >
                                    ({{ student.guardians[0].relation }})
                                </span>
                                <Button
                                    v-if="student.guardians.length > 1"
                                    variant="link"
                                    size="sm"
                                    class="ms-1 h-auto p-0"
                                    data-test="show-student-guardians"
                                    @click="viewing = student"
                                >
                                    +{{ student.guardians.length - 1 }} آخرين
                                </Button>
                            </template>
                            <span v-else class="text-muted-foreground">-</span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <a
                                v-if="student.guardians[0]"
                                :href="`tel:${student.guardians[0].phone}`"
                                dir="ltr"
                                class="inline-flex items-center gap-1"
                            >
                                <Phone class="size-3.5 text-muted-foreground" />
                                {{ student.guardians[0].phone }}
                            </a>
                            <span v-else class="text-muted-foreground">-</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge
                                    v-for="group in student.groups"
                                    :key="group.id"
                                    variant="secondary"
                                >
                                    {{ group.name }}
                                </Badge>
                                <span
                                    v-if="!student.groups.length"
                                    class="text-muted-foreground"
                                    >-</span
                                >
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <Badge
                                :variant="
                                    student.status === 'active'
                                        ? 'secondary'
                                        : 'outline'
                                "
                            >
                                {{ student.status_label }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 text-end whitespace-nowrap">
                            <Button
                                as-child
                                variant="ghost"
                                size="sm"
                                aria-label="تعديل الطالب"
                            >
                                <Link :href="edit(student.id)">
                                    <Pencil />
                                </Link>
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                :aria-label="
                                    student.status === 'active'
                                        ? 'إيقاف الطالب'
                                        : 'تفعيل الطالب'
                                "
                                data-test="toggle-student-status"
                                @click="toggleStatus(student)"
                            >
                                <Power />
                                {{
                                    student.status === 'active'
                                        ? 'إيقاف'
                                        : 'تفعيل'
                                }}
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="students.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!students.links.prev"
            >
                <Link v-if="students.links.prev" :href="students.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ students.meta.current_page }} /
                {{ students.meta.last_page }} · {{ students.meta.total }} طالب
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!students.links.next"
            >
                <Link v-if="students.links.next" :href="students.links.next"
                    >التالي</Link
                >
                <span v-else>التالي</span>
            </Button>
        </div>

        <Dialog
            :open="viewing !== null"
            @update:open="
                (open) => {
                    if (!open) viewing = null;
                }
            "
        >
            <DialogContent v-if="viewing">
                <DialogHeader>
                    <DialogTitle>أولياء أمر {{ viewing.name }}</DialogTitle>
                    <DialogDescription>
                        {{ viewing.guardians.length }} أولياء أمور مسجلين
                        للطالب.
                    </DialogDescription>
                </DialogHeader>
                <ul class="grid gap-2 text-sm">
                    <li
                        v-for="guardian in viewing.guardians"
                        :key="guardian.id"
                        class="flex items-center justify-between gap-2 rounded-md border px-3 py-2"
                    >
                        <span>
                            {{ guardian.name }}
                            <span
                                v-if="guardian.relation"
                                class="text-muted-foreground"
                            >
                                ({{ guardian.relation }})
                            </span>
                            <Badge
                                v-if="guardian.is_primary"
                                variant="outline"
                                class="ms-1"
                            >
                                رئيسي
                            </Badge>
                        </span>
                        <a :href="`tel:${guardian.phone}`" dir="ltr">
                            {{ guardian.phone }}
                        </a>
                    </li>
                </ul>
            </DialogContent>
        </Dialog>
    </div>
</template>
