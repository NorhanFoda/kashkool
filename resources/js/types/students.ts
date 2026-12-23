export type StudentStatus = 'active' | 'inactive';

export type StudentGuardian = {
    id: number;
    name: string;
    phone: string;
    relation: string | null;
    is_primary: boolean;
};

export type StudentEnrollment = {
    id: number;
    group_id: number;
    group_name: string;
    group_fee: number;
    fee_type_label: string;
    started_at: string;
    custom_fee: number | null;
};

export type Student = {
    id: number;
    name: string;
    notes: string | null;
    status: StudentStatus;
    status_label: string;
    guardians: StudentGuardian[];
    groups: { id: number; name: string }[];
    enrollments?: StudentEnrollment[];
};

export type GroupOption = {
    value: number;
    label: string;
    fee_amount: number;
    fee_type_label: string;
};

export type Paginated<T> = {
    data: T[];
    links: { next: string | null; prev: string | null };
    meta: { current_page: number; last_page: number; total: number };
};

export type Guardian = {
    id: number;
    name: string;
    phone: string;
    relation: string | null;
    opted_out: boolean;
    students_count: number;
    students: { id: number; name: string }[];
};
