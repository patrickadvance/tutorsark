<template>
    <SchoolLayout container title="ID Card Management" class="space-y-4" :breadcrumbs="breadcrumbs">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">ID Cards</h2>
                <p class="text-muted-foreground">View and manage issued ID cards for staff and students</p>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <button
                class="rounded-xl border bg-card p-4 text-left shadow-xs transition-all hover:bg-accent"
                :class="activeStatKey === 'all' ? 'ring-2 ring-primary/50 border-primary/40' : ''"
                @click="applyStatFilter('all')"
            >
                <CreditCard class="mb-2 h-4 w-4 text-muted-foreground" />
                <p class="text-2xl font-bold tabular-nums">{{ stats.total }}</p>
                <p class="text-xs text-muted-foreground">Total Issued</p>
            </button>
            <button
                class="rounded-xl border bg-card p-4 text-left shadow-xs transition-all hover:bg-accent"
                :class="activeStatKey === 'active' ? 'ring-2 ring-primary/50 border-primary/40' : ''"
                @click="applyStatFilter('active')"
            >
                <CheckCircle2 class="mb-2 h-4 w-4 text-green-500" />
                <p class="text-2xl font-bold tabular-nums">{{ stats.active }}</p>
                <p class="text-xs text-muted-foreground">Active</p>
            </button>
            <button
                class="rounded-xl border bg-card p-4 text-left shadow-xs transition-all hover:bg-accent"
                :class="activeStatKey === 'no_rfid' ? 'ring-2 ring-primary/50 border-primary/40' : ''"
                @click="applyStatFilter('no_rfid')"
            >
                <WifiOff class="mb-2 h-4 w-4 text-amber-500" />
                <p class="text-2xl font-bold tabular-nums">{{ stats.no_rfid }}</p>
                <p class="text-xs text-muted-foreground">Missing RFID</p>
            </button>
            <button
                class="rounded-xl border bg-card p-4 text-left shadow-xs transition-all hover:bg-accent"
                :class="activeStatKey === 'staff' ? 'ring-2 ring-primary/50 border-primary/40' : ''"
                @click="applyStatFilter('staff')"
            >
                <Briefcase class="mb-2 h-4 w-4 text-blue-500" />
                <p class="text-2xl font-bold tabular-nums">{{ stats.staff }}</p>
                <p class="text-xs text-muted-foreground">Staff Cards</p>
            </button>
            <button
                class="rounded-xl border bg-card p-4 text-left shadow-xs transition-all hover:bg-accent"
                :class="activeStatKey === 'students' ? 'ring-2 ring-primary/50 border-primary/40' : ''"
                @click="applyStatFilter('students')"
            >
                <GraduationCap class="mb-2 h-4 w-4 text-violet-500" />
                <p class="text-2xl font-bold tabular-nums">{{ stats.students }}</p>
                <p class="text-xs text-muted-foreground">Student Cards</p>
            </button>
        </div>

        <!-- Status Change Dialog -->
        <ChangeStatusDialog
            v-model:open="statusDialogOpen"
            :submit-url="changeStatus.url({ idCard: statusTarget?.uuid ?? '' })"
            :current-status="statusTarget?.status ?? ''"
            :statuses="statuses"
            title="Change ID Card Status"
            :description="`Update the status for card <strong>${statusTarget?.card_number ?? ''}</strong> held by <strong>${statusTarget?.holder_name ?? ''}</strong>.`"
        />

        <!-- Edit RFID Dialog -->
        <Dialog v-model:open="editDialogOpen">
            <DialogContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Update ID Card</DialogTitle>
                    <DialogDescription>
                        Edit the RFID UID for card <strong>{{ editTarget?.card_number }}</strong>.
                    </DialogDescription>
                </DialogHeader>
                <div class="space-y-4 py-2">
                    <div class="space-y-1.5">
                        <Label for="rfid_uid">RFID UID</Label>
                        <Input id="rfid_uid" v-model="editForm.rfid_uid" placeholder="e.g. A1B2C3D4" />
                        <p v-if="editErrors.rfid_uid" class="text-xs text-destructive">{{ editErrors.rfid_uid }}</p>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="editDialogOpen = false">Cancel</Button>
                    <Button :disabled="editSaving" @click="submitEdit">
                        <Loader2 v-if="editSaving" class="mr-2 h-4 w-4 animate-spin" />
                        Save
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="filters.search"
                placeholder="Search by card no. or RFID…"
                class="w-full sm:max-w-xs"
                @input="search"
            />
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.type" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Holder Type" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem value="staff">Staff</SelectItem>
                    <SelectItem value="student">Student</SelectItem>
                </SelectContent>
            </Select>
            <Button v-if="hasActiveFilters" variant="ghost" size="sm" class="text-muted-foreground" @click="clearFilters">
                <X class="mr-1 h-3.5 w-3.5" />
                Clear
            </Button>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Holder</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Card Number</TableHead>
                            <TableHead>RFID UID</TableHead>
                            <TableHead>Issued</TableHead>
                            <TableHead>Session</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="idCards.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">
                                No ID cards found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="card in idCards.data" :key="card.uuid">
                            <TableCell class="font-medium">{{ card.holder_name }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ card.holder_type }}</Badge>
                            </TableCell>
                            <TableCell class="font-mono text-xs">{{ card.card_number }}</TableCell>
                            <TableCell class="font-mono text-xs text-muted-foreground">{{ card.rfid_uid ?? '—' }}</TableCell>
                            <TableCell>{{ card.issued_at ?? '—' }}</TableCell>
                            <TableCell>{{ card.session_code ?? '—' }}</TableCell>
                            <TableCell>
                                <div class="space-y-0.5">
                                    <Badge :class="statusVariantClass(card.status_variant)">
                                        {{ card.status_label }}
                                    </Badge>
                                    <p v-if="card.status_at" class="text-xs text-muted-foreground">
                                        {{ formatDate(card.status_at) }}
                                        <span v-if="card.status_by_name"> · {{ card.status_by_name }}</span>
                                    </p>
                                </div>
                            </TableCell>
                            <TableCell class="text-right">
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <Button variant="ghost" size="icon" class="h-8 w-8">
                                            <MoreHorizontal class="h-4 w-4" />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem @click="openEditDialog(card)">
                                            <Pencil class="mr-2 h-4 w-4" />
                                            Edit RFID
                                        </DropdownMenuItem>
                                        <DropdownMenuItem as="a" :href="card.download_url">
                                            <Download class="mr-2 h-4 w-4" />
                                            Download PDF
                                        </DropdownMenuItem>
                                        <DropdownMenuItem @click="openStatusDialog(card)">
                                            <RefreshCw class="mr-2 h-4 w-4" />
                                            Change Status
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="idCards.total > 0" class="flex items-center justify-between px-2">
            <p class="text-sm text-muted-foreground">
                Showing {{ idCards.from }} to {{ idCards.to }} of {{ idCards.total }} cards
            </p>
            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" :disabled="!idCards.prev_page_url" @click="goToPage(idCards.current_page - 1)">
                    Previous
                </Button>
                <Button variant="outline" size="sm" :disabled="!idCards.next_page_url" @click="goToPage(idCards.current_page + 1)">
                    Next
                </Button>
            </div>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { changeStatus, update as updateIdCard } from '@/routes/school/id-card-management/id-cards';
