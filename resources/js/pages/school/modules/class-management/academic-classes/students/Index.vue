<template>
    <SchoolLayout container :title="`${academicClass.name} – Students`" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Enrolled Students</h2>
                <p class="text-muted-foreground">Students enrolled in {{ academicClass.name }}</p>
            </div>
            <Button @click="openEnroll">
                <Plus class="mr-2 h-4 w-4" />
                Enroll Student
            </Button>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Student</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Enrolled At</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>ID Card</TableHead>
                            <TableHead class="w-20 text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="enrollments.data.length === 0">
                            <TableCell colspan="6" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <GraduationCap class="h-8 w-8 text-muted-foreground/40" />
                                    <p class="text-sm text-muted-foreground">No students enrolled yet.</p>
                                    <Button variant="outline" size="sm" @click="openEnroll">
                                        <Plus class="mr-2 h-3.5 w-3.5" />
                                        Enroll Student
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="enr in enrollments.data" :key="enr.uuid" class="hover:bg-muted/30">
                            <TableCell class="font-medium">{{ enr.user?.name ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ enr.user?.email ?? '—' }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ enr.enrolled_at ? new Date(enr.enrolled_at).toLocaleDateString() : '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="enrollmentStatusVariant(enr.status)">{{ enr.status }}</Badge>
                            </TableCell>
                            <TableCell class="text-sm">
                                <template v-if="enr.id_card">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs text-muted-foreground">{{ enr.id_card.card_number }}</span>
                                        <Badge variant="outline" :class="enr.id_card.is_active ? 'text-green-700 border-green-400' : 'text-destructive border-destructive/40'" class="text-xs">
                                            {{ enr.id_card.is_active ? 'Active' : 'Inactive' }}
                                        </Badge>
                                        <a :href="enr.id_card.download_url" target="_blank" title="Download ID Card PDF">
                                            <Button variant="ghost" size="sm" class="h-7 w-7 p-0">
                                                <Download class="h-3.5 w-3.5" />
                                            </Button>
                                        </a>
                                    </div>
                                </template>
                                <span v-else class="text-xs text-muted-foreground italic">No card</span>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Change status" @click="openEnrollmentStatus(enr)">
                                        <RefreshCw class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="enrollments.total > enrollments.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ enrollments.from }}–{{ enrollments.to }} of {{ enrollments.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="enrollments.prev_page_url" :href="enrollments.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="enrollments.next_page_url" :href="enrollments.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>

    <EnrolStudentDialog
        v-model:open="enrollDialogOpen"
        :academic-class-id="academicClassId"
        :exclude-enrolled-in-session="props.academicClass.session?.id"
    />

    <ChangeStatusDialog
        v-model:open="enrollStatusDialogOpen"
        :submit-url="enrollStatusUrl"
        :current-status="enrollStatusTarget?.status ?? ''"
        :statuses="enrollmentStatuses"
        title="Change Enrollment Status"
        :description="`Update enrollment status for <strong>${enrollStatusTarget?.user?.name ?? 'this student'}</strong>.`"
    />
</template>

<script setup lang="ts">
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
import { changeStatus as enrollChangeStatus } from '@/routes/school/student-management/academic-students';
import EnrolStudentDialog from './partials/EnrolStudentDialog.vue';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { GraduationCap, Plus, RefreshCw, Download } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface EnrolledStudent {
    uuid: string;
    status: string;
    enrolled_at?: string;
    user?: { id: number; name: string; email: string };
    id_card?: {
        uuid: string;
        card_number: string;
        is_active: boolean;
        download_url: string;
    } | null;
}

interface Paginated<T> {
    data: T[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface SelectOption {
    value: string;
    label: string;
    variant?: 'default' | 'secondary' | 'destructive' | 'outline';
}

interface AcademicClass {
    id: number;
    uuid: string;
    name: string;
    session: { id: number; uuid: string; name: string } | null;
}

interface Props {
    academicClass: AcademicClass;
    enrollments: Paginated<EnrolledStudent>;
    enrollmentStatuses: SelectOption[];
}

const props = defineProps<Props>();

// Pass the integer academic class ID to pre-fill EnrolStudentDialog
const academicClassId = computed(() => props.academicClass.id);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
        href: classesIndex.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Students', href: '#' },
]);

const enrollDialogOpen       = ref(false);
const enrollStatusDialogOpen = ref(false);
const enrollStatusTarget     = ref<EnrolledStudent | null>(null);
const enrollStatusUrl        = computed(() =>
    enrollStatusTarget.value ? enrollChangeStatus.url({ academic_student: enrollStatusTarget.value.uuid }) : '',
);

const openEnroll = () => { enrollDialogOpen.value = true; };
const openEnrollmentStatus = (enr: EnrolledStudent) => {
    enrollStatusTarget.value     = enr;
    enrollStatusDialogOpen.value = true;
};

const enrollmentStatusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    const map: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        enrolled: 'default', withdrawn: 'destructive', transferred: 'secondary',
        promoted: 'outline', graduated: 'outline',
    };
    return map[status] ?? 'outline';
};
</script>
