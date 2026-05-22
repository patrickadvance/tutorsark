<template>
    <SchoolLayout container :title="`${form.title} — Submissions`" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Submissions</h2>
                <p class="text-muted-foreground">Submissions for <strong>{{ form.title }}</strong></p>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-2"><CardDescription>Total</CardDescription></CardHeader>
                <CardContent><p class="text-2xl font-semibold">{{ stats.total }}</p></CardContent>
            </Card>
            <Card v-for="(count, status) in stats.by_status" :key="status">
                <CardHeader class="pb-2"><CardDescription>{{ capitalize(status as string) }}</CardDescription></CardHeader>
                <CardContent><p class="text-2xl font-semibold">{{ count }}</p></CardContent>
            </Card>
        </div>

        <!-- Filters + Bulk Actions Bar -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative w-64">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input v-model="search" placeholder="Search reference or name..." class="pl-9" />
            </div>
            <Select v-model="statusFilter">
                <SelectTrigger class="w-40">
                    <SelectValue placeholder="All statuses" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>

            <!-- Bulk action controls -->
            <template v-if="selectedIds.length > 0">
                <Separator orientation="vertical" class="mx-1 h-6" />
                <span class="text-sm text-muted-foreground">{{ selectedIds.length }} selected</span>
                <Button size="sm" variant="outline" @click="openBulkDialog">
                    <ListChecks class="mr-2 h-4 w-4" />Update Status
                </Button>
                <Button size="sm" variant="ghost" @click="clearSelection">Clear</Button>
            </template>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="w-10">
                                <Checkbox
                                    :checked="allSelected"
                                    :indeterminate="someSelected && !allSelected"
                                    @update:checked="toggleSelectAll"
                                />
                            </TableHead>
                            <TableHead>Reference</TableHead>
                            <TableHead>Applicant</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Submitted</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="submissions.data.length === 0">
                            <TableCell colspan="6" class="py-8 text-center text-muted-foreground">No submissions found.</TableCell>
                        </TableRow>
                        <TableRow v-for="sub in submissions.data" :key="sub.uuid" :class="{ 'bg-muted/50': selectedIds.includes(sub.uuid) }">
                            <TableCell>
                                <Checkbox :checked="selectedIds.includes(sub.uuid)" @update:checked="toggleSelect(sub.uuid)" />
                            </TableCell>
                            <TableCell>
                                <Link :href="submissionsShow.url({ formSubmission: sub.uuid })" class="font-mono text-sm font-medium hover:underline">
                                    {{ sub.reference_code }}
                                </Link>
                            </TableCell>
                            <TableCell>{{ sub.applicant?.name ?? sub.applicant?.email ?? 'Anonymous' }}</TableCell>
                            <TableCell>
                                <Badge :variant="submissionStatusVariant(sub.status)">{{ capitalize(sub.status) }}</Badge>
                            </TableCell>
                            <TableCell>
                                <DateTime v-if="sub.submitted_at" :date="sub.submitted_at" format="table" />
                                <span v-else class="text-muted-foreground">—</span>
                            </TableCell>
                            <TableCell class="text-right">
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button variant="ghost" size="sm"><MoreHorizontal class="h-4 w-4" /></Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem asChild>
                                            <Link :href="submissionsShow.url({ formSubmission: sub.uuid })">
                                                <Eye class="mr-2 h-4 w-4" />View
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem
                                            v-if="sub.status !== 'accepted'"
                                            @click="quickStatusChange(sub, 'accepted')"
                                            class="text-green-600"
                                        >
                                            <CheckCircle class="mr-2 h-4 w-4" />Approve
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            v-if="sub.status !== 'rejected'"
                                            @click="quickStatusChange(sub, 'rejected')"
                                            class="text-red-600"
                                        >
                                            <XCircle class="mr-2 h-4 w-4" />Reject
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
        <div v-if="submissions.links && submissions.links.length > 3" class="flex justify-center">
            <nav class="flex items-center space-x-1">
                <template v-for="link in submissions.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="inline-flex h-9 items-center justify-center rounded-md border px-3 text-sm"
                        :class="{ 'bg-primary text-primary-foreground': link.active }"
                        v-html="link.label"
                        preserve-state
                    />
                    <span v-else class="inline-flex h-9 items-center justify-center px-3 text-sm text-muted-foreground" v-html="link.label" />
                </template>
            </nav>
        </div>

        <!-- Bulk Status Update Dialog -->
        <Dialog v-model:open="bulkDialogOpen">
            <DialogScrollContent>
                <DialogHeader>
                    <DialogTitle>Update Status</DialogTitle>
                    <DialogDescription>Change the status of {{ selectedIds.length }} selected submission(s).</DialogDescription>
                </DialogHeader>
                <div class="space-y-4 py-2">
                    <div class="space-y-2">
                        <Label>New Status</Label>
                        <Select v-model="bulkStatus">
                            <SelectTrigger>
                                <SelectValue placeholder="Select status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <Label>Reason <span class="text-muted-foreground">(optional)</span></Label>
                        <Textarea v-model="bulkReason" placeholder="Provide a reason for this status change..." rows="3" />
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="bulkDialogOpen = false">Cancel</Button>
                    <Button @click="submitBulkUpdate" :disabled="!bulkStatus || bulkProcessing">
                        {{ bulkProcessing ? 'Updating...' : 'Update' }}
                    </Button>
                </DialogFooter>
            </DialogScrollContent>
        </Dialog>


    </SchoolLayout>