import { index } from '@/routes/school/id-card-management';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { router } from '@inertiajs/vue3';
import { Briefcase, CheckCircle2, CreditCard, Download, GraduationCap, Loader2, MoreHorizontal, Pencil, RefreshCw, WifiOff, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

// ── Props ─────────────────────────────────────────────────────────────────────

interface IdCardRow {
    uuid: string;
    card_number: string;
    rfid_uid: string | null;
    issued_at: string | null;
    session_code: string | null;
    is_active: boolean;
    status: string;
    status_label: string;
    status_variant: string;
    status_at: string | null;
    status_by_name: string | null;
    holder_name: string;
    holder_type: string;
    holder_number: string;
    holder_uuid: string;
    download_url: string;
}

interface Stats {
    total: number;
    active: number;
    no_rfid: number;
    staff: number;
    students: number;
}

interface Props {
    idCards: {
        data: IdCardRow[];
        total: number;
        from: number;
        to: number;
        current_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    stats: Stats;
    statuses: { value: string; label: string; variant?: 'default' | 'secondary' | 'destructive' | 'outline'; destructive?: boolean }[];
    filters: { search?: string; status?: string; type?: string; rfid?: string };
}

const props = defineProps<Props>();

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'ID Card Management', href: index.url() },
];

// ── Edit Dialog ───────────────────────────────────────────────────────────────

