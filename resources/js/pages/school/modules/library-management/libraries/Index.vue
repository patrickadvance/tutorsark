<template>
    <SchoolLayout container title="Libraries" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Libraries</h2>
                <p class="text-muted-foreground">Manage school libraries, their configuration and borrow rules.</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                New Library
            </Button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <Input v-model="filters.search" placeholder="Search by name or location…" class="w-full sm:max-w-sm" @input="search" />
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Location</TableHead>
                            <TableHead>Fine / Day</TableHead>
                            <TableHead>Max Copies</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="libraries.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">No libraries found.</TableCell>
                        </TableRow>
                        <TableRow v-for="lib in libraries.data" :key="lib.uuid">
                            <TableCell>
                                <div class="font-medium">{{ lib.name }}</div>
                            </TableCell>
                            <TableCell>{{ lib.location || '—' }}</TableCell>
                            <TableCell>{{ formatCurrency(lib.fine_per_day) }}</TableCell>
                            <TableCell>
                                <span class="text-xs text-muted-foreground">Student {{ lib.max_books_student }} · Staff {{ lib.max_books_staff }}</span>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="lib.is_active ? 'success' : 'secondary'">
                                    {{ lib.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="libraryShow.url({ library: lib.uuid })">
                                    <Button variant="ghost" size="icon" title="View Dashboard">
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
        <div v-if="libraries.last_page > 1" class="flex justify-end gap-2">
            <Button variant="outline" size="sm" :disabled="!libraries.prev_page_url" @click="goToPage(libraries.current_page - 1)">Previous</Button>
            <span class="flex items-center px-2 text-sm text-muted-foreground">{{ libraries.current_page }} / {{ libraries.last_page }}</span>
            <Button variant="outline" size="sm" :disabled="!libraries.next_page_url" @click="goToPage(libraries.current_page + 1)">Next</Button>
        </div>
    </SchoolLayout>

    <!-- Create Dialog -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>New Library</DialogTitle>
                <DialogDescription>Configure name, location, and borrowing rules.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="lib-name">Name <span class="text-destructive">*</span></Label>
                    <Input id="lib-name" v-model="form.name" placeholder="Main Library" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="space-y-1.5">
                    <Label for="lib-location">Location</Label>
                    <Input id="lib-location" v-model="form.location" placeholder="Block A, Ground Floor" />
                    <InputError :message="form.errors.location" />
                </div>

                <div class="space-y-1.5">
                    <Label for="lib-description">Description</Label>
                    <Textarea id="lib-description" v-model="form.description" placeholder="Library purpose and notes…" />
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <Label for="lib-fine">Fine Per Day</Label>
                        <Input id="lib-fine" v-model="form.fine_per_day" type="number" min="0" step="0.01" />
                        <InputError :message="form.errors.fine_per_day" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="lib-grace">Grace Period (days)</Label>
                        <Input id="lib-grace" v-model="form.grace_period_days" type="number" min="0" max="30" />
                        <InputError :message="form.errors.grace_period_days" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="lib-student">Max Books (Student)</Label>
                        <Input id="lib-student" v-model="form.max_books_student" type="number" min="1" max="20" />
                        <InputError :message="form.errors.max_books_student" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="lib-staff">Max Books (Staff)</Label>
                        <Input id="lib-staff" v-model="form.max_books_staff" type="number" min="1" max="20" />
                        <InputError :message="form.errors.max_books_staff" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : 'Create Library' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index, show as libraryShow, store } from '@/routes/school/library-management/libraries';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Eye, Loader2, Plus } from 'lucide-vue-next';
import { Link } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

interface Library {
    uuid: string;
    name: string;
    location: string | null;
    description: string | null;
    fine_per_day: number;
    grace_period_days: number;
    max_books_student: number;
    max_books_staff: number;
    is_active: boolean;
}

interface PaginatedLibraries {
    data: Library[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    libraries: PaginatedLibraries;
    filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '#' },
    { title: 'Libraries', href: '#' },
];

const filters = reactive({ search: props.filters.search ?? '' });
const dialogOpen = ref(false);

const form = useForm({
    name: '',
    location: '',
    description: '',
    fine_per_day: 0,
    grace_period_days: 0,
    max_books_student: 3,
    max_books_staff: 5,
});

function openCreate() {
    form.reset();
    dialogOpen.value = true;
}

function submit() {
    form.post(store.url(), {
        onSuccess: () => { dialogOpen.value = false; form.reset(); },
    });
}

let searchTimer: ReturnType<typeof setTimeout>;
function search() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 400);
}

function applyFilters() {
    router.get(index.url(), { search: filters.search || undefined }, { preserveState: true, replace: true });
}

function goToPage(page: number) {
    router.get(index.url(), { ...filters, page }, { preserveState: true });
}

function formatCurrency(amount: number): string {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', minimumFractionDigits: 2 }).format(amount);
}
</script>
