import type { Subscription } from './subscriptions';

export type OrganizationMember = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role_label: string;
};

export type OrganizationSuspension = {
    suspended_at: string;
    reason: string | null;
    contact: string | null;
};

export type Organization = {
    id: number;
    name: string;
    type_label: string;
    phone: string | null;
    created_at: string | null;
    owner?: { name: string; email: string; phone: string | null } | null;
    groups_count: number;
    students_count: number;
    assistants_count: number;
    members?: OrganizationMember[];
    subscription?: Subscription | null;
    suspension: OrganizationSuspension | null;
};

export type OrganizationGroup = {
    id: number;
    name: string;
    subject: string;
    level: string | null;
    fee_type_label: string;
    fee: number;
    students_count: number;
};

export type OrganizationStudent = {
    id: number;
    name: string;
    status: 'active' | 'inactive';
    status_label: string;
    guardians_count: number;
};
