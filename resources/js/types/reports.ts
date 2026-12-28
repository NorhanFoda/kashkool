export type ReportGrade = {
    title: string;
    date: string;
    score: string;
    max: number;
};

export type StudentReport = {
    id: number;
    name: string;
    present: number;
    late: number;
    absent: number;
    paid: number;
    balance: number;
    grades: ReportGrade[];
    messages: number;
    guardians_count: number;
};
