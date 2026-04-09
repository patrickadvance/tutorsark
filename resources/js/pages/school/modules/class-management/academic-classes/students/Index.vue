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

        <!-- Context strip -->
        <Card>
            <CardContent class="p-4">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Class</dt>
                        <dd class="mt-0.5 text-sm font-semibold">{{ academicClass.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Session</dt>
                        <dd class="mt-0.5 text-sm">{{ academicClass.session?.name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Total Enrolled</dt>
                        <dd class="mt-0.5 text-sm font-semibold">{{ enrollments.total }}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Student</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Enrolled At</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="w-20 text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="enrollments.data.length === 0">
                            <TableCell colspan="5" class="py-12 text-center">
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
                                <Badge :variant="enrollmentStatusVariant(enr.status)">{{ capitalize(enr.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Link :href="studentShow.url({ academic_student: enr.uuid })">
                                        <Button variant="ghost" size="sm" class="h-8 w-8 p-0" title="View student">
                                            <Eye class="h-4 w-4" />
                                        </Button>
                                    </Link>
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

</template>

<script setup lang="ts">
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { show as studentShow } from '@/routes/school/student-management/academic-students';
import EnrolStudentDialog from './partials/EnrolStudentDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Eye, GraduationCap, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface EnrolledStudent {
    uuid: string;
    status: string;
    enrolled_at?: string;
    user?: { id: number; name: string; email: string };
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
    variant?: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning' | 'info';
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
            href: sessionShow.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Students', href: '#' },
]);

const enrollDialogOpen = ref(false);

const openEnroll = () => { enrollDialogOpen.value = true; };

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const enrollmentStatusVariant = (status: string): 'success' | 'secondary' | 'destructive' | 'outline' => {
    const map: Record<string, 'success' | 'secondary' | 'destructive' | 'outline'> = {
        enrolled: 'success', withdrawn: 'destructive', transferred: 'secondary',
        promoted: 'outline', graduated: 'outline',
    };
    return map[status] ?? 'outline';
};

</script>
