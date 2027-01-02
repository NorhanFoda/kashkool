import type { RunningDiscount } from './discounts';

export type Plan = {
    id: number;
    name: string;
    description: string | null;
    price: number;
    trial_days: number;
    student_limit: number | null;
    group_limit: number | null;
    is_active: boolean;
    is_default: boolean;
    sort_order: number;
    discount?: RunningDiscount | null;
};
