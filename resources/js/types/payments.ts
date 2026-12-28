export type ChargeStatus = 'paid' | 'partial' | 'unpaid';

export type Charge = {
    id: number;
    student_name: string;
    group_name: string;
    kind: 'monthly' | 'session';
    kind_label: string;
    description: string;
    due_date: string;
    amount: number;
    paid: number;
    discount: number;
    balance: number;
    status: ChargeStatus;
    status_label: string;
};

export type OverdueCharge = Charge & {
    days_late: number;
};

export type PaymentMethodOption = {
    value: string;
    label: string;
};

export type Receipt = {
    id: number;
    receipt_no: string;
    center_name: string;
    student_name: string;
    group_name: string;
    description: string;
    amount: number;
    discount: number;
    method_label: string;
    paid_at: string;
    received_by: string | null;
    charge_amount: number;
    balance: number;
};
