<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'نسيت كلمة المرور',
        description: 'اكتب بريدك الإلكتروني وهنبعت لك رابط تغيير كلمة المرور',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="نسيت كلمة المرور" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <div class="space-y-6">
        <Form v-bind="email.form()" v-slot="{ errors, processing }">
            <div class="grid gap-2">
                <Label for="email" required>البريد الإلكتروني</Label>
                <Input
                    id="email"
                    type="email"
                    dir="ltr"
                    class="text-start"
                    name="email"
                    autocomplete="off"
                    v-focus
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="my-6 flex items-center justify-start">
                <Button
                    class="w-full"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    ابعت رابط تغيير كلمة المرور
                </Button>
            </div>
        </Form>

        <div class="text-center text-sm text-muted-foreground">
            <span>أو ارجع لصفحة </span>
            <TextLink :href="login()">تسجيل الدخول</TextLink>
        </div>
    </div>
</template>
