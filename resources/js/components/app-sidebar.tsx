import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    ChartLine,
    FileClock,
    FileText,
    GitCompareArrows,
    GraduationCap,
    LayoutGrid,
    Map,
    MapPin,
    Music,
    Trophy,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { translatable } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { index as analysisIndex } from '@/routes/analysis';
import { index as branchesIndex } from '@/routes/branches';
import { index as compareIndex } from '@/routes/compare';
import { index as educationLevelsIndex } from '@/routes/education-levels';
import { index as missingReportsIndex } from '@/routes/missing-reports';
import { index as rankingsIndex } from '@/routes/rankings';
import { index as regionsIndex } from '@/routes/regions';
import { index as reportsIndex } from '@/routes/reports';
import { index as subRegionsIndex } from '@/routes/sub-regions';
import { index as subjectsIndex } from '@/routes/subjects';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { can } = usePage().props.auth;

    const mainNavItems: NavItem[] = [
        {
            title: translatable('Dashboard'),
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: translatable('Reports'),
            href: reportsIndex(),
            icon: FileText,
        },
        {
            title: translatable('Analysis'),
            href: analysisIndex(),
            icon: ChartLine,
            visible: can.viewAnalysis,
        },
        {
            title: translatable('Compare'),
            href: compareIndex(),
            icon: GitCompareArrows,
            visible: can.compareBranches,
        },
        {
            title: translatable('Rankings'),
            href: rankingsIndex(),
            icon: Trophy,
            visible: can.viewAnalysis,
        },
        {
            title: translatable('Missing reports'),
            href: missingReportsIndex(),
            icon: FileClock,
            visible: can.viewMissingReports,
        },
    ];

    const masterDataNavItems: NavItem[] = [
        {
            title: translatable('Branches'),
            href: branchesIndex(),
            icon: Building2,
            visible: can.manageMasterData,
        },
        {
            title: translatable('Regions'),
            href: regionsIndex(),
            icon: Map,
            visible: can.manageMasterData,
        },
        {
            title: translatable('Sub-regions'),
            href: subRegionsIndex(),
            icon: MapPin,
            visible: can.manageMasterData,
        },
        {
            title: translatable('Subjects'),
            href: subjectsIndex(),
            icon: Music,
            visible: can.manageMasterData,
        },
        {
            title: translatable('Education levels'),
            href: educationLevelsIndex(),
            icon: GraduationCap,
            visible: can.manageMasterData,
        },
    ];

    const administrationNavItems: NavItem[] = [
        {
            title: translatable('Users'),
            href: usersIndex(),
            icon: Users,
            visible: can.manageUsers,
        },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                <NavMain
                    title={translatable('Master data')}
                    items={masterDataNavItems}
                />
                <NavMain
                    title={translatable('Administration')}
                    items={administrationNavItems}
                />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
