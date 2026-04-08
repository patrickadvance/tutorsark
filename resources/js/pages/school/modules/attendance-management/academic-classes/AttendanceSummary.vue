<template>
    <AttendanceSummaryViewer
        :page-title="`${academicClass.name} \u2013 Attendance Summary`"
        :subtitle="academicClass.session ? `${academicClass.name} \u2014 ${academicClass.session.name}` : academicClass.name"
        :breadcrumbs="breadcrumbs"
        :attendance-url="attendanceUrl"
        :summary-url="summaryUrl"
        member-label="Students"
        member-column-label="Student"
        table-title="Per-Student Breakdown"
        :table-description="academicClass.session?.name ?? academicClass.name"
        empty-message="No students enrolled or no attendance records yet."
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
} from '@/routes/school/attendance-management/academic-classes/attendance';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { type BreadcrumbItem } from '@/types';
import AttendanceSummaryViewer, { type SummaryRow } from '../components/AttendanceSummaryViewer.vue';

interface AcademicClass {
    uuid:    string;
    name:    string;
    session: { uuid: string; name: string } | null;
}

interface Props {
    academicClass:  AcademicClass;
    summary:        SummaryRow[];
    totalSessions:  number;
    statuses:       { value: string; label: string }[];
    terms?:         { uuid: string; name: string; start_date: string; end_date: string }[];
    maleCount?:     number;
    femaleCount?:   number;
    dateFrom?:      string;
    dateTo?:        string;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.academicClass.session?.name ?? 'Session', href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }) },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Attendance', href: attendanceIndex.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Summary', href: attendanceSummary.url({ academic_class: props.academicClass.uuid }) },
];

const attendanceUrl = attendanceIndex.url({ academic_class: props.academicClass.uuid });
const summaryUrl    = attendanceSummary.url({ academic_class: props.academicClass.uuid });
</script>
