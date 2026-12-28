<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardList,
    Clock,
    FileText,
    GraduationCap,
    LayoutGrid,
    MessageSquare,
    ScrollText,
    Users,
    UsersRound,
    Wallet,
} from '@lucide/vue';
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
    },
];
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
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
