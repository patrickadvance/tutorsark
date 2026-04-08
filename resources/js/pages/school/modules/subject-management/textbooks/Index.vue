<template>
    <SchoolLayout container title="Textbooks" :breadcrumbs="breadcrumbs" class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Textbooks</h2>
                <p class="text-muted-foreground">Manage the school's textbook library</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                New Textbook
            </Button>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2">
            <Input v-model="filters.search" placeholder="Search by title, author or ISBN..." class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.status" @update:model-value="filter">
                <SelectTrigger class="w-full sm:w-40">
                    <SelectValue placeholder="All Statuses" />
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
                                <Button variant="ghost" class="h-auto p-0 font-semibold" @click="sortBy('title')">
                                    Title <ArrowUpDown class="ml-2 h-4 w-4" />
                                </Button>
                            </TableHead>
                            <TableHead class="hidden sm:table-cell">Author</TableHead>
                            <TableHead class="hidden md:table-cell">ISBN</TableHead>
                            <TableHead class="hidden lg:table-cell">Resources</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="textbooks.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No textbooks found.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="book in textbooks.data" :key="book.uuid">
                            <TableCell class="font-medium">
                                <div>{{ book.title }}</div>
                                <div v-if="book.edition" class="text-xs text-muted-foreground">{{ book.edition }}</div>
                            </TableCell>
                            <TableCell class="hidden sm:table-cell text-sm text-muted-foreground">
                                {{ book.author || '—' }}
                            </TableCell>
                            <TableCell class="hidden md:table-cell text-sm font-mono text-muted-foreground">
                                {{ book.isbn || '—' }}
                            </TableCell>
                            <TableCell class="hidden lg:table-cell">
                                <div class="flex items-center gap-1.5">
                                    <Badge v-if="book.external_url" variant="outline" class="text-xs gap-1">
                                        <Link2 class="h-3 w-3" /> URL
                                    </Badge>
                                    <span v-if="!book.external_url" class="text-xs text-muted-foreground">—</span>
                                </div>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="book.is_active ? 'default' : 'secondary'">
                                    {{ book.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="showRoute.url({ textbook: book.uuid })">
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

        <!-- Textbook Form Dialog -->
        <TextbookFormDialog v-model:open="dialogOpen" />

        <!-- Pagination -->
        <div v-if="textbooks.total > textbooks.data.length" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ textbooks.from }}–{{ textbooks.to }} of {{ textbooks.total }}</span>
            <div class="flex space-x-2">
                <Link v-if="textbooks.prev_page_url" :href="textbooks.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="textbooks.next_page_url" :href="textbooks.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, show as showRoute } from '@/routes/school/subject-management/textbooks';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { ArrowUpDown, Eye, Link2, Plus } from 'lucide-vue-next';
import TextbookFormDialog from './partials/TextbookFormDialog.vue';
import { reactive, ref } from 'vue';

interface Textbook {
    uuid: string;
    title: string;
    author?: string;
    isbn?: string;
    edition?: string;
    publisher?: string;
    published_year?: number | null;
    description?: string;
    external_url?: string;
    is_active: boolean;
}

interface Paginated<T> {
    data: T[];
    from: number;
    to: number;
    total: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

interface Props {
    textbooks: Paginated<Textbook>;
    filters: { search?: string; status?: string; sort?: string; direction?: string };
}

const props = defineProps<Props>();

const dialogOpen = ref(false);

const openCreate = () => {
    dialogOpen.value = true;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Textbooks', href: index.url() },
];

const filters = reactive({
    search:    props.filters?.search || '',
    status:    props.filters?.status || 'all',
    sort:      props.filters?.sort || 'title',
    direction: props.filters?.direction || 'asc',
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const search = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 400);
};

const filter = () => applyFilters();

const sortBy = (field: string) => {
    if (filters.sort === field) {
        filters.direction = filters.direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.sort = field;
        filters.direction = 'asc';
    }
    applyFilters();
};

const applyFilters = () => {
    router.get(index.url(), { ...filters }, { preserveState: true, replace: true });
};
</script>
