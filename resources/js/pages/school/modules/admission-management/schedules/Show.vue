<template>
    <Head :title="schedule.name" />

    <SchoolLayout container :title="schedule.name" class="space-y-4" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight sm:text-2xl">{{ schedule.name }}</h2>
                    <Badge :variant="schedule.is_active ? 'default' : 'secondary'">
                        {{ schedule.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </div>
                <p class="mt-0.5 font-mono text-sm text-muted-foreground">{{ schedule.slug }}</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a :href="applyUrl" target="_blank">
                    <Button variant="outline" size="sm">
                        <ExternalLink class="mr-2 h-4 w-4" /> Public Form
                    </Button>
                </a>
                <Button size="sm" @click="router.visit(editRoute.url({ schedule: schedule.uuid }))">
                    <Pencil class="mr-2 h-4 w-4" /> Edit
                </Button>
                <Button
                    size="sm"
                    :variant="schedule.is_active ? 'secondary' : 'default'"
                    @click="toggleActive"
                >
                    {{ schedule.is_active ? 'Deactivate' : 'Activate' }}
                </Button>
            </div>
        </div>

        <!-- Details grid -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <Users class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Applications</p>
                        <p class="text-2xl font-bold">{{ applications.total }}</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <CalendarDays class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Opens</p>
                        <p class="text-sm font-semibold">{{ formatDate(schedule.opens_at) }}</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <CalendarX class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Closes</p>
                        <p class="text-sm font-semibold">{{ schedule.closes_at ? formatDate(schedule.closes_at) : 'No deadline' }}</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center gap-3 p-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <Banknote class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Application Fee</p>
                        <p class="text-sm font-semibold">{{ schedule.application_fee ? formatAmount(Number(schedule.application_fee)) : 'Free' }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Description + instructions -->
        <div v-if="schedule.description || schedule.fee_payment_instructions" class="grid gap-4 sm:grid-cols-2">
            <Card v-if="schedule.description">
                <CardHeader class="pb-2"><CardTitle class="text-sm font-semibold">Description</CardTitle></CardHeader>
                <CardContent class="pt-0"><p class="whitespace-pre-line text-sm text-muted-foreground">{{ schedule.description }}</p></CardContent>
            </Card>
            <Card v-if="schedule.fee_payment_instructions">
                <CardHeader class="pb-2"><CardTitle class="text-sm font-semibold">Payment Instructions</CardTitle></CardHeader>
                <CardContent class="pt-0"><p class="whitespace-pre-line text-sm text-muted-foreground">{{ schedule.fee_payment_instructions }}</p></CardContent>
            </Card>
        </div>

        <!-- Applications table -->
        <Card>
            <CardHeader class="pb-2">
                <CardTitle class="text-base">Applications</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Applicant</TableHead>
                            <TableHead>Ref Code</TableHead>
                            <TableHead>Class</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Submitted</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="applications.data.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">No applications yet.</TableCell>
                        </TableRow>
                        <TableRow
                            v-for="app in applications.data"
                            :key="app.uuid"
                            class="cursor-pointer hover:bg-muted/40"
                            @click="goToApp(app.uuid)"
                        >
                            <TableCell class="font-medium">{{ app.first_name }} {{ app.last_name }}</TableCell>
                            <TableCell class="font-mono text-xs text-muted-foreground">{{ app.reference_code }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ app.school_class?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(app.status)">{{ statusLabel(app.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ formatDate(app.submitted_at) }}</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="applications.last_page > 1" class="flex justify-end gap-2">
            <button
                v-for="link in applications.links"
                :key="link.label"
                type="button"
                :disabled="!link.url"
                :class="[
                    'inline-flex h-9 items-center justify-center rounded-md border border-input bg-background px-3 text-sm shadow-sm transition-colors hover:bg-accent hover:text-accent-foreground disabled:pointer-events-none disabled:opacity-50',
                    link.active ? 'font-bold' : 'font-normal',
                ]"
                @click="link.url && router.visit(link.url, { preserveScroll: true })"
                v-html="link.label"
            />
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router } from '@inertiajs/vue3';
import { show as appShow } from '@/routes/school/admission-management/applications';
import { edit as editRoute, toggleActive as toggleActiveRoute } from '@/routes/school/admission-management/schedules';
import { Banknote, CalendarDays, CalendarX, ExternalLink, Pencil, Users } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

interface Schedule {
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    academic_session: { id: number; name: string } | null;
    opens_at: string;
    closes_at: string | null;
    capacity: number | null;
    application_fee: string | null;
    bank_account_id: number | null;
    fee_payment_instructions: string | null;
    is_active: boolean;
}

interface Application {
    uuid: string;
    first_name: string;
    last_name: string;
    reference_code: string;
    status: string;
    submitted_at: string;
    school_class: { name: string } | null;
}

interface Props {
    schedule: Schedule;
    applications: { data: Application[]; links: { url: string | null; label: string; active: boolean }[]; last_page: number; total: number };
    statuses: { value: string; label: string; variant: string }[];
    applyUrl: string;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Admission Schedules', href: '#' },
    { title: props.schedule.name, href: '#' },
];

function statusLabel(val: string): string {
    return props.statuses.find((s) => s.value === val)?.label ?? val;
}
function statusVariant(val: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    return (props.statuses.find((s) => s.value === val)?.variant as any) ?? 'secondary';
}

function goToApp(uuid: string) {
    router.visit(appShow.url({ application: uuid }));
}

function toggleActive() {
    router.patch(toggleActiveRoute.url({ schedule: props.schedule.uuid }), {}, { preserveScroll: true });
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}

function formatAmount(amount: number): string {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);
}
</script>
