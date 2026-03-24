<template>
    <Head :title="`Admission — ${admission.admission_number}`" />

    <SchoolLayout container title="Admission Details" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- Hero Header -->
        <div class="flex flex-col gap-4 rounded-xl border bg-card px-5 py-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <!-- Initials avatar -->
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary/10 text-base font-bold text-primary ring-2 ring-primary/20">
                    {{ admission.admission_application?.first_name?.[0] }}{{ admission.admission_application?.last_name?.[0] }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold leading-tight">
                            {{ admission.admission_application?.first_name }} {{ admission.admission_application?.last_name }}
                        </h2>
                        <Badge variant="secondary" class="gap-1 text-xs">
                            <GraduationCap class="h-3 w-3" /> Admitted
                        </Badge>
                        <Badge v-if="admission.student_profile" variant="outline" class="gap-1 text-xs">
                            <CheckCircle2 class="h-3 w-3" /> Enrolled
                        </Badge>
                        <Badge
                            v-if="admission.status"
                            :variant="admissionStatusVariant(admission.status)"
                            class="gap-1 text-xs"
                        >
                            {{ admissionStatusLabel(admission.status) }}
                        </Badge>
                    </div>
                    <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-muted-foreground">
                        <span class="font-mono font-semibold">{{ admission.admission_number }}</span>
                        <span v-if="admission.school_class">· {{ admission.school_class.name }}</span>
                        <span v-if="admission.academic_session">· {{ admission.academic_session.name ?? admission.academic_session.code }}</span>
                    </div>
                </div>
            </div>
            <div class="flex shrink-0 gap-2">
                <Link v-if="admission.admission_application" :href="applicationsShow.url({ application: admission.admission_application.uuid })">
                    <Button variant="outline" size="sm">
                        <FileText class="mr-2 h-3.5 w-3.5" /> View Application
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Body -->
        <div class="grid gap-5 md:grid-cols-3">

            <!-- Main details -->
            <div class="space-y-5 md:col-span-2">

                <!-- Admission details card -->
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-5 py-3">
                        <h3 class="text-sm font-semibold">Admission Details</h3>
                    </div>
                    <dl class="divide-y">
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Admission No.</dt>
                            <dd class="font-mono text-sm font-semibold">{{ admission.admission_number }}</dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Class</dt>
                            <dd class="text-sm">{{ admission.school_class?.name ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Academic Class</dt>
                            <dd class="text-sm">{{ admission.academic_class?.name ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Academic Session</dt>
                            <dd class="text-sm">{{ admission.academic_session?.name ?? admission.academic_session?.code ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Admitted At</dt>
                            <dd class="text-sm">
                                {{ admission.admitted_at ? new Date(admission.admitted_at).toLocaleString() : '—' }}
                            </dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Admitted By</dt>
                            <dd class="text-sm">{{ admission.admitted_by?.name ?? '—' }}</dd>
                        </div>
                        <div v-if="admission.notes" class="flex items-start gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Notes</dt>
                            <dd class="whitespace-pre-wrap text-sm text-muted-foreground">{{ admission.notes }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Student Response Status card -->
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-5 py-3">
                        <h3 class="text-sm font-semibold">Student Response</h3>
                    </div>
                    <dl class="divide-y">
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Status</dt>
                            <dd>
                                <Badge v-if="admission.status" :variant="admissionStatusVariant(admission.status)" class="text-xs">
                                    {{ admissionStatusLabel(admission.status) }}
                                </Badge>
                                <span v-else class="text-sm text-muted-foreground">—</span>
                            </dd>
                        </div>
                        <div v-if="admission.status_at" class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Responded At</dt>
                            <dd class="text-sm">{{ new Date(admission.status_at).toLocaleString() }}</dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Deadline</dt>
                            <dd class="text-sm">{{ admission.acceptance_deadline ? new Date(admission.acceptance_deadline).toLocaleDateString(undefined, { dateStyle: 'long' }) : 'No deadline set' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Applicant details (from application) -->
                <div v-if="admission.admission_application" class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-5 py-3">
                        <h3 class="text-sm font-semibold">Applicant Information</h3>
                    </div>
                    <dl class="divide-y">
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Full Name</dt>
                            <dd class="text-sm font-medium">
                                {{ admission.admission_application.first_name }} {{ admission.admission_application.last_name }}
                            </dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Email</dt>
                            <dd class="text-sm">{{ admission.admission_application.email ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Phone</dt>
                            <dd class="text-sm">{{ admission.admission_application.phone ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center gap-4 px-5 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Reference Code</dt>
                            <dd class="font-mono text-sm">{{ admission.admission_application.reference_code }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-5">
                <!-- Student profile link -->
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-5 py-3">
                        <h3 class="text-sm font-semibold">Student Profile</h3>
                    </div>
                    <div class="px-5 py-4">
                        <div v-if="admission.student_profile" class="space-y-3">
                            <div class="flex items-center gap-2 text-sm">
                                <CheckCircle2 class="h-4 w-4 text-green-500" />
                                <span>Profile linked</span>
                            </div>
                            <Link :href="studentShow.url({ student: admission.student_profile.uuid })">
                                <Button variant="outline" size="sm" class="w-full">
                                    <UserRound class="mr-2 h-3.5 w-3.5" /> View Student Profile
                                </Button>
                            </Link>
                        </div>
                        <div v-else class="text-sm text-muted-foreground">
                            No student profile linked yet. Enrol the student to create a profile.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index } from '@/routes/school/admission-management/admissions';
import { show as applicationsShow } from '@/routes/school/admission-management/applications';
import { show as studentShow } from '@/routes/school/student-management/students';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, FileText, GraduationCap, UserRound } from 'lucide-vue-next';

interface AdmissionApplication {
    uuid: string;
    first_name: string;
    last_name: string;
    email?: string;
    phone?: string;
    reference_code: string;
}

interface Admission {
    uuid: string;
    admission_number: string;
    admitted_at?: string;
    notes?: string;
    status?: string;
    status_at?: string;
    acceptance_deadline?: string;
    admission_application?: AdmissionApplication;
    school_class?: { id: number; name: string };
    academic_class?: { id: number; name: string };
    academic_session?: { id: number; name?: string; code: string };
    student_profile?: { id: number; uuid: string };
    admitted_by?: { id: number; name: string };
}

interface Props {
    admission: Admission;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Admissions', href: index.url() },
    { title: props.admission.admission_number, href: '#' },
];

const admissionStatuses = [
    { value: 'offered',  label: 'Offered',  variant: 'secondary' },
    { value: 'accepted', label: 'Accepted', variant: 'default' },
    { value: 'rejected', label: 'Declined', variant: 'destructive' },
    { value: 'expired',  label: 'Expired',  variant: 'outline' },
] as const;

const admissionStatusLabel = (status: string) =>
    admissionStatuses.find((s) => s.value === status)?.label ?? status;

const admissionStatusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' =>
    (admissionStatuses.find((s) => s.value === status)?.variant as any) ?? 'secondary';
</script>
