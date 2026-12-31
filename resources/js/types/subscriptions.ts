export type SubscriptionStatus = 'trial' | 'active' | 'expired' | 'cancelled';

export type Subscription = {
    id: number;
    plan_name: string | null;
    organization?: { id: number; name: string };
    status: SubscriptionStatus;
    status_label: string;
    is_trial: boolean;
    price: number;
    starts_at: string;
    ends_at: string;
};

export type PlanOption = {
    value: number;
    label: string;
    is_default: boolean;
};
