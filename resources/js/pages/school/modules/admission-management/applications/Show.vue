<template>
    <Head :title="`${application.first_name} ${application.last_name} — Application`" />

    <SchoolLayout container title="Application Details" class="space-y-5" :breadcrumbs="breadcrumbs">

        <!-- Hero Header -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="flex flex-col gap-5 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">

                <!-- Identity -->
                <div class="flex gap-4">
                    <!-- Initials avatar -->
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary/10 text-base font-bold uppercase text-primary ring-2 ring-primary/20">
                        {{ application.first_name?.[0] }}{{ application.last_name?.[0] }}
                    </div>
                    <div class="min-w-0 space-y-1">
                        <h2 class="text-xl font-bold leading-tight tracking-tight">{{ application.first_name }} {{ application.last_name }}</h2>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge :variant="statusVariant(application.status)" class="text-xs">{{ statusLabel(application.status) }}</Badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0 text-xs text-muted-foreground">
                            <span class="font-mono font-medium">{{ application.reference_code }}</span>
                            <template v-if="application.school_class">
                                <span aria-hidden="true">·</span>
                                <span>{{ application.school_class.name }}</span>
                            </template>
                            <template v-if="application.academic_session">
                                <span aria-hidden="true">·</span>
                                <span>{{ application.academic_session.name }}</span>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <!-- Offer Admission — hidden once admitted or if application was rejected -->
                    <template v-if="!application.admission && application.status !== 'rejected'">
                        <TooltipProvider v-if="(application.reviews?.length ?? 0) === 0">
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <span class="inline-flex cursor-not-allowed">
                                        <Button variant="default" size="sm" disabled>
                                            <GraduationCap class="mr-2 h-3.5 w-3.5" /> Offer Admission
                                        </Button>
                                    </span>
                                </TooltipTrigger>
                                <TooltipContent>Add at least one review before offering admission</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                        <AlertDialog v-else>
                        <AlertDialogTrigger as-child>
                            <Button variant="default" size="sm">
                                <GraduationCap class="mr-2 h-3.5 w-3.5" /> Offer Admission
                            </Button>
                        </AlertDialogTrigger>
                        <AlertDialogContent>
                            <AlertDialogHeader>
                                <AlertDialogTitle>Offer Admission?</AlertDialogTitle>
                                <AlertDialogDescription>
                                    This will create a formal admission record for
                                    <strong>{{ application.first_name }} {{ application.last_name }}</strong>
                                    and send a notification email to
                                    <strong>{{ application.email ?? 'the applicant' }}</strong>.
                                    This action cannot be undone.
                                </AlertDialogDescription>
                            </AlertDialogHeader>
                            <div class="space-y-3 px-1 pb-2">
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium">
                                        Academic Class <span class="text-destructive">*</span>
                                    </label>

                                    <Select v-model="offerAcademicClassId">
                                        <SelectTrigger>
                                            <!-- Custom trigger display: shows name + slot pill when selected -->
                                            <span v-if="selectedClass" class="flex w-full items-center justify-between gap-2 pr-1">
                                                <span class="truncate text-sm">{{ selectedClass.name }}</span>
                                                <span
                                                    v-if="selectedClass.capacity > 0"
                                                    :class="[
                                                        'shrink-0 rounded-full px-2 py-0.5 text-xs font-medium leading-none',
                                                        selectedClass.enrolled_count / selectedClass.capacity >= 0.8
                                                            ? 'bg-amber-500/10 text-amber-600'
                                                            : 'bg-emerald-500/10 text-emerald-600',
                                                    ]"
                                                >
                                                    {{ selectedClass.capacity - selectedClass.enrolled_count }}/{{ selectedClass.capacity }} left
                                                </span>
                                                <span v-else class="shrink-0 rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">
                                                    No limit
                                                </span>
                                            </span>
                                            <SelectValue v-else placeholder="Select a class…" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <div v-if="academicClasses.length === 0" class="px-3 py-4 text-center text-sm text-muted-foreground">
                                                No classes available for this session.
                                            </div>
                                            <SelectItem
                                                v-for="cls in academicClasses"
                                                :key="cls.id"
                                                :value="String(cls.id)"
                                                :disabled="cls.capacity > 0 && cls.enrolled_count >= cls.capacity"
                                                :class="cls.capacity > 0 && cls.enrolled_count >= cls.capacity ? 'opacity-50' : ''"
                                            >
                                                <div class="flex w-full items-center justify-between gap-6">
                                                    <span :class="cls.capacity > 0 && cls.enrolled_count >= cls.capacity ? 'line-through' : ''">
                                                        {{ cls.name }}
                                                    </span>
                                                    <span
                                                        v-if="cls.capacity > 0"
                                                        :class="[
                                                            'shrink-0 rounded-full px-1.5 py-0.5 text-xs font-medium leading-none',
                                                            cls.enrolled_count >= cls.capacity
                                                                ? 'bg-destructive/10 text-destructive'
                                                                : cls.enrolled_count / cls.capacity >= 0.8
                                                                    ? 'bg-amber-500/10 text-amber-600'
                                                                    : 'bg-emerald-500/10 text-emerald-600',
                                                        ]"
                                                    >
                                                        <template v-if="cls.enrolled_count >= cls.capacity">Full</template>
                                                        <template v-else>{{ cls.capacity - cls.enrolled_count }}/{{ cls.capacity }} left</template>
                                                    </span>
                                                </div>
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>

                                    <!-- Availability hint beneath trigger -->
                                    <p v-if="selectedClass && selectedClass.capacity > 0" class="text-xs text-muted-foreground">
                                        {{ selectedClass.enrolled_count }} enrolled · {{ selectedClass.capacity - selectedClass.enrolled_count }} slot(s) remaining
                                    </p>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium">
                                        Acceptance Deadline <span class="text-muted-foreground text-xs">(optional)</span>
                                    </label>
                                    <Input
                                        v-model="offerDeadline"
                                        type="date"
                                        :min="new Date().toISOString().split('T')[0]"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium">
                                        Notes <span class="text-muted-foreground text-xs">(optional)</span>
                                    </label>
                                    <Textarea
                                        v-model="offerNotes"
                                        :rows="2"
                                        placeholder="Any notes for the admission record…"
                                        class="resize-none"
                                    />
                                </div>
                            </div>
                            <AlertDialogFooter>
                                <AlertDialogCancel>Cancel</AlertDialogCancel>
                                <AlertDialogAction
                                    :disabled="offerForm.processing || !offerAcademicClassId"
                                    @click="submitOffer"
                                >
                                    <GraduationCap class="mr-2 h-4 w-4" />
                                    {{ offerForm.processing ? 'Processing…' : 'Yes, Offer Admission' }}
                                </AlertDialogAction>
                            </AlertDialogFooter>
                        </AlertDialogContent>
                    </AlertDialog>
                    </template>

                    <!-- View Admission — shown once an admission record exists -->
                    <Link v-if="application.admission" :href="admissionShow.url({ admission: application.admission.uuid })">
                        <Button variant="secondary" size="sm" class="gap-1.5">
                            <GraduationCap class="h-3.5 w-3.5" /> View Admission
                        </Button>
                    </Link>

                    <!-- Reject Application -->
                    <AlertDialog v-if="application.status !== 'approved' && application.status !== 'rejected'">
                        <AlertDialogTrigger as-child>
                            <Button variant="destructive" size="sm">
                                <XCircle class="mr-2 h-3.5 w-3.5" /> Reject Application
                            </Button>
                        </AlertDialogTrigger>
                        <AlertDialogContent>
                            <AlertDialogHeader>
                                <AlertDialogTitle>Reject Application?</AlertDialogTitle>
                                <AlertDialogDescription>
                                    This will permanently reject the application for
                                    <strong>{{ application.first_name }} {{ application.last_name }}</strong>.
                                    This action cannot be undone.
                                </AlertDialogDescription>
                            </AlertDialogHeader>
                            <div class="space-y-1.5 px-1 pb-2">
                                <label class="text-sm font-medium">
                                    Reason <span class="text-muted-foreground text-xs">(optional)</span>
                                </label>
                                <Textarea
                                    v-model="rejectReason"
                                    :rows="3"
                                    placeholder="Enter reason for rejection…"
                                    class="resize-none"
                                />
                            </div>
                            <AlertDialogFooter>
                                <AlertDialogCancel>Cancel</AlertDialogCancel>
                                <AlertDialogAction
                                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                    :disabled="rejectForm.processing"
                                    @click="submitReject"
                                >
                                    <XCircle class="mr-2 h-4 w-4" />
                                    {{ rejectForm.processing ? 'Processing…' : 'Yes, Reject Application' }}
                                </AlertDialogAction>
                            </AlertDialogFooter>
                        </AlertDialogContent>
                    </AlertDialog>
                </div>
            </div>
        </div>

        <!-- Body -->
        <div class="grid gap-5 md:grid-cols-3">

            <!-- Main column -->
            <div class="space-y-5 md:col-span-2">

                <!-- Tabbed details card -->
                <Tabs default-value="personal" class="w-full">
                    <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                        <div class="border-b px-1">
                            <TabsList class="h-11 gap-0 bg-transparent p-0">
                                <TabsTrigger
                                    value="personal"
                                    class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                                >
                                    Personal
                                </TabsTrigger>
                                <TabsTrigger
                                    value="guardian"
                                    class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                                >
                                    Guardian
                                </TabsTrigger>
                                <TabsTrigger
                                    value="admission"
                                    class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                                >
                                    Admission
                                </TabsTrigger>
                                <TabsTrigger
                                    value="documents"
                                    class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                                >
                                    Documents
                                    <span v-if="(application.documents?.length ?? 0) > 0" class="ml-1.5 rounded-full bg-primary/10 px-1.5 py-0.5 text-xs font-medium text-primary">{{ application.documents!.length }}</span>
                                </TabsTrigger>
                            </TabsList>
                        </div>

                        <!-- Personal tab -->
                        <TabsContent value="personal" class="m-0 p-5">
                            <dl class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Email</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.email ?? '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Phone</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.phone ?? '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Gender</dt>
                                    <dd class="mt-0.5 text-sm capitalize">{{ application.gender ?? '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Date of Birth</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.date_of_birth ? new Date(application.date_of_birth + 'T00:00:00').toLocaleDateString() : '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Nationality</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.nationality ?? '—' }}</dd>
                                </div>
                                <div v-if="application.address" class="rounded-lg bg-muted/50 px-3 py-2.5 sm:col-span-2">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Address</dt>
                                    <dd class="mt-0.5 whitespace-pre-wrap text-sm">{{ application.address }}</dd>
                                </div>
                            </dl>
                        </TabsContent>

                        <!-- Guardian tab -->
                        <TabsContent value="guardian" class="m-0 p-5">
                            <dl class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Name</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.guardian_name ?? '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Relationship</dt>
                                    <dd class="mt-0.5 text-sm capitalize">
                                        {{ guardianRelationships.find((r) => r.value === application.guardian_relationship)?.label ?? application.guardian_relationship ?? '—' }}
                                    </dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Phone</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.guardian_phone ?? '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Email</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.guardian_email ?? '—' }}</dd>
                                </div>
                            </dl>
                        </TabsContent>

                        <!-- Admission tab -->
                        <TabsContent value="admission" class="m-0 p-5">
                            <dl class="grid gap-3 sm:grid-cols-2">
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Reference Code</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-semibold">{{ application.reference_code }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Class</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.school_class ? `${application.school_class.name} (${application.school_class.code})` : '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Academic Session</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.academic_session?.name ?? '—' }}</dd>
                                </div>
                                <div class="rounded-lg bg-muted/50 px-3 py-2.5">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Submitted At</dt>
                                    <dd class="mt-0.5 text-sm">{{ application.submitted_at ? new Date(application.submitted_at).toLocaleString() : '—' }}</dd>
                                </div>
                                <div v-if="application.notes" class="rounded-lg bg-muted/50 px-3 py-2.5 sm:col-span-2">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Notes</dt>
                                    <dd class="mt-0.5 whitespace-pre-wrap text-sm">{{ application.notes }}</dd>
                                </div>
                            </dl>

                            <!-- Previous school sub-section -->
                            <template v-if="application.previous_school_name || application.previous_class || application.previous_school_address">
                                <p class="mb-3 mt-5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Previous School</p>
                                <dl class="grid gap-3 sm:grid-cols-2">
                                    <div v-if="application.previous_school_name" class="rounded-lg bg-muted/50 px-3 py-2.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">School Name</dt>
                                        <dd class="mt-0.5 text-sm">{{ application.previous_school_name }}</dd>
                                    </div>
                                    <div v-if="application.previous_class" class="rounded-lg bg-muted/50 px-3 py-2.5">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Last Class</dt>
                                        <dd class="mt-0.5 text-sm">{{ application.previous_class }}</dd>
                                    </div>
                                    <div v-if="application.previous_school_address" class="rounded-lg bg-muted/50 px-3 py-2.5 sm:col-span-2">
                                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Address</dt>
                                        <dd class="mt-0.5 whitespace-pre-wrap text-sm">{{ application.previous_school_address }}</dd>
                                    </div>
                                </dl>
                            </template>
                        </TabsContent>

                        <!-- Documents tab -->
                        <TabsContent value="documents" class="m-0 p-5">
                            <EntityDocuments
                                :documents="application.documents ?? []"
                                :requirements="requirements"
                                :documentable-type="documentableType"
                                :documentable-id="application.id"
                                :can-manage="true"
                                :can-upload="true"
                                :show-header="false"
                            />
                        </TabsContent>
                    </div>
                </Tabs>

                <!-- Reviews -->
                <ReviewCard
                    :reviews="application.reviews"
                    :store-endpoint="applications.reviews.store.url({ application: application.uuid })"
                    title="Reviews"
                    description="Staff notes and feedback on this application"
                    empty-state-message="No reviews yet"
                    empty-state-sub-message="Be the first to add a review for this application"
                />
            </div>

            <!-- Sidebar -->
            <div class="space-y-4">

                <!-- Status widget -->
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="flex items-center justify-between border-b px-4 py-3">
                        <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Current Status</span>
                        <Badge :variant="statusVariant(application.status)" class="text-xs">{{ statusLabel(application.status) }}</Badge>
                    </div>
                    <div class="space-y-3 p-4">
                        <p v-if="application.status_at" class="text-xs text-muted-foreground">
                            Updated {{ new Date(application.status_at).toLocaleDateString() }}
                            <span v-if="application.status_changed_by"> by {{ application.status_changed_by.name }}</span>
                        </p>
                        <Button v-if="application.status !== 'approved' && application.status !== 'rejected'" variant="outline" size="sm" class="w-full" @click="statusDialogOpen = true">
                            <RefreshCw class="mr-2 h-3.5 w-3.5" /> Change Status
                        </Button>
                    </div>
                </div>

                <!-- Key details list -->
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-4 py-3">
                        <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Details</span>
                    </div>
                    <ul class="divide-y text-sm">
                        <li class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="text-muted-foreground">Ref</span>
                            <span class="font-mono text-xs font-medium">{{ application.reference_code }}</span>
                        </li>
                        <li class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="text-muted-foreground">Session</span>
                            <span class="max-w-[120px] truncate text-right text-xs font-medium">{{ application.academic_session?.name ?? '—' }}</span>
                        </li>
                        <li class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="text-muted-foreground">Class</span>
                            <span class="max-w-[120px] truncate text-right text-xs font-medium">{{ application.school_class?.name ?? '—' }}</span>
                        </li>
                        <li class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="text-muted-foreground">Submitted</span>
                            <span class="text-xs font-medium">{{ application.submitted_at ? new Date(application.submitted_at).toLocaleDateString() : '—' }}</span>
                        </li>
                        <li v-if="application.submitted_by" class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="text-muted-foreground">By</span>
                            <span class="max-w-[120px] truncate text-right text-xs font-medium">{{ application.submitted_by.name }}</span>
                        </li>
                        <li v-if="application.student_profile" class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <span class="text-muted-foreground">Profile</span>
                            <Badge variant="default" class="text-xs">Enrolled</Badge>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </SchoolLayout>

    <!-- Change Status Dialog -->
    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="changeStatus.url({ application: application.uuid })"
        :current-status="application.status"
        :statuses="statuses"
        title="Change Application Status"
        :description="statusDialogDescription"
    />
