<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { usePortalContext } from '@/composables/usePortalContext';
import {
    BadgeDollarSign,
    BookOpen,
    BookOpenCheck,
    Building2,
    CalendarCheck,
    CalendarDays,
    CalendarRange,
    ClipboardCheck,
    ClipboardList,
    CreditCard,
    FileCheck2,
    FileSearch,
    FileText,
    GraduationCap,
    IdCard,
    LayoutGrid,
    Library,
    MailPlus,
    Receipt,
    Settings,
    Shapes,
    ShieldCheck,
    UserCheck,
    UserCircle,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

// ── Route imports ─────────────────────────────────────────────────────────────
import { index as studentsIndex }          from '@/routes/school/student-management/students';
import { index as staffIndex }             from '@/routes/school/staff-management/staff';
import { index as departmentsIndex }       from '@/routes/school/staff-management/departments';
import { index as classesIndex }           from '@/routes/school/class-management/academic-classes';
import { index as divisionsIndex }         from '@/routes/school/class-management/divisions';
import { index as applicationsIndex }      from '@/routes/school/admission-management/applications';
import { index as admissionsIndex }        from '@/routes/school/admission-management/admissions';
import { index as feeInvoicesIndex }       from '@/routes/school/fees-management/fee-invoices';
import { index as feeStructuresIndex }     from '@/routes/school/fees-management/fee-structures';
import { index as feeTypesIndex }          from '@/routes/school/fees-management/fee-types';
import { index as bankAccountsIndex }      from '@/routes/school/payment-management/bank-accounts';
import { index as studentFeesIndex }       from '@/routes/school/fees-management/student-fees';
import { index as calendarIndex }          from '@/routes/school/attendance-management/calendar-events';
import { index as attendanceDashboard }    from '@/routes/school/attendance-management/dashboard';
import { index as sessionsIndex }          from '@/routes/school/session-management/sessions';
import { index as subjectsIndex }          from '@/routes/school/subject-management/subjects';
import { index as textbooksIndex }         from '@/routes/school/subject-management/textbooks';
import { index as docRequirementsIndex }   from '@/routes/school/document-management/document-requirements';
import { index as idCardsIndex }           from '@/routes/school/id-card-management';
import { index as gradingSystemsIndex }    from '@/routes/school/result-management/grading-systems';
import { index as timetableStaffIndex }    from '@/routes/school/timetable-management/staff';
import { index as usersIndex }             from '@/routes/school/user-management/users';
import { index as invitationsIndex }       from '@/routes/school/user-management/user-invitations';
import { index as rolesIndex }             from '@/routes/school/authorization-management/roles';
import { index as schoolInfoIndex }        from '@/routes/school/system-settings/school-info';
import { index as configurationsIndex }    from '@/routes/school/system-settings/configurations';
import { edit   as profileEdit }           from '@/routes/profile';
import { show   as accountShow }           from '@/routes/account';

type LucideComponent = typeof UserCircle;

interface QuickLink {
    label: string;
    href:  string;
    icon:  LucideComponent;
}

const { portal, can } = usePortalContext();

// ── Admin links ───────────────────────────────────────────────────────────────
const adminLinks = computed<QuickLink[]>(() => {
    const l: QuickLink[] = [];

    // People
    if (can('academic-students.view'))      l.push({ label: 'Students',       href: studentsIndex.url(),       icon: GraduationCap   });
    if (can('staff-profiles.view'))         l.push({ label: 'Staff',           href: staffIndex.url(),          icon: Users           });
    if (can('departments.view'))            l.push({ label: 'Departments',     href: departmentsIndex.url(),    icon: Building2       });

    // Academics
    if (can('academic-classes.view'))       l.push({ label: 'Classes',         href: classesIndex.url(),        icon: LayoutGrid      });
    if (can('divisions.view'))              l.push({ label: 'Divisions',       href: divisionsIndex.url(),      icon: Shapes          });
    if (can('subjects.view'))               l.push({ label: 'Subjects',        href: subjectsIndex.url(),       icon: BookOpen        });
    if (can('textbooks.view'))              l.push({ label: 'Textbooks',       href: textbooksIndex.url(),      icon: Library         });
    if (can('timetables.view'))             l.push({ label: 'Timetables',      href: timetableStaffIndex.url(), icon: CalendarDays    });
    if (can('grading-systems.view'))        l.push({ label: 'Grading',         href: gradingSystemsIndex.url(), icon: ClipboardCheck  });

    // Admissions
    if (can('admission-applications.view')) l.push({ label: 'Applications',   href: applicationsIndex.url(),   icon: ClipboardList   });
    if (can('admissions.view'))             l.push({ label: 'Admissions',      href: admissionsIndex.url(),     icon: UserCheck       });

    // Attendance & events
    if (can('attendance.view'))             l.push({ label: 'Attendance',      href: attendanceDashboard.url(), icon: CalendarCheck   });
    if (can('calendar-events.view'))        l.push({ label: 'Calendar',        href: calendarIndex.url(),       icon: CalendarRange   });

    // Finance
    if (can('fee-invoices.view'))           l.push({ label: 'Fee Invoices',    href: feeInvoicesIndex.url(),    icon: Receipt         });
    if (can('student-fees.view'))           l.push({ label: 'Student Fees',    href: studentFeesIndex.url(),    icon: BadgeDollarSign  });
    if (can('fee-structures.view'))         l.push({ label: 'Fee Structures',  href: feeStructuresIndex.url(),  icon: FileText        });
    if (can('fee-types.view'))              l.push({ label: 'Fee Types',       href: feeTypesIndex.url(),       icon: CreditCard      });
    if (can('bank-accounts.view'))          l.push({ label: 'Bank Accounts',   href: bankAccountsIndex.url(),   icon: Wallet          });

    // Other
    if (can('academic-sessions.view'))      l.push({ label: 'Sessions',        href: sessionsIndex.url(),       icon: BookOpenCheck   });
    if (can('documents.view'))              l.push({ label: 'Doc. Requirements', href: docRequirementsIndex.url(),   icon: FileSearch    });
    if (can('id-cards.view'))               l.push({ label: 'ID Cards',        href: idCardsIndex.url(),        icon: IdCard          });
    if (can('driver-profiles.view'))        l.push({ label: 'Drivers',            href: '/transport-management/driver-profiles',   icon: Users        });
    if (can('vehicles.view'))               l.push({ label: 'Vehicles',           href: '/transport-management/vehicles',          icon: LayoutGrid   });
    if (can('transport-routes.view'))       l.push({ label: 'Routes',             href: '/transport-management/transport-routes',  icon: CalendarRange });
    if (can('transport-schedules.view'))      l.push({ label: 'Transport Schedules',  href: '/transport-management/transport-schedules', icon: ClipboardList });

    // Admin / settings
    if (can('users.view'))                  l.push({ label: 'Users',           href: usersIndex.url(),          icon: UserCircle      });
    if (can('invitations.view'))            l.push({ label: 'Invitations',     href: invitationsIndex.url(),    icon: MailPlus        });
    if (can('roles.view'))                  l.push({ label: 'Roles',           href: rolesIndex.url(),          icon: ShieldCheck     });
    if (can('configurations.view'))         l.push({ label: 'Settings',        href: configurationsIndex.url(), icon: Settings        });
    if (can('configurations.view'))         l.push({ label: 'School Info',     href: schoolInfoIndex.url(),     icon: Building2       });

    return l;
});

// ── Teacher links ─────────────────────────────────────────────────────────────
const teacherLinks = computed<QuickLink[]>(() => {
    const l: QuickLink[] = [];
    if (can('academic-classes.view'))  l.push({ label: 'My Classes',  href: classesIndex.url(),        icon: LayoutGrid    });
    if (can('timetables.view'))        l.push({ label: 'Timetable',   href: timetableStaffIndex.url(), icon: CalendarDays  });
    if (can('attendance.view'))        l.push({ label: 'Attendance',  href: attendanceDashboard.url(), icon: CalendarCheck });
    if (can('subjects.view'))          l.push({ label: 'Subjects',    href: subjectsIndex.url(),       icon: BookOpen      });
    if (can('textbooks.view'))         l.push({ label: 'Textbooks',   href: textbooksIndex.url(),      icon: Library       });
    if (can('grading-systems.view'))   l.push({ label: 'Grading',     href: gradingSystemsIndex.url(), icon: ClipboardCheck});
    if (can('calendar-events.view'))   l.push({ label: 'Calendar',    href: calendarIndex.url(),       icon: CalendarRange });
    if (can('documents.view'))         l.push({ label: 'Documents',   href: docRequirementsIndex.url(), icon: FileSearch    });
    l.push({ label: 'My Profile', href: profileEdit.url(), icon: UserCircle });
    return l;
});

// ── Student links ─────────────────────────────────────────────────────────────
const studentLinks = computed<QuickLink[]>(() => {
    const l: QuickLink[] = [];
    if (can('timetable-entries.view')) l.push({ label: 'Timetable',   href: timetableStaffIndex.url(), icon: CalendarDays  });
    if (can('student-results.view'))   l.push({ label: 'My Results',  href: gradingSystemsIndex.url(), icon: FileCheck2    });
    if (can('student-fees.view'))      l.push({ label: 'My Fees',     href: studentFeesIndex.url(),    icon: Receipt       });
    if (can('fee-invoices.view'))      l.push({ label: 'Fee Invoices',href: feeInvoicesIndex.url(),    icon: BadgeDollarSign});
    if (can('subjects.view'))          l.push({ label: 'Subjects',    href: subjectsIndex.url(),       icon: BookOpen      });
    if (can('textbooks.view'))         l.push({ label: 'Textbooks',   href: textbooksIndex.url(),      icon: Library       });
    if (can('calendar-events.view'))   l.push({ label: 'Calendar',    href: calendarIndex.url(),       icon: CalendarRange });
    if (can('documents.view'))         l.push({ label: 'Documents',   href: docRequirementsIndex.url(), icon: FileSearch    });
    l.push({ label: 'My Profile', href: profileEdit.url(),  icon: UserCircle });
    l.push({ label: 'Settings',   href: accountShow.url(),  icon: Settings   });
    return l;
});

// ── Guardian links ────────────────────────────────────────────────────────────
const guardianLinks = computed<QuickLink[]>(() => {
    const l: QuickLink[] = [];
    if (can('academic-students.view')) l.push({ label: 'Ward Progress', href: studentsIndex.url(),    icon: GraduationCap });
    if (can('student-fees.view'))      l.push({ label: 'My Fees',       href: studentFeesIndex.url(), icon: Receipt       });
    if (can('fee-invoices.view'))      l.push({ label: 'Fee Invoices',  href: feeInvoicesIndex.url(), icon: BadgeDollarSign});
    if (can('calendar-events.view'))   l.push({ label: 'Calendar',      href: calendarIndex.url(),    icon: CalendarRange });
    if (can('documents.view'))         l.push({ label: 'Documents',     href: docRequirementsIndex.url(), icon: FileSearch    });
    l.push({ label: 'My Profile', href: profileEdit.url(), icon: UserCircle });
    l.push({ label: 'Settings',   href: accountShow.url(), icon: Settings   });
    return l;
});

const links = computed<QuickLink[]>(() => {
    switch (portal.value) {
        case 'admin':    return adminLinks.value;
        case 'teacher':  return teacherLinks.value;
        case 'student':  return studentLinks.value;
        case 'guardian': return guardianLinks.value;
        default:         return [];
    }
});
</script>

<template>
    <WidgetCard title="Quick Access">
        <!--
            auto-fill grid: min tile width is 5.5rem (~88px) — comfortably tappable
            on mobile. Columns grow equally to fill the full row width so tiles are
            always evenly justified with no orphaned gaps.
            aspect-square + justify/items center = true square on every screen.
        -->
        <div class="grid gap-2 grid-cols-[repeat(auto-fill,minmax(5rem,1fr))]">
            <Link
                v-for="link in links"
                :key="link.href + link.label"
                :href="link.href"
                class="group flex aspect-square flex-col items-center justify-center gap-2 rounded-xl border border-transparent py-2 transition-colors hover:border-border hover:bg-accent"
            >
                <div class="flex size-12 items-center justify-center rounded-xl bg-primary/10 transition-colors group-hover:bg-primary/20">
                    <component :is="link.icon" class="size-6 text-primary" />
                </div>
                <span class="w-full text-center text-[11px] font-medium leading-tight text-muted-foreground group-hover:text-foreground">
                    {{ link.label }}
                </span>
            </Link>
        </div>
    </WidgetCard>
</template>
