import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Banknote,
    BookMarked,
    BookOpen,
    BookOpenCheck,
    Building2,
    Bus,
    CalendarCheck,
    CalendarDays,
    CalendarRange,
    ClipboardCheck,
    ClipboardList,
    Clock,
    Cloud,
    CreditCard,
    DoorOpen,
    FileSpreadsheet,
    FileText,
    FolderOpen,
    GraduationCap,
    Home,
    Key,
    Landmark,
    Layers,
    LayoutGrid,
    ListChecks,
    Mail,
    Megaphone,
    Paperclip,
    Receipt,
    Route,
    Settings,
    Shield,
    Tag,
    Truck,
    UserCheck,
    UserRound,
    Users,
    UsersRound,
    Wallet,
    BookCopy,
} from 'lucide-vue-next';
import type { AppPageProps } from '@/types';
import { usePermission } from '@/composables/usePermission';

export interface NavItem {
    title: string;
    href: string;
    icon: any;
    /** Optional Spatie permission required to show this item. */
    permission?: string;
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
        items: [
            { title: 'Academic Sessions', href: '/session-management/sessions', icon: CalendarRange,  permission: 'academic-sessions.view' },
            { title: 'Terms',             href: '/session-management/terms',    icon: CalendarDays,   permission: 'terms.view'             },
        ],
    },
    {
        title: 'Class Management',
        icon: Building2,
        defaultOpen: true,
        items: [
            { title: 'Divisions',        href: '/class-management/divisions',        icon: LayoutGrid,    permission: 'divisions.view'        },
            { title: 'Classes',          href: '/class-management/school-classes',   icon: BookOpenCheck, permission: 'classes.view'        },
            { title: 'Class Rooms',      href: '/class-management/class-rooms',      icon: DoorOpen,      permission: 'class-rooms.view'      },
            { title: 'Academic Classes', href: '/class-management/academic-classes', icon: GraduationCap, permission: 'academic-classes.view' },
        ],
    },
    {
        title: 'Subject Management',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',   href: '/subject-management/subjects',   icon: BookOpen, permission: 'subjects.view'   },
        ],
    },
    {
        title: 'Admission Management',
        icon: ClipboardList,
        defaultOpen: true,
        items: [
            { title: 'Schedules',    href: '/admission-management/schedules',    icon: CalendarDays,  permission: 'admission-schedules.view'   },
            { title: 'Applications', href: '/admission-management/applications', icon: FileText,      permission: 'admission-applications.view' },
            { title: 'Admissions',   href: '/admission-management/admissions',   icon: GraduationCap, permission: 'admissions.view'   },
        ],
    },
    {
        title: 'Student Management',
        icon: GraduationCap,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap, permission: 'student-profiles.view' },
        ],
    },
    {
        title: 'Staff Management',
        icon: UserCheck,
        defaultOpen: true,
        items: [
            { title: 'Departments',    href: '/staff-management/departments', icon: Building2, permission: 'departments.view'     },
            { title: 'Staff Profiles', href: '/staff-management/staff',       icon: Users,     permission: 'staff-profiles.view'  },
        ],
    },
    {
        title: 'Attendance Management',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',       href: '/attendance-management/dashboard',       icon: ClipboardList, permission: 'attendance.view'        },
            { title: 'Card Reader',     href: '/attendance-management/scanner',         icon: CreditCard,    permission: 'attendance.create'      },
            { title: 'Calendar Events', href: '/attendance-management/calendar-events', icon: CalendarDays,  permission: 'calendar-events.view'   },
        ],
    },
    {
        title: 'Fees Management',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'Fee Types',      href: '/fees-management/fee-types',      icon: Tag,        permission: 'fee-types.view'      },
            { title: 'Fee Structures', href: '/fees-management/fee-structures', icon: Layers,     permission: 'fee-structures.view' },
        ],
    },
    {
        title: 'Finance Management',
        icon: Wallet,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',     href: '/finance-management/dashboard',     icon: LayoutGrid, permission: 'invoices.view'       },
            { title: 'Invoices',      href: '/finance-management/invoices',      icon: Receipt,    permission: 'invoices.view'      },
            { title: 'Payments',      href: '/finance-management/payments',      icon: CreditCard, permission: 'payments.view'      },
            { title: 'Bank Accounts', href: '/finance-management/bank-accounts', icon: Landmark,   permission: 'bank-accounts.view' },
        ],
    },
    {
        title: 'Timetable Management',
        icon: Clock,
        defaultOpen: true,
        items: [
            { title: 'Staff Timetables', href: '/timetable-management/staff', icon: CalendarDays, permission: 'timetables.view' },
        ],
    },
    {
        title: 'Transport Management',
        icon: Bus,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',              href: '/transport-management/dashboard',              icon: LayoutGrid,    permission: 'vehicles.view'                   },
            { title: 'Driver Profiles',        href: '/transport-management/driver-profiles',         icon: UserRound,     permission: 'driver-profiles.view'            },
            { title: 'Vehicles',               href: '/transport-management/vehicles',                icon: Truck,         permission: 'vehicles.view'                   },
            { title: 'Routes',                 href: '/transport-management/transport-routes',        icon: Route,         permission: 'transport-routes.view'           },
            { title: 'Transport Schedules',    href: '/transport-management/transport-schedules',     icon: CalendarDays,  permission: 'transport-schedules.view'        },
            { title: 'Enrollments', href: '/transport-management/transport-enrollments', icon: UsersRound, permission: 'transport-enrollments.view' },
            { title: 'Trips',                  href: '/transport-management/trips',                   icon: Bus,           permission: 'transport-trips.view'            },
        ],
    },
    {
        title: 'Library Management',
        icon: BookCopy,
        defaultOpen: true,
        items: [
            { title: 'Libraries',    href: '/library-management/libraries',    icon: BookCopy,      permission: 'libraries.view'         },
            { title: 'Books',        href: '/library-management/books',        icon: BookOpen,      permission: 'books.view'             },
            { title: 'Members',      href: '/library-management/members',      icon: Users,         permission: 'library-members.view'   },
            { title: 'Loans',        href: '/library-management/loans',        icon: ClipboardList, permission: 'book-loans.view'             },
            { title: 'Reservations', href: '/library-management/reservations', icon: BookMarked,    permission: 'book-reservations.view'      },
        ],
    },
    {
        title: 'Announcement Management',
        icon: Megaphone,
        defaultOpen: true,
        items: [
            { title: 'Announcements', href: '/announcement-management/announcements', icon: Megaphone, permission: 'announcements.view' },
        ],
    },
    {
        title: 'Result Management',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            { title: 'Grading Systems', href: '/result-management/grading-systems', icon: ClipboardCheck, permission: 'grading-systems.view' },
            { title: 'Student Traits',  href: '/result-management/student-traits',  icon: ListChecks, permission: 'student-traits.view' },
        ],
    },
    {
        title: 'Document Management',
        icon: FolderOpen,
        defaultOpen: true,
        items: [
            { title: 'Document Requirements', href: '/document-management/document-requirements', icon: Paperclip, permission: 'documents.manage-requirements' },
        ],
    },
    {
        title: 'Form Management',
        icon: FileSpreadsheet,
        defaultOpen: true,
        items: [
            { title: 'Forms', href: '/form-management/forms', icon: FileText, permission: 'forms.view' },
        ],
    },
    {
        title: 'ID Card Management',
        icon: CreditCard,
        defaultOpen: true,
        items: [
            { title: 'Issued Cards', href: '/id-card-management/cards', icon: CreditCard, permission: 'id-cards.view' },
        ],
    },
    {
        title: 'User Management',
        icon: UsersRound,
        defaultOpen: true,
        items: [
            { title: 'Invitations', href: '/user-management/user-invitations', icon: Mail,  permission: 'invitations.view' },
            { title: 'Users',       href: '/user-management/users',            icon: Users, permission: 'users.view'            },
        ],
    },
    {
        title: 'Authorization Management',
        icon: Shield,
        defaultOpen: true,
        items: [
            { title: 'Roles',       href: '/authorization-management/roles',       icon: Shield, permission: 'roles.view'       },
            { title: 'Permissions', href: '/authorization-management/permissions', icon: Key,    permission: 'permissions.view' },
        ],
    },
    {
        title: 'Subscription Management',
        icon: Banknote,
        defaultOpen: true,
        items: [
            { title: 'Subscriptions', href: '/subscription-management/subscriptions', icon: CreditCard },
            { title: 'Plans',         href: '/subscription-management/plans', icon: Layers },
            { title: 'Invoices',      href: '/subscription-management/invoices', icon: Receipt },
        ],
    },
    {
        title: 'System Settings',
        icon: Settings,
        defaultOpen: true,
        items: [
            { title: 'Configurations',    href: '/system-settings/configurations', icon: Settings  },
            { title: 'School Information', href: '/system-settings/school-info',   icon: Building2 },
            { title: 'Weather',           href: '/system-settings/weather',        icon: Cloud     },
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
            { title: 'Academic Classes', href: '/class-management/academic-classes', icon: GraduationCap, permission: 'academic-classes.view' },
        ],
    },
    {
        title: 'Subjects',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',  href: '/subject-management/subjects',  icon: BookOpen, permission: 'subjects.view'  },
        ],
    },
    {
        title: 'Attendance',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',   href: '/attendance-management/dashboard', icon: ClipboardList, permission: 'attendance.view'   },
            { title: 'Card Reader', href: '/attendance-management/scanner',   icon: CreditCard,    permission: 'attendance.create' },
        ],
    },
    {
        title: 'Timetable',
        icon: CalendarRange,
        defaultOpen: true,
        items: [
            { title: 'My Timetable', href: '/timetable-management/staff', icon: CalendarDays, permission: 'timetables.view' },
        ],
    },
    {
        title: 'Results',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            { title: 'Grading Systems', href: '/result-management/grading-systems', icon: ClipboardCheck, permission: 'grading-systems.view' },
            { title: 'Student Traits',  href: '/result-management/student-traits',  icon: ListChecks },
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
            { title: 'Subjects',  href: '/subject-management/subjects',  icon: BookOpen, permission: 'subjects.view'  },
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
    {
        title: 'Fees',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'My Invoices', href: '/finance-management/invoices', icon: Receipt, permission: 'invoices.view' },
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
            { title: 'My Invoices', href: '/finance-management/invoices', icon: Receipt, permission: 'invoices.view' },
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
    const page        = usePage<AppPageProps>();
    const { can }     = usePermission();

    const navGroups = computed<NavGroup[]>(() => {
        const raw = getNavGroupsForPortal(page.props.activePortal ?? null);

        return raw
            .map((group) => ({
                ...group,
                items: group.items.filter(
                    (item) => ! item.permission || can(item.permission),
                ),
            }))
            .filter((group) => group.items.length > 0);
    });

    return { navGroups };
};
