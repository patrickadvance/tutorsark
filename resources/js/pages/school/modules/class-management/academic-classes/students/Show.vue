<template>
    <SchoolLayout
        container
        :title="`${enrollment.user?.name ?? 'Student'} – Profile`"
        class="space-y-6"
        :breadcrumbs="breadcrumbs"
    >
        <!-- Hero card -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-primary/10 ring-2 ring-primary/20">
                        <UserRound class="h-7 w-7 text-primary" />
                    </div>
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold leading-tight tracking-tight">{{ enrollment.user?.name ?? '—' }}</h2>
                            <Badge :variant="statusVariant(enrollment.status)">{{ capitalize(enrollment.status) }}</Badge>
                        </div>
                        <p class="text-sm text-muted-foreground">{{ enrollment.user?.email ?? '' }}</p>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                            <span v-if="academicClass">Class: <span class="font-medium text-foreground">{{ academicClass.name }}</span></span>
                            <span v-if="academicClass?.session">Session: <span class="font-medium text-foreground">{{ academicClass.session.name }}</span></span>
                            <span v-if="enrollment.enrolled_at">Enrolled: <span class="font-medium text-foreground">{{ formatDate(enrollment.enrolled_at) }}</span></span>
                        </div>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <Button variant="outline" size="sm" @click="openChangeStatus">
                        <RefreshCw class="mr-1.5 h-3.5 w-3.5" />
                        Change Status
                    </Button>
                </div>
            </div>
        </div>

        <!-- Info cards -->
        <div class="grid gap-4 sm:grid-cols-2">
            <!-- ID Card -->
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">ID Card</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <template v-if="enrollment.id_card">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Card No.</span>
                            <span class="font-mono font-medium">{{ enrollment.id_card.card_number }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Status</span>
                            <Badge :variant="enrollment.id_card.is_active ? 'success' : 'secondary'" class="text-xs">
                                {{ enrollment.id_card.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </div>
                        <a :href="enrollment.id_card.download_url" target="_blank">
                            <Button variant="outline" size="sm" class="w-full">
                                <Download class="mr-2 h-4 w-4" />
                                Download ID Card
                            </Button>
                        </a>
                    </template>
                    <p v-else class="text-muted-foreground italic">No ID card issued.</p>
                </CardContent>
            </Card>

            <!-- Fees nav card -->
            <Link
                v-if="firstTermUuid"
                :href="feesRoute.url({ academic_student: enrollment.uuid, term: firstTermUuid })"
                class="group block"
            >
                <Card class="h-full transition-shadow hover:shadow-md">
                    <CardHeader>
                        <div class="flex items-start justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10">
                                <Receipt class="h-5 w-5 text-primary" />
                            </div>
                            <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        <CardTitle class="mt-3">Fees</CardTitle>
                        <CardDescription>View and manage fee records</CardDescription>
                    </CardHeader>
                </Card>
            </Link>
        </div>
    </SchoolLayout>

    <ChangeStatusDialog
        v-model:open="changeStatusOpen"
        :submit-url="changeStatusUrl"
        :current-status="enrollment.status"
        :statuses="enrollmentStatuses"
        title="Change Enrollment Status"
        :description="`Update enrollment status for <strong>${enrollment.user?.name ?? 'this student'}</strong>.`"
    />
</template>

<script setup lang="ts">
import { changeStatus as enrollChangeStatus } from '@/routes/school/student-management/academic-students';
import { fees as feesRoute } from '@/routes/school/student-management/academic-students';
import { index as studentsIndex } from '@/routes/school/class-management/academic-classes/students';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Download, Receipt, RefreshCw, UserRound } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface Enrollment {
    uuid: string;
    status: string;
    enrolled_at: string | null;
    user: { id: number; name: string; email: string } | null;
    id_card: {
        uuid: string;
        card_number: string;
        is_active: boolean;
        download_url: string;
    } | null;
}

interface AcademicClass {
    id: number;
    uuid: string;
    name: string;
    session: { id: number; uuid: string; name: string } | null;
}

interface Props {
    enrollment: Enrollment;
    academicClass: AcademicClass | null;
    enrollmentStatuses: { value: string; label: string }[];
    firstTermUuid: string | null;
}

const props = defineProps<Props>();

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs = computed<BreadcrumbItem[]>(() => {
    const items: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Academic Sessions', href: '/session-management/sessions' },
    ];

    if (props.academicClass?.session) {
        items.push({
            title: props.academicClass.session.name,
            href: sessionShow.url({ session: props.academicClass.session.uuid }),
        });
    }

    if (props.academicClass) {
        items.push({
            title: props.academicClass.name,
            href: classShow.url({ academic_class: props.academicClass.uuid }),
        });
        items.push({
            title: 'Students',
            href: studentsIndex.url({ academic_class: props.academicClass.uuid }),
        });
    }

    items.push({ title: props.enrollment.user?.name ?? 'Student', href: '#' });

    return items;
});

const changeStatusOpen = ref(false);
const changeStatusUrl  = computed(() => enrollChangeStatus.url({ academic_student: props.enrollment.uuid }));

const openChangeStatus = () => { changeStatusOpen.value = true; };

// ── Helpers ───────────────────────────────────────────────────────────────────

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);
const formatDate  = (d: string | null) => d ? new Date(d).toLocaleDateString() : '—';

const statusVariant = (status: string): 'success' | 'secondary' | 'destructive' | 'outline' => {
    const map: Record<string, 'success' | 'secondary' | 'destructive' | 'outline'> = {
        enrolled: 'success', withdrawn: 'destructive', transferred: 'secondary',
        promoted: 'outline', graduated: 'outline',
    };
    return map[status] ?? 'outline';
};
</script>
