import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Banknote,
    BookCopy,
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
    Key,
    Landmark,
    Layers,
    LayoutGrid,
    ListChecks,
    Mail,
    Map as MapIcon,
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
    section: string;
    /** When items is empty the group renders as a direct nav link; href is required in that case. */
    href?: string;
    defaultOpen: boolean;
    icon?: any;
    items: NavItem[];
}

export interface NavSection {
    heading: string;
    groups: NavGroup[];
}

// ─── Admin portal ─────────────────────────────────────────────────────────────
const adminNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'Admission Management',
        section: 'Administration',
        icon: ClipboardList,
        defaultOpen: true,
        items: [
            { title: 'Schedules',    href: '/admission-management/schedules',    icon: CalendarDays,  permission: 'admission-schedules.view'   },
            { title: 'Applications', href: '/admission-management/applications', icon: FileText,      permission: 'admission-applications.view' },
            { title: 'Admissions',   href: '/admission-management/admissions',   icon: GraduationCap, permission: 'admissions.view'   },
        ],
    },
    {
        title: 'Announcement Management',
        section: 'Operations',
        icon: Megaphone,
        defaultOpen: true,
        items: [
            { title: 'Announcements', href: '/announcement-management/announcements', icon: Megaphone, permission: 'announcements.view' },
        ],
    },
    {
        title: 'Attendance Management',
        section: 'Operations',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',       href: '/attendance-management/dashboard',       icon: ClipboardList, permission: 'attendance.view'        },
            { title: 'Card Reader',     href: '/attendance-management/scanner',         icon: CreditCard,    permission: 'attendance.create'      },
            { title: 'Calendar Events', href: '/attendance-management/calendar-events', icon: CalendarDays,  permission: 'calendar-events.view'   },
        ],
    },
    {
        title: 'Authorization Management',
        section: 'People',
        icon: Shield,
        defaultOpen: true,
        items: [
            { title: 'Roles',       href: '/authorization-management/roles',       icon: Shield, permission: 'roles.view'       },
            { title: 'Permissions', href: '/authorization-management/permissions', icon: Key,    permission: 'permissions.view' },
        ],
    },
    {
        title: 'Class Management',
        section: 'Academics',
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
        title: 'Document Management',
        section: 'Administration',
        icon: FolderOpen,
        defaultOpen: true,
        items: [
            { title: 'Document Requirements', href: '/document-management/document-requirements', icon: Paperclip, permission: 'documents.manage-requirements' },
        ],
    },
    {
        title: 'Fees Management',
        section: 'Finance',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'Fee Types',      href: '/fees-management/fee-types',      icon: Tag,        permission: 'fee-types.view'      },
            { title: 'Fee Structures', href: '/fees-management/fee-structures', icon: Layers,     permission: 'fee-structures.view' },
        ],
    },
    {
        title: 'Finance Management',
        section: 'Finance',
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
        title: 'Form Management',
        section: 'Administration',
        icon: FileSpreadsheet,
        defaultOpen: true,
        items: [
            { title: 'Forms', href: '/form-management/forms', icon: FileText, permission: 'forms.view' },
        ],
    },
    {
        title: 'ID Card Management',
        section: 'Administration',
        icon: CreditCard,
        defaultOpen: true,
        items: [
            { title: 'Issued Cards', href: '/id-card-management/cards', icon: CreditCard, permission: 'id-cards.view' },
        ],
    },
    {
        title: 'Library Management',
        section: 'Operations',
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
        title: 'Result Management',
        section: 'Academics',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            { title: 'Grading Systems', href: '/result-management/grading-systems', icon: ClipboardCheck, permission: 'grading-systems.view' },
            { title: 'Student Traits',  href: '/result-management/student-traits',  icon: ListChecks, permission: 'student-traits.view' },
        ],
    },
    {
        title: 'Session Management',
        section: 'Academics',
        icon: CalendarDays,
        defaultOpen: true,
        items: [
            { title: 'Academic Sessions', href: '/session-management/sessions', icon: CalendarRange,  permission: 'academic-sessions.view' },
            { title: 'Terms',             href: '/session-management/terms',    icon: CalendarDays,   permission: 'terms.view'             },
        ],
    },
    {
        title: 'Staff Management',
        section: 'People',
        icon: UserCheck,
        defaultOpen: true,
        items: [
            { title: 'Departments',    href: '/staff-management/departments',  icon: Building2,     permission: 'departments.view'     },
            { title: 'Staff Profiles', href: '/staff-management/staff',        icon: Users,         permission: 'staff-profiles.view'  },
            { title: 'Role Assignments', href: '/staff-management/role-assignments', icon: ClipboardList, permission: 'roles.view'      },
        ],
    },
    {
        title: 'Student Management',
        section: 'People',
        icon: GraduationCap,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap, permission: 'student-profiles.view' },
        ],
    },
    {
        title: 'Subject Management',
        section: 'Academics',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',   href: '/subject-management/subjects',   icon: BookOpen, permission: 'subjects.view'   },
        ],
    },
    {
        title: 'Subscription Management',
        section: 'Finance',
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
        section: 'Administration',
        icon: Settings,
        defaultOpen: true,
        items: [
            { title: 'Configurations',    href: '/system-settings/configurations', icon: Settings  },
            { title: 'School Information', href: '/system-settings/school-info',   icon: Building2 },
            { title: 'Weather',           href: '/system-settings/weather',        icon: Cloud     },
        ],
    },
    {
        title: 'Timetable Management',
        section: 'Academics',
        icon: Clock,
        defaultOpen: true,
        items: [
            { title: 'Staff Timetables', href: '/timetable-management/staff', icon: CalendarDays, permission: 'timetables.view' },
        ],
    },
    {
        title: 'Transport Management',
        section: 'Operations',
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
        title: 'Hostel Management',
        section: 'Operations',
        icon: Building2,
        defaultOpen: true,
        items: [
            { title: 'Hostels',     href: '/hostel-management/hostels',           icon: Building2, permission: 'hostels.view'            },
            { title: 'Allocations', href: '/hostel-management/hostel-allocations', icon: UsersRound, permission: 'hostel-allocations.view' },
        ],
    },
    {
        title: 'User Management',
        section: 'People',
        icon: UsersRound,
        defaultOpen: true,
        items: [
            { title: 'Invitations', href: '/user-management/user-invitations', icon: Mail,  permission: 'invitations.view' },
            { title: 'Users',       href: '/user-management/users',            icon: Users, permission: 'users.view'            },
        ],
    },
];

