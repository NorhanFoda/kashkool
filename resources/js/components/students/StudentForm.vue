<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { Plus, Search, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import RequiredMark from '@/components/RequiredMark.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { search as searchGuardians } from '@/routes/guardians';
import { index } from '@/routes/students';
import type { GroupOption, Student } from '@/types';

type GuardianRow = {
    // A stable key, so typing in a row never re-creates it.
    key: number;
    name: string;
    phone: string;
    relation: string;
    // A guardian that is already registered: the phone identifies them, so it cannot be edited here.
    existing: boolean;
};

type FoundGuardian = {
    id: number;
    name: string;
    phone: string;
    relation: string | null;
};

const props = defineProps<{
    formProps: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    submitLabel: string;
    student?: Student;
    groups?: GroupOption[];
}>();

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const relationSuggestions = [
    'الأب',
    'الأم',
    'الأخ',
    'الأخت',
    'الجد',
    'الجدة',
    'العم',
    'الخال',
];

const MAX_GUARDIANS = 5;

let nextKey = 0;

const guardians = ref<GuardianRow[]>(
    (props.student?.guardians ?? []).map((guardian) => ({
        key: nextKey++,
        name: guardian.name,
        phone: guardian.phone,
        relation: guardian.relation ?? '',
        existing: true,
    })),
);

const primary = ref<number>(
    Math.max(
        0,
        props.student?.guardians.findIndex((guardian) => guardian.is_primary) ??
            0,
    ),
);

const groupId = ref<number | ''>('');

const selectedGroup = computed(() =>
    props.groups?.find((group) => group.value === groupId.value),
);

const canAddGuardian = computed(() => guardians.value.length < MAX_GUARDIANS);

// ---- guardian search

const query = ref('');
const results = ref<FoundGuardian[]>([]);
const searching = ref(false);
const searched = ref(false);

let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;

const visibleResults = computed(() =>
    results.value.filter(
        (found) => !guardians.value.some((row) => row.phone === found.phone),
    ),
);

watch(query, (term) => {
    clearTimeout(timer);
    controller?.abort();
    searched.value = false;

    if (term.trim().length < 2) {
        results.value = [];
        searching.value = false;

        return;
    }

    searching.value = true;
    timer = setTimeout(() => runSearch(term.trim()), 250);
});

async function runSearch(term: string): Promise<void> {
    controller = new AbortController();

    try {
        const response = await fetch(
            searchGuardians.url({ query: { q: term } }),
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            },
        );

        results.value = response.ok
            ? ((await response.json()) as { data: FoundGuardian[] }).data
            : [];
        searched.value = true;
        searching.value = false;
    } catch (error) {
        // An aborted request means a newer search replaced this one.
        if (!(error instanceof DOMException && error.name === 'AbortError')) {
            results.value = [];
            searching.value = false;
        }
    }
}

onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});

function resetSearch(): void {
    query.value = '';
    results.value = [];
    searched.value = false;
}

function pickGuardian(found: FoundGuardian): void {
    if (!canAddGuardian.value) {
        return;
    }

    guardians.value.push({
        key: nextKey++,
        name: found.name,
        phone: found.phone,
        relation: found.relation ?? '',
        existing: true,
    });
    resetSearch();
}

// The + button: a new guardian, prefilled with whatever was typed in the search box.
function addNewGuardian(): void {
    if (!canAddGuardian.value) {
        return;
    }

    const typed = query.value.trim();
    const isPhone = /^[+\d\s-]+$/.test(typed) && typed !== '';

    guardians.value.push({
        key: nextKey++,
        name: isPhone ? '' : typed,
        phone: isPhone ? typed : '',
        relation: '',
        existing: false,
    });
    resetSearch();
}

function removeGuardian(position: number): void {
    guardians.value.splice(position, 1);

    if (primary.value === position) {
        primary.value = 0;
    } else if (primary.value > position) {
        primary.value -= 1;
    }
}
</script>

