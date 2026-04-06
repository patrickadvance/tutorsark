<template>
    <SchoolLayout
        container
        :title="`${enrollment.user?.name ?? 'Student'} – Profile`"
        class="space-y-6"
        :breadcrumbs="breadcrumbs"
    >
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ enrollment.user?.name ?? '—' }}
                </h2>
                <p class="text-muted-foreground">{{ enrollment.user?.email ?? '' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Badge :variant="statusVariant(enrollment.status)" class="h-7 px-3 text-sm">
                    {{ enrollment.status }}
                </Badge>
            </div>
        </div>

        <!-- Info cards row -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <!-- Enrollment info -->
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Enrollment</CardTitle>
                </CardHeader>
                <CardContent class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Class</span>
                        <span class="font-medium">{{ academicClass?.name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Session</span>
                        <span class="font-medium">{{ academicClass?.session?.name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Enrolled</span>
                        <span class="font-medium">{{ enrollment.enrolled_at ?? '—' }}</span>
                    </div>
                </CardContent>
            </Card>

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
                            <Badge
                                variant="outline"
                                :class="enrollment.id_card.is_active ? 'text-green-700 border-green-400' : 'text-destructive border-destructive/40'"
                                class="text-xs"
                            >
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
</template>

<script setup lang="ts">
import { fees as feesRoute } from '@/routes/school/student-management/academic-students';
import { index as studentsIndex } from '@/routes/school/class-management/academic-classes/students';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Download, Receipt } from 'lucide-vue-next';
import { computed } from 'vue';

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
            href: classesIndex.url({ session: props.academicClass.session.uuid }),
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

// ── Helpers ───────────────────────────────────────────────────────────────────

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    const map: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        enrolled: 'default', withdrawn: 'destructive', transferred: 'secondary',
        promoted: 'outline', graduated: 'outline',
    };
    return map[status] ?? 'outline';
};
</script>