// ─── Teacher portal ───────────────────────────────────────────────────────────
const teacherNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'Attendance',
        section: 'Operations',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',   href: '/attendance-management/dashboard', icon: ClipboardList, permission: 'attendance.view'   },
            { title: 'Card Reader', href: '/attendance-management/scanner',   icon: CreditCard,    permission: 'attendance.create' },
        ],
    },
    {
        title: 'My Classes',
        section: 'Academics',
        icon: Building2,
        defaultOpen: true,
        items: [
            { title: 'Academic Classes', href: '/class-management/academic-classes', icon: GraduationCap, permission: 'academic-classes.view' },
        ],
    },
    {
        title: 'Results',
        section: 'Academics',
        icon: ClipboardCheck,
        defaultOpen: true,
        items: [
            { title: 'Grading Systems', href: '/result-management/grading-systems', icon: ClipboardCheck, permission: 'grading-systems.view' },
            { title: 'Student Traits',  href: '/result-management/student-traits',  icon: ListChecks },
        ],
    },
    {
        title: 'Subjects',
        section: 'Academics',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',  href: '/subject-management/subjects',  icon: BookOpen, permission: 'subjects.view'  },
        ],
    },
    {
        title: 'Timetable',
        section: 'Academics',
        icon: CalendarRange,
        defaultOpen: true,
        items: [
            { title: 'My Timetable', href: '/timetable-management/staff', icon: CalendarDays, permission: 'timetables.view' },
        ],
    },
];

