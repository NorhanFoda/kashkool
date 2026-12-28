export type Exam = {
    id: number;
    title: string;
    date: string;
    max_score: number;
    group_id: number;
    group_name?: string;
    graded_count?: number;
    center_name?: string;
    has_paper: boolean;
    paper_name: string | null;
    paper_size: number | null;
};

export type ExamStudent = {
    id: number;
    name: string;
    score: number | null;
    was_absent: boolean;
};

export type ExamQuestion = {
    id: number;
    position: number;
    // Rich text cleaned on the server (SanitizeRichText) before it was stored.
    question: string;
    answer: string | null;
    points: number;
};
