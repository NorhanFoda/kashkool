export type AdminNotificationType =
    | 'trial_started'
    | 'trial_ended'
    | 'center_deleted';

export type AdminNotification = {
    id: number;
    type: AdminNotificationType;
    type_label: string;
    message: string;
    organization_id: number | null;
    organization_name: string;
    plan_name: string | null;
    owner: { name: string; email: string; phone: string | null } | null;
    /** A wa.me link to the owner with the "your trial ended, subscribe to continue" text prefilled. */
    whatsapp_url: string | null;
    is_read: boolean;
    created_at: string | null;
};
