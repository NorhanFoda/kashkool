<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, index, store } from '@/routes/team';
import type { TeamMember } from '@/types';

defineProps<{
    members: TeamMember[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الفريق', href: index() }],
    },
});

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function addAssistant(): void {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}

function remove(member: TeamMember): void {
    if (confirm(`هتحذف المساعد "${member.name}"؟ مش هيقدر يسجّل الدخول تاني.`)) {
        router.delete(destroy.url({ user: member.id }), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="الفريق" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4">
        <Heading
            class="mb-0"
            title="الفريق"
            description="المساعد بيسجّل الحضور والمدفوعات وبيبعت الرسائل الجاهزة، لكن مش بيشوف أرقام الفلوس في الرئيسية ولا التقارير الشهرية ولا الإعدادات."
        />

        <ul class="flex flex-col gap-3" data-test="team-list">
            <li
                v-for="member in members"
                :key="member.id"
                class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-4"
                data-test="team-member"
            >
                <div>
                    <p class="font-medium">{{ member.name }}</p>
                    <p class="text-sm text-muted-foreground" dir="ltr">
                        {{ member.email }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Badge variant="outline">{{ member.role_label }}</Badge>
                    <Button
                        v-if="member.can_remove"
                        size="icon"
                        variant="ghost"
                        data-test="remove-assistant"
                        @click="remove(member)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
            </li>
        </ul>

        <form
            class="grid items-start gap-5 border border-t-4 border-t-primary bg-card p-4 shadow-sm sm:grid-cols-2 sm:p-6 lg:grid-cols-3"
            data-test="assistant-form"
            @submit.prevent="addAssistant"
        >
            <h2 class="col-span-full font-medium">إضافة مساعد</h2>

            <div class="grid gap-2">
                <Label for="name" required>الاسم</Label>
                <Input id="name" v-model="form.name" autocomplete="off" />
                <InputError :message="form.errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="email" required>البريد الإلكتروني</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    dir="ltr"
                    autocomplete="off"
                />
                <InputError :message="form.errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="phone" required>رقم الموبايل</Label>
                <Input
                    id="phone"
                    v-model="form.phone"
                    inputmode="numeric"
                    dir="ltr"
                    autocomplete="off"
                />
                <InputError :message="form.errors.phone" />
            </div>
            <div class="grid gap-2">
                <Label for="password" required>كلمة المرور</Label>
                <Input
                    id="password"
                    v-model="form.password"
                    type="password"
                    dir="ltr"
                    autocomplete="new-password"
                />
                <InputError :message="form.errors.password" />
            </div>
            <div class="grid gap-2">
                <Label for="password_confirmation" required>
                    تأكيد كلمة المرور
                </Label>
                <Input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    dir="ltr"
                    autocomplete="new-password"
                />
            </div>

            <Button
                type="submit"
                class="col-span-full w-full sm:w-fit"
                :disabled="form.processing"
                data-test="add-assistant"
            >
                <Spinner v-if="form.processing" />
                إضافة المساعد
            </Button>
        </form>
    </div>
</template>
