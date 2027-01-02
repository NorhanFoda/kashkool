export type MessageStatus =
    | 'prepared'
    | 'opened'
    | 'sent_marked'
    | 'failed'
    | 'skipped';

export type SessionMessage = {
    id: number;
    type:
        | 'absence'
        | 'lateness'
        | 'payment_reminder'
        | 'grade'
        | 'session_change'
        | 'group_change'
        | 'monthly_report';
    type_label: string;
    status: MessageStatus;
    status_label: string;
    student_name: string | null;
    guardian_name: string;
    guardian_relation: string | null;
    guardian_phone: string;
    created_at: string | null;
    body: string;
    body_edited: boolean;
    can_edit_body: boolean;
    can_reset_body: boolean;
    session?: { id: number; group_name: string; date: string } | null;
    whatsapp_url: string | null;
};

export type NotificationSettings = {
    absence: boolean;
    lateness: boolean;
};

export type MessagePlaceholder = {
    key: string;
    label: string;
    sample: string;
};

export type PaymentReminderSettings = {
    enabled: boolean;
    before_days: number;
    after_days: number;
    template: string;
    default_template: string;
    placeholders: MessagePlaceholder[];
};

/** The messages about a changed session or group: one switch and a text per piece of news. */
export type ChangeMessageSettings = {
    type: 'session_change' | 'group_change';
    enabled: boolean;
    texts: {
        key: string;
        label: string;
        template: string;
        default_template: string;
        placeholders: MessagePlaceholder[];
    }[];
};

export type MessageTemplates = {
    templates: { absence: string; lateness: string };
    defaults: { absence: string; lateness: string };
    placeholders: MessagePlaceholder[];
};
