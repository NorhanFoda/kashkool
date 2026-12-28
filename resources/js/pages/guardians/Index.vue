<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BellOff, BellRing, Phone, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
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
import { destroy, index, optOut } from '@/routes/guardians';
import type { Guardian, Paginated } from '@/types';

const props = defineProps<{
    guardians: Paginated<Guardian>;
    filters: { q: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'أولياء الأمور', href: index() }],
    },
});

const search = ref(props.filters.q);
const viewing = ref<Guardian | null>(null);

function applyFilters(): void {
    router.get(
        index.url(),
        { q: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function toggleOptOut(guardian: Guardian): void {
    router.patch(
        optOut.url(guardian.id),
        { opted_out: !guardian.opted_out },
        { preserveScroll: true },
    );
}

function remove(guardian: Guardian): void {
    const message =
        guardian.students_count > 0
            ? `هتحذف ولي الأمر "${guardian.name}"؟ هيتشال من ${guardian.students_count} طالب، ورسائله المسجلة هتتحذف.`
            : `هتحذف ولي الأمر "${guardian.name}"؟ ورسائله المسجلة هتتحذف.`;

    if (confirm(message)) {
        router.delete(destroy.url(guardian.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="أولياء الأمور" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="أولياء الأمور"
            description="كل ولي أمر وعدد الطلاب المرتبطين بيه"
        />

        <form
            class="flex flex-col gap-2 sm:flex-row"
            @submit.prevent="applyFilters"
        >
            <Input
                v-model="search"
                type="search"
                placeholder="ابحث بالاسم أو الموبايل"
                class="sm:max-w-sm"
            />
            <Button type="submit" variant="secondary">بحث</Button>
        </form>

        <div
            v-if="guardians.data.length === 0"
            class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            مفيش أولياء أمور هنا.
        </div>

        <div v-else class="overflow-x-auto rounded-md border">
            <table class="w-full text-sm" data-test="guardians-table">
                <thead class="bg-muted/50 text-muted-foreground">
                    <tr>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            الاسم
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            الصلة
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            الموبايل
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            عدد الطلاب
                        </th>
                        <th
                            class="px-4 py-3 text-start font-medium whitespace-nowrap"
                        >
                            الطلاب
                        </th>
                        <th class="px-4 py-3">
                            <span class="sr-only">إجراءات</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="guardian in guardians.data" :key="guardian.id">
                        <td class="px-4 py-3 font-medium whitespace-nowrap">
                            {{ guardian.name }}
                            <Badge
                                v-if="guardian.opted_out"
                                variant="destructive"
                                class="ms-1"
                            >
                                أوقف الرسائل
                            </Badge>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ guardian.relation ?? '-' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <a
                                :href="`tel:${guardian.phone}`"
                                dir="ltr"
                                class="inline-flex items-center gap-1"
                            >
                                <Phone class="size-3.5 text-muted-foreground" />
                                {{ guardian.phone }}
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    guardian.students_count > 0
                                        ? 'secondary'
                                        : 'outline'
                                "
                                data-test="guardian-students-count"
                            >
                                {{ guardian.students_count }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span
                                v-if="guardian.students.length === 0"
                                class="text-muted-foreground"
                                >-</span
                            >
                            <span v-else-if="guardian.students.length === 1">
                                {{ guardian.students[0].name }}
                            </span>
                            <Button
                                v-else
                                variant="link"
                                size="sm"
                                class="h-auto p-0"
                                data-test="show-guardian-students"
                                @click="viewing = guardian"
                            >
                                عرض الطلاب
                            </Button>
                        </td>
                        <td class="px-4 py-3 text-end whitespace-nowrap">
                            <Button
                                variant="ghost"
                                size="sm"
                                :aria-label="
                                    guardian.opted_out
                                        ? 'تشغيل الرسائل'
                                        : 'إيقاف الرسائل'
                                "
                                data-test="toggle-opt-out"
                                @click="toggleOptOut(guardian)"
                            >
                                <BellRing v-if="guardian.opted_out" />
                                <BellOff v-else />
                                {{
                                    guardian.opted_out
                                        ? 'تشغيل الرسائل'
                                        : 'إيقاف الرسائل'
                                }}
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                aria-label="حذف ولي الأمر"
                                data-test="delete-guardian"
                                @click="remove(guardian)"
                            >
                                <Trash2 />
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="guardians.meta.last_page > 1"
            class="flex items-center justify-between gap-2 text-sm"
        >
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!guardians.links.prev"
            >
                <Link v-if="guardians.links.prev" :href="guardians.links.prev"
                    >السابق</Link
                >
                <span v-else>السابق</span>
            </Button>
            <span class="text-muted-foreground">
                {{ guardians.meta.current_page }} /
                {{ guardians.meta.last_page }} · {{ guardians.meta.total }} ولي
                أمر
            </span>
            <Button
                as-child
                variant="outline"
                size="sm"
                :disabled="!guardians.links.next"
            >
                <Link v-if="guardians.links.next" :href="guardians.links.next"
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
                    <DialogTitle>طلاب {{ viewing.name }}</DialogTitle>
                    <DialogDescription>
                        {{ viewing.students_count }} طالب مرتبطين بولي الأمر ده.
                    </DialogDescription>
                </DialogHeader>
                <ul class="grid gap-2 text-sm">
                    <li
                        v-for="student in viewing.students"
                        :key="student.id"
                        class="rounded-md border px-3 py-2"
                    >
                        {{ student.name }}
                    </li>
                </ul>
            </DialogContent>
        </Dialog>
    </div>
</template>