// ─── Student portal ───────────────────────────────────────────────────────────
const studentNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'Academics',
        section: 'Academics',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: 'Subjects',   href: '/subject-management/subjects',             icon: BookOpen,      permission: 'subjects.view'  },
            { title: 'My Results', href: '/result-management/grading-systems',        icon: ClipboardCheck                             },
        ],
    },
    {
        title: 'Attendance',
        section: 'Operations',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'My Attendance', href: '/attendance-management/dashboard', icon: ClipboardList, permission: 'attendance.view' },
        ],
    },
    {
        title: 'Timetable',
        section: 'Academics',
        icon: CalendarRange,
        defaultOpen: true,
        items: [
            { title: 'My Timetable', href: '/timetable-management/staff', icon: CalendarDays, permission: 'timetables.view' },
        ],
    },
    {
        title: 'Fees',
        section: 'Finance',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'My Invoices', href: '/finance-management/invoices', icon: Receipt, permission: 'invoices.view' },
        ],
    },
    {
        title: 'Library',
        section: 'Operations',
        icon: BookCopy,
        defaultOpen: true,
        items: [
            { title: 'Books',         href: '/library-management/books',        icon: BookOpen,      permission: 'books.view'             },
            { title: 'My Loans',      href: '/library-management/loans',        icon: ClipboardList, permission: 'book-loans.view'        },
            { title: 'Reservations',  href: '/library-management/reservations', icon: BookMarked,    permission: 'book-reservations.view' },
        ],
    },
    {
        title: 'Transport',
        section: 'Operations',
        icon: Bus,
        defaultOpen: true,
        items: [
            { title: 'My Transport', href: '/transport-management/transport-enrollments', icon: Route, permission: 'transport-enrollments.view' },
        ],
    },
    {
        title: 'Hostel',
        section: 'Operations',
        icon: Building2,
        defaultOpen: true,
        items: [
            { title: 'My Hostel', href: '/hostel-management/hostel-allocations', icon: Building2, permission: 'hostel-allocations.view' },
        ],
    },
];

// ─── Guardian portal ──────────────────────────────────────────────────────────
const guardianNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'My Ward',
        section: 'Ward',
        icon: GraduationCap,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap },
        ],
    },
    {
        title: 'Academics',
        section: 'Academics',
        icon: BookMarked,
        defaultOpen: true,
        items: [
            { title: "Ward's Results",   href: '/result-management/grading-systems', icon: ClipboardCheck },
        ],
    },
    {
        title: 'Attendance',
        section: 'Operations',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: "Ward's Attendance", href: '/attendance-management/dashboard', icon: ClipboardList, permission: 'attendance.view' },
        ],
    },
    {
        title: 'Fees',
        section: 'Finance',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'Invoices', href: '/finance-management/invoices', icon: Receipt, permission: 'invoices.view' },
        ],
    },
    {
        title: 'Transport',
        section: 'Operations',
        icon: Bus,
        defaultOpen: true,
        items: [
            { title: "Ward's Transport", href: '/transport-management/transport-enrollments', icon: Route, permission: 'transport-enrollments.view' },
        ],
    },
    {
        title: 'Hostel',
        section: 'Operations',
        icon: Building2,
        defaultOpen: true,
        items: [
            { title: "Ward's Hostel", href: '/hostel-management/hostel-allocations', icon: Building2, permission: 'hostel-allocations.view' },
        ],
    },
    {
        title: 'Announcements',
        section: 'Operations',
        icon: Megaphone,
        defaultOpen: true,
        items: [
            { title: 'Announcements', href: '/announcement-management/announcements', icon: Megaphone, permission: 'announcements.view' },
        ],
    },
];

// ─── Staff portal ─────────────────────────────────────────────────────────────
const staffNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'Attendance',
        section: 'Operations',
        icon: CalendarCheck,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',   href: '/attendance-management/dashboard', icon: ClipboardList, permission: 'attendance.view'   },
            { title: 'Card Reader', href: '/attendance-management/scanner',   icon: CreditCard,    permission: 'attendance.create' },
        ],
    },
    {
        title: 'Announcements',
        section: 'Operations',
        icon: Megaphone,
        defaultOpen: true,
        items: [
            { title: 'Announcements', href: '/announcement-management/announcements', icon: Megaphone, permission: 'announcements.view' },
        ],
    },
    {
        title: 'Documents',
        section: 'Administration',
        icon: FolderOpen,
        defaultOpen: true,
        items: [
            { title: 'Document Requirements', href: '/document-management/document-requirements', icon: Paperclip, permission: 'documents.manage-requirements' },
        ],
    },
    {
        title: 'Students',
        section: 'People',
        icon: GraduationCap,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap, permission: 'student-profiles.view' },
        ],
    },
];

