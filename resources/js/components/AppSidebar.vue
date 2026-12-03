<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    BookOpen,
    ClipboardList,
    FileSpreadsheet,
    FolderGit2,
    Layers,
    LayoutGrid,
    Library,
    ListChecks,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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
import { index as assignmentsIndex } from '@/routes/admin/assignments';
import { index as masterlistIndex } from '@/routes/admin/masterlist';
import { index as sectioningIndex } from '@/routes/admin/sectioning';
import { index as sectionsIndex } from '@/routes/admin/sections';
import { index as subjectsIndex } from '@/routes/admin/subjects';
import { index as teachersIndex } from '@/routes/admin/teachers';
import { index as verificationIndex } from '@/routes/verification';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => page.props.auth.user.role === 'admin');
// Teachers and admins both work with enrollment verification.
const isStaff = computed(
    () =>
        page.props.auth.user.role === 'admin' ||
        page.props.auth.user.role === 'teacher',
);

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    ...(isStaff.value
        ? [
              {
                  title: 'Verification',
                  href: verificationIndex(),
                  icon: BadgeCheck,
              },
          ]
        : []),
    ...(isAdmin.value
        ? [
              {
                  title: 'Masterlist',
                  href: masterlistIndex(),
                  icon: FileSpreadsheet,
              },
              {
                  title: 'Subjects',
                  href: subjectsIndex(),
                  icon: Library,
              },
              {
                  title: 'Teachers',
                  href: teachersIndex(),
                  icon: Users,
              },
              {
                  title: 'Sections',
                  href: sectionsIndex(),
                  icon: Layers,
              },
              {
                  title: 'Sectioning',
                  href: sectioningIndex(),
                  icon: ListChecks,
              },
              {
                  title: 'Assignments',
                  href: assignmentsIndex(),
                  icon: ClipboardList,
              },
          ]
        : []),
]);

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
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
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