</template>

<script setup lang="ts">
import applications, { index, changeStatus } from '@/routes/school/admission-management/applications';
import { show as admissionShow, grant } from '@/routes/school/admission-management/admissions';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import EntityDocuments from '@/components/EntityDocuments.vue';
import ReviewCard from '@/components/ReviewCard.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { GraduationCap, RefreshCw, XCircle } from 'lucide-vue-next';
import { ref, computed } from 'vue';

interface AcademicSession {
    id: number;
    name: string;
}

interface User {
    name: string;
}

interface StudentProfile {
    uuid: string;
}

interface AppDocument {
    id: number;
    uuid: string;
    name: string;
    original_name: string;
    mime_type: string;
    extension: string;
    size: number;
    human_size: string;
    category: string;
    visibility: string;
    description?: string;
    is_active: boolean;
    uploaded_by?: number;
    uploader?: { name: string };
    requirement?: { uuid: string; name: string };
    document_requirement_id?: number | null;
    created_at: string;
}

interface AppDocumentRequirement {
    id: number;
    uuid: string;
    name: string;
    description?: string;
    category: string;
    is_required: boolean;
    allow_multiple: boolean;
    accepted_types?: string[];
    max_size_kb?: number;
}

interface AdmissionApplication {
    id: number;
    uuid: string;
    reference_code: string;
    first_name: string;
    last_name: string;
    email?: string;
    phone?: string;
    gender?: string;
    date_of_birth?: string;
    nationality?: string;
    class_id?: number;
    school_class?: { id: number; name: string; code: string };
    previous_school_name?: string;
    previous_class?: string;
    previous_school_address?: string;
    guardian_name?: string;
    guardian_relationship?: string;
    guardian_phone?: string;
    guardian_email?: string;
    address?: string;
    notes?: string;
    status: string;
    status_at?: string;
    submitted_at?: string;
    academic_session?: AcademicSession;
    submitted_by?: User;
    status_changed_by?: User;
    student_profile?: StudentProfile;
    admission?: { uuid: string; admission_number: string };
    reviews?: { id?: number; uuid?: string; rating: number; message: string; created_at: string; reviewer?: { name?: string; avatar?: string } }[];
    documents?: AppDocument[];
}

