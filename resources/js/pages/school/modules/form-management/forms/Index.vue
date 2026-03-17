<template>
    <SchoolLayout container title="Forms" class="space-y-6" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Forms</h2>
                <p class="text-muted-foreground">Create and manage forms for data collection</p>
            </div>
            <Link :href="formsCreate.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    New Form
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search forms..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-[180px]">
                    <SelectValue placeholder="Filter by status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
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
                                <Button variant="ghost" @click="sort('title')" class="h-auto p-0 font-semibold">
                                    Title <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Fields</TableHead>
                            <TableHead>Submissions</TableHead>
                            <TableHead>
                                <Button variant="ghost" @click="sort('created_at')" class="h-auto p-0 font-semibold">
                                    Created <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="forms.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No forms found. Create your first form to get started.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="form in forms.data" :key="form.uuid">
                            <TableCell>
                                <Link :href="formsShow.url({ form: form.uuid })" class="hover:underline">
                                    <span class="font-medium">{{ form.title }}</span>
                                </Link>
                                <p v-if="form.description" class="mt-0.5 line-clamp-1 text-xs text-muted-foreground">{{ form.description }}</p>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="statusVariant(form.status)">{{ capitalize(form.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{ form.fields_count }}</TableCell>
                            <TableCell class="text-muted-foreground">{{ form.submissions_count }}</TableCell>
                            <TableCell>
                                <DateTime :date="form.created_at" format="table" />
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end space-x-1">
                                    <Link :href="formsShow.url({ form: form.uuid })">
                                        <Button variant="ghost" size="sm" title="View"><Eye class="h-4 w-4" /></Button>
                                    </Link>
                                    <Link :href="formsEdit.url({ form: form.uuid })">
                                        <Button variant="ghost" size="sm" title="Edit"><Edit2 class="h-4 w-4" /></Button>
                                    </Link>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" size="sm"><MoreHorizontal class="h-4 w-4" /></Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem @click="duplicateForm(form)">
                                                <Copy class="mr-2 h-4 w-4" />Duplicate
                                            </DropdownMenuItem>
                                            <DropdownMenuItem @click="confirmDelete(form)" class="text-red-600" :disabled="form.submissions_count > 0">
                                                <Trash2 class="mr-2 h-4 w-4" />Delete
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="forms.total > forms.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ forms.from }}–{{ forms.to }} of {{ forms.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="forms.prev_page_url" :href="forms.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="forms.next_page_url" :href="forms.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>

        <!-- Delete dialog -->
        <AlertDialog v-model:open="deleteDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Form</AlertDialogTitle>
                    <AlertDialogDescription>
                        Are you sure you want to delete "{{ formToDelete?.title }}"? This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction variant="destructive" @click="deleteForm">Delete</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import {
    index as formsIndex,
    create as formsCreate,
    show as formsShow,
    edit as formsEdit,
    destroy as formsDestroy,
    duplicate as formsDuplicate,
} from '@/routes/school/form-management/forms';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import DateTime from '@/components/DateTime.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Copy, Edit2, Eye, MoreHorizontal, Plus, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface FormItem {
    uuid: string;
    title: string;
    description?: string;
    status: string;
    fields_count: number;
    submissions_count: number;
    created_at: string;
    creator?: { id: number; name: string };
}

interface PaginatedForms {
    data: FormItem[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

interface Props {
    forms: PaginatedForms;
    statuses: { value: string; label: string }[];
    filters: { search?: string; status?: string; sort?: string; direction?: string };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Forms', href: '/form-management/forms' },
];

const filters = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
    sort: props.filters?.sort || 'created_at',
    direction: props.filters?.direction || 'desc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 400);
};
const filter = () => applyFilters();
const sort = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'desc';
    }
    applyFilters();
};
const applyFilters = () => {
    router.get(formsIndex.url(), { ...filters }, { preserveState: true, replace: true });
};

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1).replace('_', ' ');

const statusVariant = (status: string) => {
    const map: Record<string, string> = {
        draft: 'secondary',
        published: 'default',
        active: 'default',
        closed: 'destructive',
        archived: 'outline',
    };
    return (map[status] ?? 'secondary') as 'default' | 'secondary' | 'destructive' | 'outline';
};

const duplicateForm = (form: FormItem) => {
    router.post(formsDuplicate.url({ form: form.uuid }));
};

const deleteDialogOpen = ref(false);
const formToDelete = ref<FormItem | null>(null);

const confirmDelete = (form: FormItem) => {
    formToDelete.value = form;
    deleteDialogOpen.value = true;
};

const deleteForm = () => {
    if (!formToDelete.value) return;
    router.delete(formsDestroy.url({ form: formToDelete.value.uuid }));
    deleteDialogOpen.value = false;
};
</script>
