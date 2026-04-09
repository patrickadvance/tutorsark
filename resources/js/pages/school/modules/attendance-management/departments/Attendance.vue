<template>
    <AttendanceTaker
        :page-title="`${department.name} – Staff Attendance`"
        :subtitle="department.name"
        :breadcrumbs="breadcrumbs"
        member-label="Staff Member"
        search-placeholder="Search staff…"
        empty-title="No active staff in this department"
        empty-message="Assign staff members to this department to start taking attendance."
        :members="staff"
        :is-saved="isSaved"
        :record-map="recordMap"
        :taken-dates="takenDates"
        :selected-date="selectedDate"
        :statuses="statuses"
        :day-status="dayStatus"
        :late-after="lateAfter"
        :store-url="storeUrl"
        :index-url="indexUrl"
        :summary-url="summaryUrl"
        :scanner-url="scannerUrl"
    />
</template>

<script setup lang="ts">
import { index as attendanceIndex, store as attendanceStore, summary as attendanceSummary } from '@/routes/school/attendance-management/departments/attendance';
import { index as scannerIndex } from '@/routes/school/attendance-management/scanner';
import { show as departmentShow, index as departmentsIndex } from '@/routes/school/staff-management/departments';
import { type BreadcrumbItem } from '@/types';
import AttendanceTaker from '../components/AttendanceTaker.vue';

interface Department { uuid: string; name: string }
interface Member     { id: number; uuid: string; name: string }
interface Status     { value: string; label: string }
interface DayStatus {
    status:          'open' | 'weekend' | 'holiday' | 'half_day';
    event_title:     string | null;
    event_type:      string | null;
    half_day_period: string | null;
    applies_to:      string | null;
}

interface Props {
    department:   Department;
    staff:        Member[];
    isSaved:      boolean;
    recordMap:    Record<number, { status: string; remarks: string | null; check_in: string | null; check_out: string | null }>;
    takenDates:   string[];
    selectedDate: string;
    statuses:     Status[];
    dayStatus:    DayStatus;
    lateAfter:    string | null;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Departments', href: departmentsIndex.url() },
    { title: props.department.name, href: departmentShow.url({ department: props.department.uuid }) },
    { title: 'Attendance', href: attendanceIndex.url({ department: props.department.uuid }) },
];

const storeUrl   = attendanceStore.url({ department: props.department.uuid });
const indexUrl   = attendanceIndex.url({ department: props.department.uuid });
const summaryUrl = attendanceSummary.url({ department: props.department.uuid });
const scannerUrl = scannerIndex.url();
</script>
