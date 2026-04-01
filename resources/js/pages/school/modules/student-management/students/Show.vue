<template>
    <SchoolLayout container :title="studentProfile.user?.name ?? 'Student Profile'" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                {{ studentProfile.user?.name ?? 'Student Profile' }}
            </h2>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <Button variant="outline" @click="openEdit">
                    <Edit class="mr-2 h-4 w-4" />
                    Edit
                </Button>
                <Button variant="outline" @click="openStatusDialog">
                    <RefreshCw class="mr-2 h-4 w-4" />
                    Change Status
                </Button>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            <!-- Main details -->
            <div class="space-y-6 md:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Student Details</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Name</p>
                            <p class="text-sm">{{ studentProfile.user?.name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Email</p>
                            <p class="text-sm">{{ studentProfile.user?.email ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Admission No</p>
                            <Badge variant="outline" class="font-mono">{{ studentProfile.admission_number || '—' }}</Badge>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Admission Date</p>
                            <p class="text-sm">{{ studentProfile.admission_date ? new Date(studentProfile.admission_date).toLocaleDateString() : '—' }}</p>
                        </div>
                        <div v-if="studentProfile.notes" class="sm:col-span-2">
                            <p class="text-sm font-medium text-muted-foreground">Notes</p>
                            <p class="whitespace-pre-line text-sm">{{ studentProfile.notes }}</p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Guardians -->
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between">
                        <CardTitle>Guardians</CardTitle>
                        <Button size="sm" variant="outline" @click="openAddGuardian">
                            <UserPlus class="mr-2 h-4 w-4" />
                            Add Guardian
                        </Button>
                    </CardHeader>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Name</TableHead>
                                    <TableHead>Relationship</TableHead>
                                    <TableHead>Email</TableHead>
                                    <TableHead>Primary</TableHead>
                                    <TableHead class="text-right">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="!studentProfile.guardians?.length">
                                    <TableCell colspan="5" class="py-8 text-center text-muted-foreground">
                                        No guardians added yet.
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="g in studentProfile.guardians" :key="g.uuid">
                                    <TableCell class="font-medium">{{ g.guardian?.name ?? '—' }}</TableCell>
                                    <TableCell class="capitalize">{{ g.relationship ?? '—' }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{ g.guardian?.email ?? '—' }}</TableCell>
                                    <TableCell>
                                        <Badge v-if="g.is_primary" variant="default">Primary</Badge>
                                        <span v-else class="text-muted-foreground text-sm">—</span>
                                    </TableCell>
                                    <TableCell class="text-right">
                                        <div class="flex justify-end gap-1">
                                            <Button variant="ghost" size="sm" title="View user" as-child>
                                                <Link :href="show.url({ user: g.guardian_id })">
                                                    <ExternalLink class="h-4 w-4" />
                                                </Link>
                                            </Button>
                                            <Button variant="ghost" size="sm" @click="openEditGuardian(g)">
                                                <Edit class="h-4 w-4" />
                                            </Button>
                                            <Button variant="ghost" size="sm" class="text-destructive hover:text-destructive" @click="removeGuardian(g)">
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <!-- Academic Enrollments -->
                <Card>
                    <CardHeader>
                        <CardTitle>Academic Enrollments</CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Class</TableHead>
                                    <TableHead>Enrolled At</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>ID Card</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="!studentProfile.academic_students?.length">
                                    <TableCell colspan="4" class="py-8 text-center text-muted-foreground">
                                        Not enrolled in any class.
                                    </TableCell>
                                </TableRow>
                                <TableRow v-for="enr in studentProfile.academic_students" :key="enr.uuid">
                                    <TableCell class="font-medium">{{ enr.academic_class?.name ?? '—' }}</TableCell>
                                    <TableCell class="text-sm text-muted-foreground">
                                        {{ enr.enrolled_at ? new Date(enr.enrolled_at).toLocaleDateString() : '—' }}
                                    </TableCell>
                                    <TableCell>
                                        <Badge :variant="enrollmentStatusVariant(enr.status)">{{ enr.status }}</Badge>
                                    </TableCell>
                                    <TableCell>
                                        <Button v-if="enr.id_card" variant="outline" size="sm" as-child>
                                            <a :href="downloadIdCard.url({ idCard: enr.id_card.uuid })">
                                                <Download class="mr-1.5 h-3.5 w-3.5" />
                                                Download ID
                                            </a>
                                        </Button>
                                        <Button v-else variant="outline" size="sm" :disabled="issuingCard === enr.uuid" @click="issueCard(enr.uuid)">
                                            <Loader2 v-if="issuingCard === enr.uuid" class="mr-1.5 h-3.5 w-3.5 animate-spin" />
                                            <CreditCard v-else class="mr-1.5 h-3.5 w-3.5" />
                                            Issue Card
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <!-- Documents -->
                <EntityDocuments
                    :documents="documents"
                    :requirements="documentRequirements"
                    :documentable-type="'App\\Modules\\School\\StudentManagement\\Models\\StudentProfile'"
                    :documentable-id="studentProfile.id"
                    :can-manage="true"
                />
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Quick Info</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted-foreground">Status</span>
                            <Badge :variant="statusVariant(studentProfile.status)">{{ statusLabel(studentProfile.status) }}</Badge>
                        </div>
                        <Separator />
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted-foreground">Admission No</span>
                            <span class="font-mono text-sm font-medium">{{ studentProfile.admission_number || '—' }}</span>
                        </div>
                        <Separator />
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted-foreground">Guardians</span>
                            <span class="text-sm">{{ studentProfile.guardians?.length ?? 0 }}</span>
                        </div>
                        <Separator />
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-muted-foreground">Last Updated</span>
                            <span class="text-sm">{{ new Date(studentProfile.updated_at).toLocaleDateString() }}</span>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </SchoolLayout>

    <StudentFormDialog
        v-model:open="dialogOpen"
        :student-profile="studentProfile"
    />

    <GuardianDialog
        v-model:open="guardianDialogOpen"
        :student-uuid="studentProfile.uuid"
        :relationships="guardianRelationships"
        :guardian="editingGuardian ?? undefined"
        :exclude-guardian-ids="existingGuardianIds"
    />

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="changeStatus.url({ student: studentProfile.uuid })"
        :current-status="studentProfile.status"
        :statuses="statuses"
        title="Change Student Status"
        :description="`Update the status for <strong>${studentProfile.user?.name ?? 'this student'}</strong>.`"
    />
</template>

<script setup lang="ts">
import { changeStatus } from '@/routes/school/student-management/students';
import { show } from '@/routes/school/user-management/users';
import { destroy as destroyGuardian } from '@/routes/school/student-management/guardians';
import { issue as issueForStudent } from '@/routes/school/id-card-management/academic-students';
import { download as downloadIdCard } from '@/routes/school/id-card-management/id-cards';
import EntityDocuments from '@/components/EntityDocuments.vue';
import StudentFormDialog from './partials/StudentFormDialog.vue';
import GuardianDialog from './partials/GuardianDialog.vue';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { router } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { CreditCard, Download, Edit, ExternalLink, Loader2, RefreshCw, Trash2, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface User { id: number; name: string; email: string; }
interface Guardian {
    uuid: string;
    guardian_id: number;
    relationship?: string;
    is_primary?: boolean;
    notes?: string;
    guardian?: User;
}
interface AcademicClass { uuid: string; name: string; }
interface IdCardSummary { uuid: string; card_number: string; is_active: boolean; status: string; }
interface AcademicStudent { uuid: string; status: string; enrolled_at?: string; academic_class?: AcademicClass; id_card?: IdCardSummary | null; }
interface StudentProfile {
    id: number;
    uuid: string;
    user_id: number;
    admission_number?: string;
    admission_date?: string;
    status: string;
    notes?: string;
    user?: User;
    guardians?: Guardian[];
    academic_students?: AcademicStudent[];
    updated_at: string;
}

interface SelectOption { value: string; label: string; variant?: 'default' | 'secondary' | 'destructive' | 'outline'; }

interface EntityDocument {
    id: number;
    uuid: string;
    name: string;
    original_name: string;
    mime_type: string;
    extension: string;
    size: number;
    human_size: string;
    document_requirement_id?: number;
    created_at: string;
    uploader?: { name: string };
}

interface DocumentRequirement {
    id: number;
    uuid: string;
    name: string;
    description?: string;
    is_required: boolean;
    allow_multiple: boolean;
    category: string;
}

interface Props {
    studentProfile: StudentProfile;
    statuses: SelectOption[];
    guardianRelationships: SelectOption[];
    documents: EntityDocument[];
    documentRequirements: DocumentRequirement[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Students', href: '/student-management/students' },
    { title: props.studentProfile.user?.name ?? 'Student Profile', href: '#' },
]);

const dialogOpen = ref(false);
const statusDialogOpen = ref(false);
const guardianDialogOpen = ref(false);
const editingGuardian = ref<Guardian | null>(null);

const existingGuardianIds = computed(() =>
    (props.studentProfile.guardians ?? []).map(g => g.guardian_id),
);

const issuingCard = ref<string | null>(null);

const openEdit = () => { dialogOpen.value = true; };
const openStatusDialog = () => { statusDialogOpen.value = true; };

function issueCard(studentUuid: string) {
    issuingCard.value = studentUuid;
    router.post(issueForStudent.url({ student: studentUuid }), {}, {
        preserveScroll: true,
        onFinish: () => { issuingCard.value = null; },
    });
}
const openAddGuardian = () => { editingGuardian.value = null; guardianDialogOpen.value = true; };
const openEditGuardian = (g: Guardian) => { editingGuardian.value = g; guardianDialogOpen.value = true; };

const removeGuardian = (g: Guardian) => {
    if (!confirm(`Remove ${g.guardian?.name ?? 'this guardian'} as guardian?`)) return;
    router.delete(destroyGuardian.url({ student: props.studentProfile.uuid, guardian: g.uuid }), {
        preserveScroll: true,
    });
};

const statusVariant = (status: string) => {
    const map: Record<string, string> = {
        active: 'default', 'on-leave': 'secondary', suspended: 'destructive',
        expelled: 'destructive', graduated: 'outline', transferred: 'outline', withdrawn: 'outline',
    };
    return (map[status] ?? 'outline') as 'default' | 'secondary' | 'destructive' | 'outline';
};
const statusLabel = (status: string) => props.statuses.find(s => s.value === status)?.label ?? status;
const enrollmentStatusVariant = (status: string) => {
    const map: Record<string, string> = { enrolled: 'default', withdrawn: 'destructive', transferred: 'secondary', promoted: 'outline', graduated: 'outline' };
    return (map[status] ?? 'outline') as 'default' | 'secondary' | 'destructive' | 'outline';
};
</script>
