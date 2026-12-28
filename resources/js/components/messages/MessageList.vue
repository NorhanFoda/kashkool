<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { update } from '@/routes/messages';
import {
    destroy as resetBody,
    update as updateBody,
} from '@/routes/messages/body';
import type { MessageStatus, SessionMessage } from '@/types';

defineProps<{
    messages: SessionMessage[];
    showSession?: boolean;
}>();

const badgeVariants: Record<
    MessageStatus,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    prepared: 'outline',
    opened: 'secondary',
    sent_marked: 'default',
    failed: 'destructive',
    skipped: 'secondary',
};

const textareaClass =
    'min-h-40 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const reload = {
    preserveScroll: true,
    preserveState: true,
    only: ['messages'],
};

function setStatus(
    message: SessionMessage,
    status: 'opened' | 'sent_marked',
): void {
    router.patch(update.url({ message: message.id }), { status }, reload);
}

// The link opens WhatsApp in a new tab; the same tap stores that it was opened.
function openWhatsapp(message: SessionMessage): void {
    if (message.status === 'prepared') {
        setStatus(message, 'opened');
    }
}

function reset(message: SessionMessage): void {
    router.delete(resetBody.url({ message: message.id }), reload);
}

const editing = ref<SessionMessage | null>(null);
const draft = ref('');
const draftError = ref<string | null>(null);
const saving = ref(false);

function startEdit(message: SessionMessage): void {
    editing.value = message;
    draft.value = message.body;
    draftError.value = null;
}

function saveEdit(): void {
    if (editing.value === null) {
        return;
    }

    router.patch(
        updateBody.url({ message: editing.value.id }),
        { body: draft.value },
        {
            ...reload,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
            onError: (errors) => (draftError.value = errors.body ?? null),
            onSuccess: () => (editing.value = null),
        },
    );
}
</script>

<template>
    <div
        v-if="messages.length === 0"
        class="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground"
    >
        <slot name="empty">مفيش رسائل.</slot>
    </div>

    <div v-else class="flex flex-col gap-3" data-test="messages-list">
        <article
            v-for="message in messages"
            :key="message.id"
            class="flex flex-col gap-3 rounded-md border p-4"
            data-test="message-row"
        >
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p class="font-medium">{{ message.student_name }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ message.guardian_name }}
                        <span v-if="message.guardian_relation">
                            ({{ message.guardian_relation }})
                        </span>
                        ·
                        <span dir="ltr" data-test="message-phone">{{
                            message.guardian_phone
                        }}</span>
                    </p>
                    <p
                        v-if="message.created_at"
                        class="text-xs text-muted-foreground"
                        dir="ltr"
                        data-test="message-time"
                    >
                        {{ message.created_at }}
                    </p>
                    <p
                        v-if="showSession && message.session"
                        class="text-xs text-muted-foreground"
                    >
                        {{ message.session.group_name }} ·
                        {{ message.session.date }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Badge variant="outline">{{ message.type_label }}</Badge>
                    <Badge :variant="badgeVariants[message.status]">
                        {{ message.status_label }}
                    </Badge>
                </div>
            </div>

            <p
                class="rounded-md bg-muted/50 p-3 text-sm whitespace-pre-line"
                data-test="message-body"
            >
                {{ message.body }}
            </p>
            <p
                v-if="message.body_edited"
                class="-mt-1 text-xs text-muted-foreground"
                data-test="body-edited"
            >
                نص معدّل لولي الأمر ده بس
            </p>

            <p
                v-if="message.status === 'skipped'"
                class="text-sm text-muted-foreground"
            >
                ولي الأمر طلب إيقاف الرسائل
            </p>
            <div
                v-else-if="message.status !== 'sent_marked'"
                class="flex flex-wrap gap-2"
            >
                <Button
                    v-if="message.can_edit_body"
                    size="sm"
                    variant="secondary"
                    data-test="edit-body"
                    @click="startEdit(message)"
                >
                    تعديل
                </Button>
                <Button
                    v-if="message.can_reset_body"
                    size="sm"
                    variant="ghost"
                    data-test="reset-body"
                    @click="reset(message)"
                >
                    رجوع للنص العادي
                </Button>
                <Button as-child size="sm">
                    <a
                        :href="message.whatsapp_url ?? '#'"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-test="open-whatsapp"
                        @click="openWhatsapp(message)"
                    >
                        فتح واتساب
                    </a>
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    data-test="mark-sent"
                    @click="setStatus(message, 'sent_marked')"
                >
                    تم الإرسال
                </Button>
            </div>
        </article>
    </div>

    <Dialog
        :open="editing !== null"
        @update:open="(open: boolean) => !open && (editing = null)"
    >
        <DialogContent v-if="editing" class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    تعديل رسالة {{ editing.guardian_name }}
                </DialogTitle>
                <DialogDescription>
                    التعديل ده للرسالة دي بس ومش هيغيّر نص المركز. تحديث الرسائل
                    ما بيمسحش النص المعدّل، وتقدري ترجعي للنص العادي في أي وقت.
                </DialogDescription>
            </DialogHeader>

            <textarea
                v-model="draft"
                :class="textareaClass"
                maxlength="1000"
                data-test="body-input"
            />
            <p v-if="draftError" class="text-sm text-destructive">
                {{ draftError }}
            </p>

            <DialogFooter class="gap-2">
                <Button variant="ghost" @click="editing = null">إلغاء</Button>
                <Button
                    :disabled="saving || draft.trim() === ''"
                    data-test="save-body"
                    @click="saveEdit"
                >
                    حفظ
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
