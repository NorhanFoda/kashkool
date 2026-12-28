export type Exam = {
    id: number;
    title: string;
    date: string;
    max_score: number;
    group_id: number;
    group_name?: string;
    graded_count?: number;
};

export type ExamStudent = {
    id: number;
    name: string;
    score: number | null;
    was_absent: boolean;
};