</template>

<script setup lang="ts">
import { show as formsShow } from '@/routes/school/form-management/forms';
import { index as submissionsIndex, bulkUpdate as submissionsBulkUpdate } from '@/routes/school/form-management/forms/submissions';
import { show as submissionsShow } from '@/routes/school/form-management/submissions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle
} from '@/components/ui/dialog';
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import DateTime from '@/components/DateTime.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle, Eye, ListChecks, MoreHorizontal, Search, XCircle } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { type BreadcrumbItem } from '@/types';
import { useDebounceFn } from '@vueuse/core';

interface StatusOption { value: string; label: string; }

interface SubmissionItem {
    uuid: string;
    reference_code: string;
    status: string;
    submitted_at?: string;
    form?: { uuid: string; title: string };
    applicant?: { id: number; name: string; email: string };
}

interface Props {
    form: { uuid: string; title: string };
    submissions: {
        data: SubmissionItem[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    statuses: StatusOption[];
    stats: { total: number; by_status: Record<string, number> };
    filters: { status?: string; search?: string };
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Forms', href: '/form-management/forms' },
    { title: props.form.title, href: formsShow.url({ form: props.form.uuid }) },
    { title: 'Submissions', href: '#' },
]);

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1).replace(/_/g, ' ');

const submissionStatusVariant = (status: string) => {
    const map: Record<string, string> = {
        submitted: 'secondary', in_review: 'default', reviewed: 'outline',
        accepted: 'default', rejected: 'destructive'
    };
    return (map[status] ?? 'secondary') as 'default' | 'secondary' | 'destructive' | 'outline';
};

const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || 'all');

const applyFilters = useDebounceFn(() => {
    router.get(submissionsIndex.url({ form: props.form.uuid }), {
        search: search.value || undefined,
        status: statusFilter.value !== 'all' ? statusFilter.value : undefined
    }, { preserveState: true, replace: true });
}, 300);

watch([search, statusFilter], applyFilters);

// Selection
const selectedIds = ref<string[]>([]);

const allSelected = computed(() =>
    props.submissions.data.length > 0 && selectedIds.value.length === props.submissions.data.length,
);
const someSelected = computed(() => selectedIds.value.length > 0);

const toggleSelect = (uuid: string) => {
    const idx = selectedIds.value.indexOf(uuid);
    if (idx === -1) selectedIds.value.push(uuid);
    else selectedIds.value.splice(idx, 1);
};

const toggleSelectAll = (checked: boolean) => {
    selectedIds.value = checked ? props.submissions.data.map(s => s.uuid) : [];
};

const clearSelection = () => { selectedIds.value = []; };

// Bulk update
const bulkDialogOpen = ref(false);
const bulkStatus = ref('');
const bulkReason = ref('');
const bulkProcessing = ref(false);

const openBulkDialog = () => {
    bulkStatus.value = '';
    bulkReason.value = '';
    bulkDialogOpen.value = true;
};

const submitBulkUpdate = () => {
    if (!bulkStatus.value) return;
    bulkProcessing.value = true;
    router.patch(submissionsBulkUpdate.url({ form: props.form.uuid }), {
        submission_ids: selectedIds.value,
        status: bulkStatus.value,
        status_reason: bulkReason.value || undefined
    }, {
        onSuccess: () => {
            bulkDialogOpen.value = false;
            selectedIds.value = [];
            bulkProcessing.value = false;
        },
        onError: () => { bulkProcessing.value = false; }
    });
};

// Quick approve/reject from row dropdown
const quickStatusChange = (sub: SubmissionItem, status: string) => {
    router.patch(submissionsBulkUpdate.url({ form: props.form.uuid }), {
        submission_ids: [sub.uuid],
        status
    });
};


</script>
