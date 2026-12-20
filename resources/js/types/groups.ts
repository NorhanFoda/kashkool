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

export type Group = {
    id: number;
    name: string;
    subject: string;
    level: string | null;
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
};