// ─── Finance portal ───────────────────────────────────────────────────────────
const financeNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'Fees Management',
        section: 'Finance',
        icon: Receipt,
        defaultOpen: true,
        items: [
            { title: 'Fee Types',      href: '/fees-management/fee-types',      icon: Tag,        permission: 'fee-types.view'      },
            { title: 'Fee Structures', href: '/fees-management/fee-structures', icon: Layers,     permission: 'fee-structures.view' },
        ],
    },
    {
        title: 'Finance Management',
        section: 'Finance',
        icon: Wallet,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',     href: '/finance-management/dashboard',     icon: LayoutGrid, permission: 'invoices.view'       },
            { title: 'Invoices',      href: '/finance-management/invoices',      icon: Receipt,    permission: 'invoices.view'       },
            { title: 'Payments',      href: '/finance-management/payments',      icon: CreditCard, permission: 'payments.view'       },
            { title: 'Bank Accounts', href: '/finance-management/bank-accounts', icon: Landmark,   permission: 'bank-accounts.view'  },
        ],
    },
    {
        title: 'Students',
        section: 'People',
        icon: GraduationCap,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap, permission: 'student-profiles.view' },
        ],
    },
];

// ─── Transport portal ─────────────────────────────────────────────────────────
const transportNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'Transport Management',
        section: 'Operations',
        icon: Bus,
        defaultOpen: true,
        items: [
            { title: 'Dashboard',           href: '/transport-management/dashboard',              icon: LayoutGrid,  permission: 'vehicles.view'              },
            { title: 'Vehicles',            href: '/transport-management/vehicles',               icon: Truck,       permission: 'vehicles.view'              },
            { title: 'Routes',              href: '/transport-management/transport-routes',       icon: MapIcon,     permission: 'transport-routes.view'      },
            { title: 'Schedules',           href: '/transport-management/transport-schedules',    icon: CalendarDays, permission: 'transport-schedules.view'   },
            { title: 'Trips',               href: '/transport-management/trips',                  icon: Bus,         permission: 'transport-trips.view'       },
            { title: 'Enrollments',         href: '/transport-management/transport-enrollments',  icon: UsersRound,  permission: 'transport-enrollments.view' },
        ],
    },
];

// ─── Library portal ───────────────────────────────────────────────────────────
const libraryNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
    {
        title: 'Library Management',
        section: 'Operations',
        icon: BookCopy,
        defaultOpen: true,
        items: [
            { title: 'Libraries',    href: '/library-management/libraries',    icon: BookCopy,      permission: 'libraries.view'         },
            { title: 'Books',        href: '/library-management/books',        icon: BookOpen,      permission: 'books.view'             },
            { title: 'Members',      href: '/library-management/members',      icon: Users,         permission: 'library-members.view'   },
            { title: 'Loans',        href: '/library-management/loans',        icon: ClipboardList, permission: 'book-loans.view'        },
            { title: 'Reservations', href: '/library-management/reservations', icon: BookMarked,    permission: 'book-reservations.view' },
        ],
    },
    {
        title: 'Students',
        section: 'People',
        icon: GraduationCap,
        defaultOpen: true,
        items: [
            { title: 'Students', href: '/student-management/students', icon: GraduationCap, permission: 'student-profiles.view' },
        ],
    },
];

// ─── Guest portal ─────────────────────────────────────────────────────────────
const guestNavGroups: NavGroup[] = [
    {
        title: 'Dashboard',
        section: 'Overview',
        href: '/dashboard',
        icon: LayoutGrid,
        defaultOpen: false,
        items: [],
    },
];

// ─── Composable ───────────────────────────────────────────────────────────────

function getNavGroupsForPortal(portal: string | null): NavGroup[] {
    switch (portal) {
        case 'teacher':   return teacherNavGroups;
        case 'student':   return studentNavGroups;
        case 'guardian':  return guardianNavGroups;
        case 'staff':     return staffNavGroups;
        case 'finance':   return financeNavGroups;
        case 'transport': return transportNavGroups;
        case 'library':   return libraryNavGroups;
        case 'general':   return guestNavGroups;
        default:          return adminNavGroups;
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
            .filter((group) => group.href !== undefined || group.items.length > 0);
    });

    const navSections = computed<NavSection[]>(() => {
        const order = ['Overview', 'Academics', 'Administration', 'Finance', 'Operations', 'People', 'Ward'];
        const map = new Map<string, NavGroup[]>();

        for (const group of navGroups.value) {
            if (!map.has(group.section)) {
                map.set(group.section, []);
            }
            map.get(group.section)!.push(group);
        }

        return order
            .filter((s) => map.has(s))
            .map((s) => ({ heading: s, groups: map.get(s)! }));
    });

    return { navGroups, navSections };
};
