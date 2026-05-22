<template>
    <SchoolLayout container title="Grading Systems" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Grading Systems</h2>
                <p class="text-muted-foreground">Manage grading systems and their grade scales</p>
            </div>
            <Button @click="openGsDialog()">
                    <Plus class="mr-2 h-4 w-4" />
                    New Grading System
                </Button>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search grading systems..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="Filter by status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem value="active">Active</SelectItem>
                    <SelectItem value="inactive">Inactive</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>
                                <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sort('name')">
                                    Name
                                    <component
                                        :is="filters.sort === 'name' ? (filters.direction === 'asc' ? ArrowUp : ArrowDown) : ArrowUpDown"
                                        class="ml-2 h-4 w-4"
                                    />
                                </Button>
                            </TableHead>
                            <TableHead>Scales</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="hidden md:table-cell">Description</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="gradingSystems.data.length === 0">
                            <TableCell colspan="5" class="py-10 text-center text-muted-foreground">
                                No grading systems found.
                                <button type="button" class="ml-1 text-primary underline" @click="openGsDialog()">Create one</button>
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="gs in gradingSystems.data" :key="gs.uuid">
                            <TableCell class="font-medium">
                                {{ gs.name }}
                                <Badge v-if="gs.is_system" variant="secondary" class="ml-1.5 text-xs">System</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ gs.scales_count }} scales</Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="gs.is_active ? 'default' : 'secondary'">
                                    {{ gs.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden max-w-xs truncate text-muted-foreground md:table-cell">
                                {{ gs.description || '—' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="show.url({ grading_system: gs.uuid })">
                                    <Button variant="ghost" size="sm" title="View">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="gradingSystems.total > gradingSystems.data.length" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ gradingSystems.from }}–{{ gradingSystems.to }} of {{ gradingSystems.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="gradingSystems.prev_page_url" :href="gradingSystems.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="gradingSystems.next_page_url" :href="gradingSystems.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>

        <!-- GS Create Dialog -->
        <Dialog v-model:open="gsDialogOpen">
            <DialogScrollContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>New Grading System</DialogTitle>
                    <DialogDescription>
                        Define a new grading system for your school.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitGsForm">
                    <div class="space-y-2">
                        <Label for="gs-name">Name <span class="text-destructive">*</span></Label>
                        <Input id="gs-name" v-model="gsForm.name"
                            placeholder="e.g. Standard Grading, Junior School"
                            :class="{ 'border-destructive': gsForm.errors.name }" />
                        <p v-if="gsForm.errors.name" class="text-sm text-destructive">{{ gsForm.errors.name }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="gs-desc">Description</Label>
                        <Textarea id="gs-desc" v-model="gsForm.description" :rows="3"
                            placeholder="Optional description of when this grading system is used..."
                            :class="{ 'border-destructive': gsForm.errors.description }" />
                        <p v-if="gsForm.errors.description" class="text-sm text-destructive">{{ gsForm.errors.description }}</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <Switch id="gs-active" v-model:model-value="gsForm.is_active" />
                        <Label for="gs-active">Active</Label>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="ghost" @click="gsDialogOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="gsForm.processing">
                            <Loader2 v-if="gsForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Create Grading System
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, show, store } from '@/routes/school/result-management/grading-systems';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown, Eye, Loader2, Plus } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface GradingSystem {
    uuid: string;
    name: string;
    description?: string;
    is_active: boolean;
    is_system: boolean;
    scales_count: number;
}

interface PaginatedGradingSystems {
    data: GradingSystem[];
    from: number;
    to: number;
    total: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    gradingSystems: PaginatedGradingSystems;
    filters: { search?: string; status?: string; sort?: string; direction?: string };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Grading Systems', href: '/result-management/grading-systems' },
];

const props = defineProps<Props>();

const filters = reactive({
    search:    props.filters?.search || '',
    status:    props.filters?.status || 'all',
    sort:      props.filters?.sort || 'name',
    direction: props.filters?.direction || 'asc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 400);
};

const sort = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'asc';
    }
    applyFilters();
};

const applyFilters = () => {
    router.get(index.url(), {
        search:    filters.search || undefined,
        status:    filters.status !== 'all' ? filters.status : undefined,
        sort:      filters.sort,
        direction: filters.direction,
    }, { preserveState: true, replace: true });
};

// ── GS create dialog ───────────────────────────────────────────────────

const gsDialogOpen = ref(false);

const gsForm = useForm({
    name:        '',
    description: '',
    is_active:   true,
});

const openGsDialog = () => {
    gsForm.reset();
    gsForm.clearErrors();
    gsForm.is_active = true;
    gsDialogOpen.value = true;
};

const submitGsForm = () => {
    gsForm.post(store.url(), {
        onSuccess: () => { gsDialogOpen.value = false; },
    });
};
</script>
