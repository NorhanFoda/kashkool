export type TeamMember = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: 'owner' | 'assistant' | 'super_admin';
    role_label: string;
    can_remove: boolean;
};
