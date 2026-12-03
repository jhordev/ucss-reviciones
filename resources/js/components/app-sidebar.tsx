import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    CalendarRange,
    ClipboardCheck,
    ClipboardList,
    FileBarChart,
    FolderTree,
    GraduationCap,
    LayoutGrid,
    Mail,
    MessageSquareWarning,
    MonitorPlay,
    SlidersHorizontal,
    UserCog,
    Users,
} from 'lucide-react';
import AcademicPeriodController from '@/actions/App/Http/Controllers/Admin/AcademicPeriodController';
import CampusController from '@/actions/App/Http/Controllers/Admin/CampusController';
import CourseController from '@/actions/App/Http/Controllers/Admin/CourseController';
import CriterionCategoryController from '@/actions/App/Http/Controllers/Admin/CriterionCategoryController';
import CriterionController from '@/actions/App/Http/Controllers/Admin/CriterionController';
import ProgramController from '@/actions/App/Http/Controllers/Admin/ProgramController';
import RatingScaleController from '@/actions/App/Http/Controllers/Admin/RatingScaleController';
import SubjectController from '@/actions/App/Http/Controllers/Admin/SubjectController';
import TeacherController from '@/actions/App/Http/Controllers/Admin/TeacherController';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import ObservationController from '@/actions/App/Http/Controllers/Reviews/ObservationController';
import ReportController from '@/actions/App/Http/Controllers/Reviews/ReportController';
import ReportMailingController from '@/actions/App/Http/Controllers/Reviews/ReportMailingController';
import ReviewController from '@/actions/App/Http/Controllers/Reviews/ReviewController';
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
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Panel de control',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const reviewNavItems: NavItem[] = [
    {
        title: 'Revisiones',
        href: ReviewController.index(),
        icon: ClipboardList,
        matchChildren: true,
    },
    {
        title: 'Observaciones',
        href: ObservationController.index(),
        icon: MessageSquareWarning,
        matchChildren: true,
    },
    {
        title: 'Informes',
        href: ReportController.index(),
        icon: FileBarChart,
        matchChildren: true,
    },
    {
        title: 'Envío de informes',
        href: ReportMailingController.index(),
        icon: Mail,
        matchChildren: true,
    },
];

// Campus coordinators only consult the indicators and reports of their program.
const coordinatorNavItems: NavItem[] = [
    {
        title: 'Informes',
        href: ReportController.index(),
        icon: FileBarChart,
        matchChildren: true,
    },
];

const academicNavItems: NavItem[] = [
    {
        title: 'Aulas digitales',
        href: CourseController.index(),
        icon: MonitorPlay,
        matchChildren: true,
    },
    {
        title: 'Semestres',
        href: AcademicPeriodController.index(),
        icon: CalendarRange,
        matchChildren: true,
    },
    {
        title: 'Programas de estudio',
        href: ProgramController.index(),
        icon: GraduationCap,
        matchChildren: true,
    },
    {
        title: 'Sedes',
        href: CampusController.index(),
        icon: Building2,
        matchChildren: true,
    },
    {
        title: 'Asignaturas',
        href: SubjectController.index(),
        icon: BookOpen,
        matchChildren: true,
    },
    {
        title: 'Docentes',
        href: TeacherController.index(),
        icon: Users,
        matchChildren: true,
    },
];

const instrumentNavItems: NavItem[] = [
    {
        title: 'Criterios',
        href: CriterionController.index(),
        icon: ClipboardCheck,
        matchChildren: true,
    },
    {
        title: 'Categorías',
        href: CriterionCategoryController.index(),
        icon: FolderTree,
        matchChildren: true,
    },
    {
        title: 'Escalas de calificación',
        href: RatingScaleController.index(),
        icon: SlidersHorizontal,
        matchChildren: true,
    },
];

const systemNavItems: NavItem[] = [
    {
        title: 'Usuarios',
        href: UserController.index(),
        icon: UserCog,
        matchChildren: true,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0!"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain
                    items={
                        auth.can.performReviews
                            ? [...mainNavItems, ...reviewNavItems]
                            : auth.can.viewReports
                              ? [...mainNavItems, ...coordinatorNavItems]
                              : mainNavItems
                    }
                />
                {auth.can.manageAcademic && (
                    <>
                        <NavMain
                            items={academicNavItems}
                            label="Gestión académica"
                        />
                        <NavMain
                            items={instrumentNavItems}
                            label="Instrumento de evaluación"
                        />
                        <NavMain items={systemNavItems} label="Sistema" />
                    </>
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
