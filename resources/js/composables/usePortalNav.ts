import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    BookMarked,
    BookOpen,
    BookOpenCheck,
    Building2,
    CalendarCheck,
    CalendarDays,
    CalendarRange,
    ClipboardCheck,
    ClipboardList,
    Cloud,
    CreditCard,
    FileCheck2,
    FileSpreadsheet,
    FileText,
    FolderOpen,
    GraduationCap,
    Home,
    Key,
    Landmark,
    Layers,
    LayoutGrid,
    Library,
    ListChecks,
    Mail,
    Paperclip,
    Receipt,
    School,
    Settings,
    Shield,
    Tag,
    UserCheck,
    UserLock,
    Users,
    UsersRound,
} from 'lucide-vue-next';
import type { AppPageProps } from '@/types';

export interface NavItem {
    title: string;
    href: string;
    icon: any;
}

export interface NavGroup {
    title: string;
    defaultOpen: boolean;
    icon?: any;
    items: NavItem[];
}

// ─── Admin portal ─────────────────────────────────────────────────────────────
const adminNavGroups: NavGroup[] = [
    {
        title: 'Main',
        icon: Home,
        defaultOpen: true,
        items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
    },
    {
        title: 'Session Management',
        icon: CalendarDays,
        defaultOpen: true,
        items: [{ title: 'Academic Sessions', href: '/session-management/sessions', icon: CalendarRange }],
    },
    {
        title: 'Class Management',
        icon: Building2,
        defaultOpen: true,
        items: [
            { title: 'Divisions',        href: '/class-management/divisions',        icon: LayoutGrid    },
            { title: 'Classes',          href: '/class-management/school-classes',   icon: BookOpenCheck },
            { title: 'Class Rooms',      href: '/class-management/class-rooms',      icon: School        },
            { title: 'Academic Classes', href: '/class-management/academic-classes', icon: GraduationCap },
        ],
    },
    {
        title: 'Subject Management',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',   href: '/subject-management/subjects',   icon: BookOpen  },
            { title: 'Textbooks',  href: '/subject-management/textbooks',  icon: Library   },
        ],
    },
    {
        title: 'Admission Management',
        icon: ClipboardList,
        defaultOpen: true,
        items: [
            { title: 'Applications', href: '/admission-management/applications', icon: FileText      },
            { title: 'Admissions',   href: '/admission-management/admissions',   icon: GraduationCap },
        ],
    },
    {
        title: 'Student Management',
        icon: UserLock,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap },
        ],
    },
    {
        title: 'Staff Management',
        icon: UserCheck,
        defaultOpen: true,
        items: [
            { title: 'Departments',    href: '/staff-management/departments', icon: Building2 },
            { title: 'Staff Profiles', href: '/staff-management/staff',       icon: Users     },
        ],
    },
    {
        title: 'Attendance Management',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',       href: '/attendance-management/dashboard',       icon: ClipboardList },
            { title: 'Card Reader',     href: '/attendance-management/scanner',         icon: CreditCard    },
            { title: 'Calendar Events', href: '/attendance-management/calendar-events', icon: CalendarDays  },
        ],
    },
    {
        title: 'Fees Management',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',       href: '/fees-management/dashboard',       icon: LayoutGrid },
            { title: 'Fee Types',       href: '/fees-management/fee-types',       icon: Tag        },
            { title: 'Fee Structures',  href: '/fees-management/fee-structures',  icon: Layers     },
            { title: 'Student Fees',    href: '/fees-management/student-fees',    icon: Receipt    },
            { title: 'Fee Invoices',    href: '/fees-management/fee-invoices',    icon: FileCheck2 },
            { title: 'Bank Accounts',   href: '/fees-management/bank-accounts',   icon: Landmark   },
        ],
    },
    {
        title: 'Timetable Management',
        icon: CalendarRange,
        defaultOpen: true,
        items: [
            { title: 'Staff Timetables', href: '/timetable-management/staff', icon: CalendarDays },
        ],
    },
    {
        title: 'Result Management',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            { title: 'Grading Systems', href: '/result-management/grading-systems', icon: ClipboardCheck },
            { title: 'Student Traits',  href: '/result-management/student-traits',  icon: ListChecks     },
        ],
    },
    {
        title: 'Document Management',
        icon: FolderOpen,
        defaultOpen: true,
        items: [
            { title: 'Document Requirements', href: '/document-management/document-requirements', icon: Paperclip },
        ],
    },
    {
        title: 'Form Management',
        icon: FileSpreadsheet,
        defaultOpen: true,
        items: [
            { title: 'Forms', href: '/form-management/forms', icon: FileText },
        ],
    },
    {
        title: 'ID Card Management',
        icon: CreditCard,
        defaultOpen: true,
        items: [
            { title: 'Issued Cards', href: '/id-card-management/cards', icon: CreditCard },
        ],
    },
    {
        title: 'User Management',
        icon: UsersRound,
        defaultOpen: true,
        items: [
            { title: 'Invitations', href: '/user-management/user-invitations', icon: Mail  },
            { title: 'Users',       href: '/user-management/users',            icon: Users },
        ],
    },
    {
        title: 'Authorization Management',
        icon: Shield,
        defaultOpen: true,
        items: [
            { title: 'Roles',       href: '/authorization-management/roles',       icon: Shield },
            { title: 'Permissions', href: '/authorization-management/permissions', icon: Key    },
        ],
    },
    {
        title: 'System Settings',
        icon: Settings,
        defaultOpen: true,
        items: [
            { title: 'Configurations',   href: '/system-settings/configurations', icon: Settings   },
            { title: 'School Information', href: '/system-settings/school-info',  icon: Building2  },
            { title: 'Weather',          href: '/system-settings/weather',        icon: Cloud      },
        ],
    },
];

