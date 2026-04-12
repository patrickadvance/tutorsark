<template>
    <SchoolLayout
        container
        :title="`${enrollment.user?.name ?? 'Student'} – Profile`"
        class="space-y-6"
        :breadcrumbs="breadcrumbs"
    >
        <!-- Profile banner -->
        <Card class="overflow-hidden">

            <CardContent class="flex flex-col gap-5 p-6 sm:flex-row sm:items-start sm:justify-between">
                <!-- Left: avatar + info -->
                <div class="flex gap-5">
                    <Avatar class="h-20 w-20 shrink-0 rounded-2xl text-2xl">
                        <AvatarImage v-if="enrollment.user?.avatar" :src="enrollment.user.avatar" :alt="enrollment.user?.name" class="rounded-2xl" />
                        <AvatarFallback class="rounded-2xl bg-primary/10 font-bold text-primary ring-2 ring-primary/20">
                            {{ initials }}
                        </AvatarFallback>
                    </Avatar>

                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold leading-tight tracking-tight">{{ enrollment.user?.name ?? '—' }}</h2>
                            <Badge :variant="statusVariant(enrollment.status)">{{ capitalize(enrollment.status) }}</Badge>
                        </div>
                        <p class="text-sm text-muted-foreground">{{ enrollment.user?.email ?? '' }}</p>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-xs text-muted-foreground">
                            <span v-if="academicClass" class="flex items-center gap-1">
                                <GraduationCap class="h-3.5 w-3.5" />
                                <span class="font-medium text-foreground">{{ academicClass.name }}</span>
                            </span>
                            <span v-if="academicClass?.session" class="flex items-center gap-1">
                                <CalendarDays class="h-3.5 w-3.5" />
                                <span class="font-medium text-foreground">{{ academicClass.session.name }}</span>
                            </span>
                            <span v-if="enrollment.enrolled_at" class="flex items-center gap-1">
                                <CalendarCheck class="h-3.5 w-3.5" />
                                Enrolled <span class="font-medium text-foreground">{{ formatDate(enrollment.enrolled_at) }}</span>
                            </span>
                            <span v-if="enrollment.id_card" class="flex items-center gap-1.5">
                                <CreditCard class="h-3.5 w-3.5" />
                                <span class="font-mono font-medium text-foreground">{{ enrollment.id_card.card_number }}</span>
                                <Badge :variant="enrollment.id_card.is_active ? 'success' : 'secondary'" class="text-[10px]">
                                    {{ enrollment.id_card.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </span>
                            <span v-else class="flex items-center gap-1">
                                <CreditCard class="h-3.5 w-3.5" />
                                <span class="italic">No ID card</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Right: actions -->
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a v-if="enrollment.id_card" :href="enrollment.id_card.download_url" target="_blank">
                        <Button variant="outline" size="sm">
                            <Download class="mr-1.5 h-3.5 w-3.5" />
                            Download ID Card
                        </Button>
                    </a>
                    <Button variant="outline" size="sm" @click="openChangeStatus">
                        <RefreshCw class="mr-1.5 h-3.5 w-3.5" />
                        Change Status
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Info cards + Term Activities -->
        <div class="grid gap-4 lg:grid-cols-3">
            <!-- Left column: Communication Book -->
            <div class="lg:col-span-2">
                <Card>
                    <CardHeader class="border-b pb-3">
                        <CardTitle class="text-base">Term Activities</CardTitle>
                        <CardDescription>Fee records per term</CardDescription>
                    </CardHeader>
                    <CardContent class="p-0">
                        <p v-if="terms.length === 0" class="px-4 py-8 text-center text-sm text-muted-foreground">
                            No terms set up for this session yet.
                        </p>
                        <div v-else>
                            <div
                                v-for="term in terms"
                                :key="term.uuid"
                                class="flex items-center border-b px-4 py-3 last:border-0"
                            >
                                <span class="flex-1 text-sm font-medium">{{ term.name }}</span>
                                <div class="flex gap-1">
                                    <Link
                                        :href="feesRoute.url({ academic_student: enrollment.uuid, term: term.uuid })"
                                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors hover:bg-muted"
                                    >
                                        <Receipt class="h-3.5 w-3.5" />
                                        Fees
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right column: Term Activities -->
             <div>
                <!-- Communication Book -->
                <Link
                    :href="commBookRoute.url({ academic_student: enrollment.uuid })"
                    class="group block"
                >
                    <Card class="h-full transition-shadow hover:shadow-md">
                        <CardHeader>
                            <div class="flex items-start justify-between">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-500/10">
                                    <BookOpen class="h-5 w-5 text-emerald-600" />
                                </div>
                                <ChevronRight class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                            </div>
                            <CardTitle class="mt-3">Communication Book</CardTitle>
                            <CardDescription>Notes, achievements, and messages between school and home</CardDescription>
                        </CardHeader>
                    </Card>
                </Link>
            </div>
            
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
import { index as commBookRoute } from '@/routes/school/student-management/academic-students/communications';
import { index as studentsIndex } from '@/routes/school/class-management/academic-classes/students';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { BookOpen, CalendarCheck, CalendarDays, ChevronRight, CreditCard, Download, GraduationCap, Receipt, RefreshCw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface Enrollment {
    uuid: string;
    status: string;
    enrolled_at: string | null;
    user: { id: number; name: string; email: string; avatar?: string | null } | null;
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
    terms: { uuid: string; name: string }[];
}

const props = defineProps<Props>();

// ── Computed ──────────────────────────────────────────────────────────────────

const initials = computed(() => {
    const name = props.enrollment.user?.name ?? '';
    return name.split(' ').slice(0, 2).map(w => w[0]?.toUpperCase() ?? '').join('');
});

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
