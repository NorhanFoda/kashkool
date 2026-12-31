/** A trial-only center whose data is about to be deleted. */
export type PendingDeletion = {
    id: number;
    name: string;
    plan_name: string | null;
    owner: { name: string; email: string; phone: string | null } | null;
    /** The day the data is deleted (an exemption included), Y-m-d. */
    deletion_date: string | null;
    days_left: number | null;
    /** The last exempt day, while the super admin keeps the data. */
    exempt_until: string | null;
    /** A wa.me link: "your data will be deleted on <date> unless you subscribe". */
    whatsapp_warning_url: string | null;
    /** A wa.me link: "your account was exempted from deletion for N days". Only while exempt. */
    whatsapp_exempt_url: string | null;
};
