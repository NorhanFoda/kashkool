<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bell,
    Building2,
    CalendarDays,
    ClipboardList,
    Clock,
    FileText,
    GraduationCap,
    LayoutGrid,
    MessageSquare,
    ScrollText,
    Users,
    ReceiptText,
    ShieldCheck,
    Tag,
    UserCog,
    UsersRound,
    Wallet,
    CreditCard,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminIndex } from '@/routes/admin';
import { index as deletionsIndex } from '@/routes/admin/deletions';
import { index as discountsIndex } from '@/routes/admin/discounts';
import { index as notificationsIndex } from '@/routes/admin/notifications';
import { index as organizationsIndex } from '@/routes/admin/organizations';
import { index as plansIndex } from '@/routes/admin/plans';
import { index as subscriptionsIndex } from '@/routes/admin/subscriptions';
import { index as chargesIndex } from '@/routes/charges';
import { index as examsIndex } from '@/routes/exams';
import { index as groupsIndex } from '@/routes/groups';
import { index as guardiansIndex } from '@/routes/guardians';
import { index as messagesIndex } from '@/routes/messages';
import { index as overdueIndex } from '@/routes/overdue';
import { index as reportsIndex } from '@/routes/reports';
import { edit as editNotifications } from '@/routes/notifications';
import { index as sessionsIndex } from '@/routes/sessions';
import { index as studentsIndex } from '@/routes/students';
import { index as teamIndex } from '@/routes/team';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'الرئيسية',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'المجموعات',
        href: groupsIndex(),
        icon: Users,
    },
    {
        title: 'الحصص',
        href: sessionsIndex(),
        icon: CalendarDays,
    },
    {
        title: 'الطلاب',
        href: studentsIndex(),
        icon: GraduationCap,
    },
    {
        title: 'أولياء الأمور',
        href: guardiansIndex(),
        icon: UsersRound,
    },
    {
        title: 'الامتحانات',
        href: examsIndex(),
        icon: ClipboardList,
    },
    {
        title: 'المدفوعات',
        href: chargesIndex(),
        icon: Wallet,
    },
    {
        title: 'المتأخرات',
        href: overdueIndex(),
        icon: Clock,
    },
    {
        title: 'التقارير الشهرية',
        href: reportsIndex(),
        icon: FileText,
        ownerOnly: true,
    },
    {
        title: 'سجل الرسائل',
        href: messagesIndex(),
        icon: ScrollText,
    },
    {
        title: 'قوالب الرسائل',
        href: editNotifications(),
        icon: MessageSquare,
        ownerOnly: true,
    },
    {
        title: 'الفريق',
        href: teamIndex(),
        icon: UserCog,
        ownerOnly: true,
    },
];

// An assistant never sees the owner's screens (monthly reports, message texts, team).
const page = usePage();
const adminNavItems = computed<NavItem[]>(() => [
    {
        title: 'إدارة المنصة',
        href: adminIndex(),
        icon: ShieldCheck,
    },
    {
        title: 'المراكز',
        href: organizationsIndex(),
        icon: Building2,
    },
    {
        title: 'الباقات',
        href: plansIndex(),
        icon: ReceiptText,
    },
    {
        title: 'الخصومات',
        href: discountsIndex(),
        icon: Tag,
    },
    {
        title: 'الاشتراكات',
        href: subscriptionsIndex(),
        icon: CreditCard,
    },
    {
        title: 'قيد المسح',
        href: deletionsIndex(),
        icon: Clock,
    },
    {
        title: 'الإشعارات',
        href: notificationsIndex(),
        icon: Bell,
        badge: page.props.adminNotifications?.unread ?? 0,
    },
]);

// The super admin has no center: only the platform screens. Assistants miss the owner's screens.
const navItems = computed(() => {
    const role = page.props.auth.user.role;

    if (role === 'super_admin') {
        return adminNavItems.value;
    }

    return mainNavItems.filter((item) => !item.ownerOnly || role === 'owner');
});
</script>

<template>
    <Sidebar side="right" collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="navItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
