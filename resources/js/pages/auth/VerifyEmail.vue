<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'تأكيد البريد الإلكتروني',
        description: 'افتح الرابط اللي بعتناه على بريدك الإلكتروني علشان تأكده.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="تأكيد البريد الإلكتروني" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        بعتنا رابط تأكيد جديد على البريد اللي سجلت بيه.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            ابعت الرابط تاني
        </Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            تسجيل الخروج
        </TextLink>
    </Form>
</template>
