export type AttendanceStatus = 'present' | 'absent' | 'late';

export type SessionStatus = 'scheduled' | 'held' | 'cancelled' | 'moved';

export type DaySession = {
    id: number;
    group_name: string;
    start_time: string;
    end_time: string;
    status: SessionStatus;
    status_label: string;
    source_label: string;
    present_count: number;
    absent_count: number;
    late_count: number;
    can_mark: boolean;
};

export type SessionDetails = {
    id: number;
    group_id: number;
    group_name: string;
    date: string;
    weekday_label: string;
    start_time: string;
    end_time: string;
    status: SessionStatus;
    status_label: string;
    can_mark: boolean;
};

export type RosterStudent = {
    id: number;
    name: string;
    status: AttendanceStatus | null;
};
