import type { Component } from 'vue';

export type PortalKey = 'admin' | 'teacher' | 'student' | 'guardian' | 'staff' | 'finance' | 'transport' | 'library' | 'general';

export type WidgetSize = 'sm' | 'md' | 'lg';

export interface WidgetDefinition {
    /** Unique snake_case key matching the backend route name. */
    key: string;
    /** Human-readable label shown in the widget header. */
    label: string;
    /** Async component factory — loaded lazily per widget. */
    component: () => Promise<{ default: Component }>;
    /** Which portals this widget should appear on. */
    portals: PortalKey[];
    /**
     * Spatie permission string that the user must hold to see this widget.
     * If omitted the widget is visible to all users of the listed portals.
     */
    permission?: string;
    /** Grid column span hint used by WidgetGrid. */
    size: WidgetSize;
    /**
     * When true, the widget re-fetches when the shared session/term filter
     * changes. The widget is responsible for calling watch([sessionId, termId]).
     * WidgetFilterBar only renders when at least one active widget is filterable.
     */
    filterable?: boolean;
}

export const widgetRegistry: WidgetDefinition[] = [
    // ── All portals — Quick Access ────────────────────────────────────────────
    {
        key:       'quick_access',
        label:     'Quick Access',
        component: () => import('@/widgets/QuickAccess.vue'),
        portals:   ['admin', 'teacher', 'student', 'guardian'],
        size:      'lg',
    },

    // ── Admin — stat tiles (sm, 1 col each → 4 in a row at lg) ───────────────
    {
        key:        'student_count',
        label:      'Total Students',
        component:  () => import('@/widgets/admin/StudentCount.vue'),
        portals:    ['admin'],
        permission: 'academic-classes.view',
        size:       'sm',
    },
    {
        key:        'staff_count',
        label:      'Staff Members',
        component:  () => import('@/widgets/admin/StaffCount.vue'),
        portals:    ['admin'],
        permission: 'staff-profiles.view',
        size:       'sm',
    },
    {
        key:        'class_count',
        label:      'Classes',
        component:  () => import('@/widgets/admin/ClassCount.vue'),
        portals:    ['admin'],
        permission: 'academic-classes.view',
        size:       'sm',
    },
    {
        key:        'pending_admissions_count',
        label:      'Pending Admissions',
        component:  () => import('@/widgets/admin/PendingAdmissionsCount.vue'),
        portals:    ['admin'],
        permission: 'admission-applications.view',
        size:       'sm',
    },
    
    // ── Admin — stats widgets ─────────────────────────────────────────────────
    {
        key:        'admission_pipeline',
        label:      'Admission Pipeline',
        component:  () => import('@/widgets/admin/AdmissionPipeline.vue'),
        portals:    ['admin'],
        permission: 'admission-applications.view',
        size:       'sm',
        filterable: true,
    },
    {
        key:        'recent_admissions',
        label:      'Recent Admissions',
        component:  () => import('@/widgets/admin/RecentAdmissions.vue'),
        portals:    ['admin'],
        permission: 'admissions.view',
        size:       'sm',
        filterable: true,
    },
    {
        key:        'staff_overview',
        label:      'Staff Overview',
        component:  () => import('@/widgets/admin/StaffOverview.vue'),
        portals:    ['admin'],
        permission: 'staff-profiles.view',
        size:       'sm',
    },
    {
        key:        'upcoming_events',
        label:      'Upcoming Events',
        component:  () => import('@/widgets/admin/UpcomingEvents.vue'),
        portals:    ['admin'],
        permission: 'calendar-events.view',
        size:       'sm',
    },
    
    // ── Admin — detail widgets ─────────────────────────────────────────────────
    {
        key:        'fee_overview',
        label:      'Fee Overview',
        component:  () => import('@/widgets/admin/FeeOverview.vue'),
        portals:    ['admin'],
        permission: 'invoices.view',
        size:       'md',
        filterable: true,
    },
    {
        key:        'attendance_summary',
        label:      "Today's Attendance",
        component:  () => import('@/widgets/admin/AttendanceSummary.vue'),
        portals:    ['admin'],
        permission: 'attendance.view',
        size:       'md',
    },
    
    // ── Admin — chart widgets ─────────────────────────────────────────────────
    {
        key:        'attendance_trend',
        label:      'Attendance Trend',
        component:  () => import('@/widgets/admin/AttendanceTrend.vue'),
        portals:    ['admin'],
        permission: 'attendance.view',
        size:       'md',
    },
    {
        key:        'fee_collection_chart',
        label:      'Fee Collection Chart',
        component:  () => import('@/widgets/admin/FeeCollectionChart.vue'),
        portals:    ['admin'],
        permission: 'invoices.view',
        size:       'md',
        filterable: true,
    },

    // ── Teacher ───────────────────────────────────────────────────────────────
    {
        key:        'my_classes',
        label:      'My Classes',
        component:  () => import('@/widgets/teacher/MyClasses.vue'),
        portals:    ['teacher'],
        permission: 'academic-classes.view',
        size:       'md',
    },
    {
        key:        'teacher_timetable',
        label:      'My Teaching Schedule',
        component:  () => import('@/widgets/teacher/TeacherTimetable.vue'),
        portals:    ['teacher'],
        size:       'lg',
    },
    {
        key:        'teacher_attendance_summary',
        label:      "Today's Attendance",
        component:  () => import('@/widgets/teacher/TeacherAttendanceSummary.vue'),
        portals:    ['teacher'],
        permission: 'attendance.view',
        size:       'md',
    },

    // ── Student ───────────────────────────────────────────────────────────────
    {
        key:        'my_timetable',
        label:      'My Timetable',
        component:  () => import('@/widgets/student/MyTimetable.vue'),
        portals:    ['student'],
        size:       'lg',
    },
    {
        key:        'my_results',
        label:      'My Results',
        component:  () => import('@/widgets/student/MyResults.vue'),
        portals:    ['student'],
        size:       'md',
    },
    {
        key:        'my_attendance',
        label:      'My Attendance',
        component:  () => import('@/widgets/student/MyAttendance.vue'),
        portals:    ['student'],
        size:       'md',
    },
    {
        key:        'my_fees',
        label:      'My Fees',
        component:  () => import('@/widgets/student/MyFees.vue'),
        portals:    ['student'],
        permission: 'invoices.view',
        size:       'md',
    },

    // ── Guardian ──────────────────────────────────────────────────────────────
    {
        key:        'ward_progress',
        label:      'Ward Academic Progress',
        component:  () => import('@/widgets/guardian/WardProgress.vue'),
        portals:    ['guardian'],
        size:       'lg',
    },
    {
        key:        'fee_status',
        label:      'Fee Status',
        component:  () => import('@/widgets/guardian/FeeStatus.vue'),
        portals:    ['guardian'],
        size:       'md',
    },
    {
        key:        'ward_attendance',
        label:      'Ward Attendance',
        component:  () => import('@/widgets/guardian/WardAttendance.vue'),
        portals:    ['guardian'],
        size:       'md',
    },
];
