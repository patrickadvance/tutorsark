<template>
    <AttendanceSummaryViewer
        :page-title="`${department.name} \u2013 Attendance Summary`"
        :subtitle="department.name"
        :breadcrumbs="breadcrumbs"
        :attendance-url="attendanceUrl"
        :summary-url="summaryUrl"
        member-label="Staff Members"
        member-column-label="Staff Member"
        table-title="Per-Staff Breakdown"
        :table-description="department.name"
        empty-message="No staff assigned or no attendance records yet."
        :summary="summary"
        :total-sessions="totalSessions"
        :male-count="props.maleCount ?? 0"
        :female-count="props.femaleCount ?? 0"
        :date-from="props.dateFrom"
        :date-to="props.dateTo"
        :terms="props.terms ?? []"
    />
</template>

<script setup lang="ts">
import {
    index as attendanceIndex,
    summary as attendanceSummary,
} from '@/routes/school/attendance-management/departments/attendance';
import { show as departmentShow, index as departmentsIndex } from '@/routes/school/staff-management/departments';
import { type BreadcrumbItem } from '@/types';
import AttendanceSummaryViewer, { type SummaryRow } from '../components/AttendanceSummaryViewer.vue';

interface Department { uuid: string; name: string }

interface Props {
    department:    Department;
    summary:       SummaryRow[];
    totalSessions: number;
    statuses:      { value: string; label: string }[];
    terms?:        { uuid: string; name: string; start_date: string; end_date: string }[];
    maleCount?:    number;
    femaleCount?:  number;
    dateFrom?:     string;
    dateTo?:       string;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Departments', href: departmentsIndex.url() },
    { title: props.department.name, href: departmentShow.url({ department: props.department.uuid }) },
    { title: 'Attendance', href: attendanceIndex.url({ department: props.department.uuid }) },
    { title: 'Summary', href: attendanceSummary.url({ department: props.department.uuid }) },
];

const attendanceUrl = attendanceIndex.url({ department: props.department.uuid });
const summaryUrl    = attendanceSummary.url({ department: props.department.uuid });
</script>
