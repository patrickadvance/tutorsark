<template>
    <AttendanceTaker
        :page-title="`${academicClass.name} – Attendance`"
        :subtitle="academicClass.session ? `${academicClass.name} — ${academicClass.session.name}` : academicClass.name"
        :breadcrumbs="breadcrumbs"
        member-label="Student"
        search-placeholder="Search student…"
        empty-title="No students enrolled"
        empty-message="Enroll students in this class to start taking attendance."
        :members="students"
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
import { index as attendanceIndex, store as attendanceStore, summary as attendanceSummary } from '@/routes/school/attendance-management/academic-classes/attendance';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { index as scannerIndex } from '@/routes/school/attendance-management/scanner';
import { type BreadcrumbItem } from '@/types';
import AttendanceTaker from '../components/AttendanceTaker.vue';

interface AcademicClass {
    uuid:    string;
    name:    string;
    session: { uuid: string; name: string } | null;
}
interface Member { id: number; uuid: string; name: string }
interface Status { value: string; label: string }
interface DayStatus {
    status:          'open' | 'weekend' | 'holiday' | 'half_day';
    event_title:     string | null;
    event_type:      string | null;
    half_day_period: string | null;
    applies_to:      string | null;
}

interface Props {
    academicClass:  AcademicClass;
    students:       Member[];
    isSaved:        boolean;
    recordMap:      Record<number, { status: string; remarks: string | null; check_in: string | null; check_out: string | null }>;
    takenDates:     string[];
    selectedDate:   string;
    statuses:       Status[];
    dayStatus:      DayStatus;
    lateAfter:      string | null;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.academicClass.session?.name ?? 'Session', href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }) },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Attendance', href: attendanceIndex.url({ academic_class: props.academicClass.uuid }) },
];

const storeUrl   = attendanceStore.url({ academic_class: props.academicClass.uuid });
const indexUrl   = attendanceIndex.url({ academic_class: props.academicClass.uuid });
const summaryUrl = attendanceSummary.url({ academic_class: props.academicClass.uuid });
const scannerUrl = scannerIndex.url();
</script>
