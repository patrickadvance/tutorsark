<template>
    <SchoolLayout container :title="`${hostel.name} — Room ${hostelRoom.room_number} Allocations`" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Room {{ hostelRoom.room_number }} — Allocations</h2>
                <p class="text-muted-foreground">Students allocated to this room</p>
            </div>
            <Button v-if="canCreate" @click="openCreate">
                <UserPlus class="mr-2 h-4 w-4" />
                Allocate Student
            </Button>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Student</TableHead>
                            <TableHead>Session</TableHead>
                            <TableHead>Term</TableHead>
                            <TableHead>Bed</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="w-16" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="allocations.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">No allocations yet.</TableCell>
                        </TableRow>
                        <TableRow v-for="row in allocations.data" :key="row.uuid">
                            <TableCell>
                                <div class="font-medium">{{ row.student?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.student?.email }}</div>
                            </TableCell>
                            <TableCell>{{ row.academic_session?.name ?? '—' }}</TableCell>
                            <TableCell>{{ row.term?.name ?? '—' }}</TableCell>
                            <TableCell>{{ row.bed_number ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="(getStatusOption(row.status)?.variant ?? 'secondary') as any" class="text-xs">
                                    {{ getStatusOption(row.status)?.label ?? row.status }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Button
                                    v-if="canChangeStatus"
                                    variant="ghost"
                                    size="icon"
                                    class="h-7 w-7"
                                    title="Change Status"
                                    @click="openStatusChange(row)"
                                >
                                    <ArrowRightLeft class="h-3.5 w-3.5" />
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="allocations.total > allocations.data.length" class="flex justify-center gap-2">
            <Button variant="outline" size="sm" :disabled="!allocations.prev_page_url" @click="goToPage(allocations.current_page - 1)">
                Previous
            </Button>
            <span class="flex items-center px-2 text-sm text-muted-foreground">
                {{ allocations.from }}–{{ allocations.to }} of {{ allocations.total }}
            </span>
            <Button variant="outline" size="sm" :disabled="!allocations.next_page_url" @click="goToPage(allocations.current_page + 1)">
                Next
            </Button>
        </div>
    </SchoolLayout>

    <!-- ─── Allocate Student Dialog ───────────────────────────────────────────── -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Allocate Student</DialogTitle>
                <DialogDescription>Assign a student to room {{ hostelRoom.room_number }} for an academic session.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="space-y-1.5">
                    <Label>Student <span class="text-destructive">*</span></Label>
                    <Select v-model="form.user_id">
                        <SelectTrigger>
                            <SelectValue placeholder="Select student..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="s in students" :key="s.id" :value="String(s.id)">
                                {{ s.name }}
                                <span class="text-muted-foreground"> — {{ s.email }}</span>
                                <Badge v-if="s.is_allocated" variant="outline" class="ml-1 text-[10px]">allocated</Badge>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.user_id" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label>Academic Session <span class="text-destructive">*</span></Label>
                        <Select v-model="form.academic_session_id">
                            <SelectTrigger><SelectValue placeholder="Select session..." /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="session in academicSessions" :key="session.id" :value="String(session.id)">
                                    {{ session.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.academic_session_id" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Term</Label>
                        <Select v-model="form.term_id">
                            <SelectTrigger><SelectValue placeholder="Select term..." /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="term in filteredTerms" :key="term.id" :value="String(term.id)">
                                    {{ term.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.term_id" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label>Bed Number</Label>
                    <Input v-model="form.bed_number" placeholder="e.g. Bed 3" />
                    <InputError :message="form.errors.bed_number" />
                </div>

                <div class="space-y-1.5">
                    <Label>Notes</Label>
                    <Textarea v-model="form.notes" placeholder="Optional notes..." rows="2" />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Allocating…' : 'Allocate' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- ─── Change Status Dialog ──────────────────────────────────────────────── -->
    <ChangeStatusDialog
        v-if="statusTarget"
        :open="statusDialogOpen"
        :submit-url="allocationsChangeStatus.url({ allocation: statusTarget.uuid })"
        :current-status="statusTarget.status"
        :statuses="allocationStatuses"
        title="Change Allocation Status"
        :description="`Update the status for <strong>${statusTarget.student?.name ?? 'this allocation'}</strong>.`"
        @update:open="statusDialogOpen = $event"
    />
</template>

<script setup lang="ts">
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as allocationsIndex, store as allocationsStore } from '@/routes/school/hostel-management/allocations';
import { changeStatus as allocationsChangeStatus } from '@/routes/school/hostel-management/hostel-allocations';
import { index as hostelsIndex, show as hostelShow } from '@/routes/school/hostel-management/hostels';
import { index as roomsIndex } from '@/routes/school/hostel-management/hostel-rooms';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { ArrowRightLeft, Loader2, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface StudentRow {
    id: number;
    name: string;
    email: string;
    is_allocated: boolean;
}

interface SessionRow { id: number; uuid: string; name: string }
interface TermRow { id: number; uuid: string; name: string; academic_session_id: number }

interface AllocationRow {
    uuid: string;
    student?: { id: number; name: string; email: string } | null;
    academic_session?: { name: string } | null;
    term?: { name: string } | null;
    bed_number?: string | null;
    notes?: string | null;
    status: string;
}

interface Paginated<T> {
    data: T[];
    from: number; to: number; total: number;
    current_page: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

interface Props {
    hostel: { uuid: string; name: string };
    hostelRoom: { uuid: string; room_number: string };
    allocations: Paginated<AllocationRow>;
    allocationStatuses: StatusOption[];
    students: StudentRow[];
    academicSessions: SessionRow[];
    terms: TermRow[];
    canCreate: boolean;
    canChangeStatus: boolean;
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Hostels', href: hostelsIndex.url() },
    { title: props.hostel.name, href: hostelShow.url({ hostel: props.hostel.uuid }) },
    { title: 'Rooms', href: roomsIndex.url({ hostel: props.hostel.uuid }) },
    { title: `Room ${props.hostelRoom.room_number}`, href: '#' },
];

// ─── Create dialog ────────────────────────────────────────────────────────────
const dialogOpen = ref(false);

const form = useForm({
    user_id: '',
    academic_session_id: '',
    term_id: '',
    bed_number: '',
    notes: '',
});

const filteredTerms = computed(() =>
    props.terms.filter((t) => String(t.academic_session_id) === form.academic_session_id),
);

const openCreate = () => {
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const submit = () => {
    form
        .transform((d) => ({
            user_id: d.user_id,
            academic_session_id: d.academic_session_id,
            term_id: d.term_id || null,
            bed_number: d.bed_number || null,
            notes: d.notes || null,
        }))
        .post(allocationsStore.url({ hostel: props.hostel.uuid, hostel_room: props.hostelRoom.uuid }), {
            preserveScroll: true,
            onSuccess: () => { dialogOpen.value = false; },
        });
};

// ─── Change Status dialog ─────────────────────────────────────────────────────
const statusDialogOpen = ref(false);
const statusTarget = ref<AllocationRow | null>(null);

const openStatusChange = (row: AllocationRow) => {
    statusTarget.value = row;
    statusDialogOpen.value = true;
};

// ─── Pagination ───────────────────────────────────────────────────────────────
const goToPage = (page: number) =>
    router.get(allocationsIndex.url({ hostel: props.hostel.uuid, hostel_room: props.hostelRoom.uuid }), { page }, { preserveState: true });

// ─── Helpers ─────────────────────────────────────────────────────────────────
const getStatusOption = (v: string) => props.allocationStatuses.find((s) => s.value === v);
</script>