// ─── Teacher portal ───────────────────────────────────────────────────────────
const teacherNavGroups: NavGroup[] = [
    {
        title: 'Main',
        icon: Home,
        defaultOpen: true,
        items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
    },
    {
        title: 'My Classes',
        icon: Building2,
        defaultOpen: true,
        items: [
            { title: 'Academic Classes', href: '/class-management/academic-classes', icon: GraduationCap },
        ],
    },
    {
        title: 'Subjects',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',  href: '/subject-management/subjects',  icon: BookOpen },
            { title: 'Textbooks', href: '/subject-management/textbooks', icon: Library  },
        ],
    },
    {
        title: 'Attendance',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',   href: '/attendance-management/dashboard',       icon: ClipboardList },
            { title: 'Card Reader', href: '/attendance-management/scanner',         icon: CreditCard    },
        ],
    },
    {
        title: 'Timetable',
        icon: CalendarRange,
        defaultOpen: true,
        items: [
            { title: 'My Timetable', href: '/timetable-management/staff', icon: CalendarDays },
        ],
    },
    {
        title: 'Results',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            { title: 'Grading Systems', href: '/result-management/grading-systems', icon: ClipboardCheck },
            { title: 'Student Traits',  href: '/result-management/student-traits',  icon: ListChecks     },
        ],
    },
];

// ─── Student portal ───────────────────────────────────────────────────────────
const studentNavGroups: NavGroup[] = [
    {
        title: 'Main',
        icon: Home,
        defaultOpen: true,
        items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
    },
    {
        title: 'Academics',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',  href: '/subject-management/subjects',  icon: BookOpen },
            { title: 'Textbooks', href: '/subject-management/textbooks', icon: Library  },
        ],
    },
    {
        title: 'Results',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            { title: 'My Results', href: '/result-management/grading-systems', icon: ClipboardCheck },
        ],
    },
];

// ─── Guardian portal ──────────────────────────────────────────────────────────
const guardianNavGroups: NavGroup[] = [
    {
        title: 'Main',
        icon: Home,
        defaultOpen: true,
        items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
    },
    {
        title: 'My Ward',
        icon: GraduationCap,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap },
        ],
    },
    {
        title: 'Fees',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'Fee Invoices', href: '/fees-management/fee-invoices', icon: FileCheck2 },
            { title: 'Student Fees', href: '/fees-management/student-fees', icon: Receipt    },
        ],
    },
];

// ─── Composable ───────────────────────────────────────────────────────────────

function getNavGroupsForPortal(portal: string | null): NavGroup[] {
    switch (portal) {
        case 'teacher':  return teacherNavGroups;
        case 'student':  return studentNavGroups;
        case 'guardian': return guardianNavGroups;
        default:         return adminNavGroups;
    }
}

export const usePortalNav = () => {
    const page = usePage<AppPageProps>();

    const navGroups = computed<NavGroup[]>(() =>
        getNavGroupsForPortal(page.props.activePortal ?? null),
    );

    return { navGroups };
};
