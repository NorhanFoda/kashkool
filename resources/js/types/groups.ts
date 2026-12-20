export type Option<T extends string | number> = {
    value: T;
    label: string;
};

export type GroupSlot = {
    weekday: number;
    start_time: string;
    end_time: string;
};

export type GroupSchedule = GroupSlot & {
    weekday_label: string;
};

export type FeeType = 'monthly' | 'per_session';

export type Group = {
    id: number;
    name: string;
    subject: string;
    level: string | null;
    fee_type: FeeType;
    fee_type_label: string;
    fee_amount: number;
    due_day: number | null;
    starts_on: string;
    term_months: number;
    ends_on: string;
    students_count?: number;
    next_session_date?: string | null;
    schedules: GroupSchedule[];
};

export type UpcomingSession = {
    id: number;
    date: string;
    weekday_label: string;
    start_time: string;
    end_time: string;
    source: 'scheduled' | 'extra' | 'makeup';
    source_label: string;
};
