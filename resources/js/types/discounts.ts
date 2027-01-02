export type DiscountStatus = 'running' | 'upcoming' | 'ended' | 'stopped';

export type Discount = {
    id: number;
    plan_name: string;
    plan_price: number;
    price: number;
    starts_at: string;
    ends_at: string;
    months: number;
    is_active: boolean;
    status: DiscountStatus;
    status_label: string;
};

/** The discount a center gets on a plan when it subscribes today. */
export type RunningDiscount = {
    price: number;
    ends_at: string;
    months: number;
};