const editDialogOpen = ref(false);
const editTarget = ref<IdCardRow | null>(null);
const editForm = reactive({ rfid_uid: '' });
const editErrors = reactive<{ rfid_uid?: string }>({});
const editSaving = ref(false);

function openEditDialog(card: IdCardRow) {
    editTarget.value = card;
    editForm.rfid_uid = card.rfid_uid ?? '';
    editErrors.rfid_uid = undefined;
    editDialogOpen.value = true;
}

function submitEdit() {
    if (!editTarget.value) return;
    editSaving.value = true;
    router.patch(updateIdCard.url({ idCard: editTarget.value.uuid }), { rfid_uid: editForm.rfid_uid || null }, {
        preserveScroll: true,
        onSuccess: () => { editDialogOpen.value = false; },
        onError: (errors) => { editErrors.rfid_uid = errors.rfid_uid; },
        onFinish: () => { editSaving.value = false; },
    });
}

// ── Status Dialog ─────────────────────────────────────────────────────────────

const statusDialogOpen = ref(false);
const statusTarget = ref<IdCardRow | null>(null);

function openStatusDialog(card: IdCardRow) {
    statusTarget.value = card;
    statusDialogOpen.value = true;
}

// ── Filters ───────────────────────────────────────────────────────────────────

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? 'all',
    type:   props.filters.type   ?? 'all',
    rfid:   props.filters.rfid   ?? 'all',
});

const activeStatKey = computed<string>(() => {
    if (filters.search) return '';
    const { status: s, type: t, rfid: r } = filters;
    if (s === 'all' && t === 'all' && r === 'all') return 'all';
    if (s === 'active' && t === 'all' && r === 'all') return 'active';
    if (s === 'all' && t === 'all' && r === 'none') return 'no_rfid';
    if (s === 'all' && t === 'staff' && r === 'all') return 'staff';
    if (s === 'all' && t === 'student' && r === 'all') return 'students';
    return '';
});

const hasActiveFilters = computed(() =>
    filters.search !== '' || filters.status !== 'all' || filters.type !== 'all' || filters.rfid !== 'all',
);

function applyStatFilter(key: string) {
    filters.search = '';
    filters.status = 'all';
    filters.type = 'all';
    filters.rfid = 'all';
    if (key === 'active') filters.status = 'active';
    else if (key === 'no_rfid') filters.rfid = 'none';
    else if (key === 'staff') filters.type = 'staff';
    else if (key === 'students') filters.type = 'student';
    filter();
}

function clearFilters() {
    filters.search = '';
    filters.status = 'all';
    filters.type = 'all';
    filters.rfid = 'all';
    filter();
}

let searchTimer: ReturnType<typeof setTimeout>;

function search() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(filter, 400);
}

function filter() {
    router.get(index.url(), filters, { preserveState: true, replace: true });
}

function goToPage(page: number) {
    router.get(index.url(), { ...filters, page }, { preserveState: true });
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function statusVariantClass(variant: string): string {
    const map: Record<string, string> = {
        default:     'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        secondary:   'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300',
        destructive: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
        outline:     'border border-slate-300 text-slate-600 dark:border-slate-600 dark:text-slate-400',
    };
    return map[variant] ?? map.secondary;
}

function formatDate(dateStr: string | null): string {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}
</script>
