import type { RunningDiscount } from './discounts';

export type SubscriptionStatus = 'trial' | 'active' | 'expired' | 'cancelled';

export type Subscription = {
    id: number;
    plan_name: string | null;
    organization?: { id: number; name: string };
    status: SubscriptionStatus;
    status_label: string;
    is_trial: boolean;
    price: number;
    discount_ends_at: string | null;
    starts_at: string;
    ends_at: string;
};

export type PlanOption = {
    value: number;
    label: string;
    is_default: boolean;
    price: number;
    discount: RunningDiscount | null;
};

export type CenterLockReason =
    | 'suspended'
    | 'trial_ended'
    | 'subscription_ended'
    | 'no_subscription';

export type CenterTrial = {
    plan_name: string | null;
    starts_at: string;
    ends_at: string;
    days: number;
    days_left: number;
};

/** Where the logged-in center stands: its trial, or why it is locked. Shared with every page. */
export type CenterAccess = {
    locked: boolean;
    reason: CenterLockReason | null;
    plan_name: string | null;
    trial: CenterTrial | null;
    suspension: { reason: string | null; contact: string | null } | null;
    deletion_date: string | null;
    retention_months: number;
    whatsapp: { number: string; url: string };
};

/** How much of one plan limit the center uses; an empty limit means unlimited. */
export type PlanUsage = {
    plan_name: string | null;
    used: number;
    limit: number | null;
    reached: boolean;
};