<template>
    <Form
        v-bind="formProps"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-2">
            <Label for="name" required>اسم الطالب</Label>
            <Input
                id="name"
                name="name"
                type="text"
                required
                v-focus
                :default-value="student?.name"
                placeholder="الاسم بالكامل"
            />
            <InputError :message="errors.name" />
        </div>

        <fieldset class="grid gap-3">
            <legend class="mb-1 text-sm leading-none font-medium">
                أولياء الأمور <RequiredMark />
            </legend>

            <datalist id="relations">
                <option
                    v-for="relation in relationSuggestions"
                    :key="relation"
                    :value="relation"
                />
            </datalist>

            <div class="flex gap-2">
                <div class="relative flex-1">
                    <Search
                        class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="query"
                        type="search"
                        class="ps-9"
                        placeholder="ابحث عن ولي أمر موجود بالاسم أو الموبايل"
                        :disabled="!canAddGuardian"
                        autocomplete="off"
                        data-test="guardian-search"
                        @keydown.enter.prevent
                    />

                    <div
                        v-if="query.trim().length >= 2"
                        class="absolute inset-x-0 top-full z-20 mt-1 overflow-hidden rounded-md border bg-popover text-sm shadow-md"
                        data-test="guardian-results"
                    >
                        <p
                            v-if="searching"
                            class="flex items-center gap-2 p-3 text-muted-foreground"
                        >
                            <Spinner />
                            جاري البحث...
                        </p>
                        <ul v-else-if="visibleResults.length" class="divide-y">
                            <li v-for="found in visibleResults" :key="found.id">
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between gap-2 px-3 py-2 text-start hover:bg-accent"
                                    @click="pickGuardian(found)"
                                >
                                    <span>
                                        {{ found.name }}
                                        <span
                                            v-if="found.relation"
                                            class="text-muted-foreground"
                                        >
                                            ({{ found.relation }})
                                        </span>
                                    </span>
                                    <span dir="ltr">{{ found.phone }}</span>
                                </button>
                            </li>
                        </ul>
                        <p
                            v-else-if="searched"
                            class="p-3 text-muted-foreground"
                        >
                            مفيش نتايج. دوس + لإضافة ولي أمر جديد.
                        </p>
                    </div>
                </div>

                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :disabled="!canAddGuardian"
                    aria-label="إضافة ولي أمر جديد"
                    data-test="add-new-guardian"
                    @click="addNewGuardian"
                >
                    <Plus />
                </Button>
            </div>

            <p
                v-if="guardians.length === 0"
                class="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground"
            >
                ابحث عن ولي أمر مسجل، أو دوس + لإضافة ولي أمر جديد.
            </p>

            <div
                v-for="(guardian, position) in guardians"
                :key="guardian.key"
                class="grid gap-3 rounded-md border p-3"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <label
                            class="flex items-center gap-2 text-sm"
                            :for="`primary-${position}`"
                        >
                            <input
                                :id="`primary-${position}`"
                                v-model="primary"
                                type="radio"
                                name="primary_guardian"
                                :value="position"
                                class="size-4"
                            />
                            ولي الأمر الأساسي
                        </label>
                        <Badge v-if="guardian.existing" variant="secondary">
                            مسجل
                        </Badge>
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="حذف ولي الأمر"
                        @click="removeGuardian(position)"
                    >
                        <Trash2 />
                    </Button>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="grid gap-1.5">
                        <Label :for="`guardian-name-${position}`" required
                            >الاسم</Label
                        >
                        <Input
                            :id="`guardian-name-${position}`"
                            v-model="guardian.name"
                            :name="`guardians[${position}][name]`"
                            type="text"
                            required
                        />
                        <InputError
                            :message="errors[`guardians.${position}.name`]"
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label :for="`guardian-phone-${position}`" required
                            >رقم الموبايل</Label
                        >
                        <Input
                            :id="`guardian-phone-${position}`"
                            v-model="guardian.phone"
                            :name="`guardians[${position}][phone]`"
                            type="tel"
                            inputmode="tel"
                            required
                            :readonly="guardian.existing"
                            dir="ltr"
                            class="text-start"
                            placeholder="01012345678"
                        />
                        <InputError
                            :message="errors[`guardians.${position}.phone`]"
                        />
                    </div>

                    <div class="grid gap-1.5">
                        <Label :for="`guardian-relation-${position}`"
                            >الصلة</Label
                        >
                        <Input
                            :id="`guardian-relation-${position}`"
                            v-model="guardian.relation"
                            :name="`guardians[${position}][relation]`"
                            type="text"
                            list="relations"
                            :readonly="guardian.existing"
                            placeholder="مثال: الأب"
                        />
                        <InputError
                            :message="errors[`guardians.${position}.relation`]"
                        />
                    </div>
                </div>
            </div>

            <InputError :message="errors.guardians" />
            <InputError :message="errors.primary_guardian" />

            <div
                v-if="errors.guardian_name_conflict"
                class="grid gap-3 rounded-md border border-destructive p-3 text-sm"
                role="alert"
            >
                <p>{{ errors.guardian_name_conflict }}</p>
                <p class="text-muted-foreground">
                    لو ده نفس الشخص اختار إزاي نكمل، ولو لأ صحح الرقم.
                </p>
                <label class="flex items-start gap-2">
                    <input
                        type="radio"
                        name="guardian_name_conflict"
                        value="keep"
                        class="mt-1 size-4"
                    />
                    <span>
                        ده نفس الشخص، استخدم السجل الموجود واحتفظ بالاسم المسجل.
                    </span>
                </label>
                <label class="flex items-start gap-2">
                    <input
                        type="radio"
                        name="guardian_name_conflict"
                        value="rename"
                        class="mt-1 size-4"
                    />
                    <span>
                        ده نفس الشخص، استخدم السجل الموجود وغيّر اسمه للاسم الجديد
                        (هيتغير عند كل أبنائه).
                    </span>
                </label>
            </div>
        </fieldset>

        <fieldset v-if="groups" class="grid gap-3">
            <legend class="mb-1 text-sm leading-none font-medium">
                الاشتراك في مجموعة
            </legend>

            <div class="grid gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="group_id">المجموعة</Label>
                    <select
                        id="group_id"
                        v-model="groupId"
                        name="group_id"
                        :class="selectClass"
                    >
                        <option value="">من غير مجموعة دلوقتي</option>
                        <option
                            v-for="group in groups"
                            :key="group.value"
                            :value="group.value"
                        >
                            {{ group.label }}
                        </option>
                    </select>
                    <InputError :message="errors.group_id" />
                </div>

                <div v-if="selectedGroup" class="grid gap-2">
                    <Label for="custom_fee">سعر خاص (جنيه) - اختياري</Label>
                    <Input
                        id="custom_fee"
                        name="custom_fee"
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="0.01"
                        dir="ltr"
                        class="text-start"
                    />
                    <InputError :message="errors.custom_fee" />
                    <p class="text-sm text-muted-foreground">
                        سيبه فاضي لسعر المجموعة ({{
                            selectedGroup.fee_amount
                        }}
                        جنيه · {{ selectedGroup.fee_type_label }}). اكتب 0 لو
                        الطالب معفي.
                    </p>
                </div>
            </div>
        </fieldset>

        <div v-else-if="student?.groups.length" class="grid gap-2">
            <p class="text-sm font-medium">المجموعات الحالية</p>
            <div class="flex flex-wrap gap-2">
                <Badge
                    v-for="group in student.groups"
                    :key="group.id"
                    variant="secondary"
                >
                    {{ group.name }}
                </Badge>
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="notes">ملاحظات</Label>
            <textarea
                id="notes"
                name="notes"
                rows="3"
                :class="[selectClass, 'h-auto py-2']"
                :value="student?.notes ?? ''"
            />
            <InputError :message="errors.notes" />
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-start">
            <Button as-child variant="ghost">
                <Link :href="index()">إلغاء</Link>
            </Button>
            <Button
                type="submit"
                :disabled="processing"
                data-test="save-student-button"
            >
                <Spinner v-if="processing" />
                {{ submitLabel }}
            </Button>
        </div>
    </Form>
</template>