interface SelectOption {
    value: string;
    label: string;
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
}

interface Props {
    application: AdmissionApplication;
    statuses: SelectOption[];
    genders: SelectOption[];
    guardianRelationships: SelectOption[];
    academicClasses: { id: number; name: string; capacity: number; enrolled_count: number }[];
    requirements: AppDocumentRequirement[];
    documentableType: string;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Applications', href: index.url() },
    { title: `${props.application.first_name} ${props.application.last_name}`, href: '#' },
];

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info' => {
    return (props.statuses.find((s) => s.value === status)?.variant as any) ?? 'secondary';
};
const statusLabel = (status: string) => props.statuses.find((s) => s.value === status)?.label ?? status;

const statusDialogOpen = ref(false);

const offerForm = ref({ processing: false });
const offerDeadline = ref<string>('');
const offerAcademicClassId = ref<string>('');
const offerNotes = ref<string>('');

const selectedClass = computed(() =>
    offerAcademicClassId.value
        ? props.academicClasses.find((c) => String(c.id) === offerAcademicClassId.value)
        : null,
);

const escapeHtml = (s: string) =>
    s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

const statusDialogDescription = computed(() => {
    const name = escapeHtml(`${props.application.first_name} ${props.application.last_name}`);
    return `Update status for <strong>${name}</strong>.`;
});
const rejectReason = ref('');
const rejectForm = ref({ processing: false });

const submitOffer = () => {
    offerForm.value.processing = true;
    router.post(
        grant.url({ application: props.application.uuid }),
        {
            acceptance_deadline:  offerDeadline.value || null,
            academic_class_id:    offerAcademicClassId.value ? Number(offerAcademicClassId.value) : null,
            notes:                offerNotes.value || null,
        },
        {
            onFinish: () => { offerForm.value.processing = false; },
        },
    );
};

const submitReject = () => {
    rejectForm.value.processing = true;
    router.patch(
        changeStatus.url({ application: props.application.uuid }),
        { status: 'rejected', reason: rejectReason.value || null },
        {
            onFinish: () => { rejectForm.value.processing = false; },
        },
    );
};
</script>
