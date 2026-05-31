<template>
    <SchoolLayout container title="Books" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Book Catalog</h2>
                <p class="text-muted-foreground">{{ books.total }} books across all libraries</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <Input v-model="filters.search" placeholder="Search title, author, or ISBN…" class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.category" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue placeholder="All Categories" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Categories</SelectItem>
                    <SelectItem v-for="cat in categories" :key="cat.value" :value="cat.value">{{ cat.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.library" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-48">
                    <SelectValue placeholder="All Libraries" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Libraries</SelectItem>
                    <SelectItem v-for="lib in libraries" :key="lib.id" :value="String(lib.id)">{{ lib.name }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Title / Publisher</TableHead>
                            <TableHead>Author</TableHead>
                            <TableHead>ISBN</TableHead>
                            <TableHead>Library</TableHead>
                            <TableHead>Category</TableHead>
                            <TableHead class="text-center">Copies</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="books.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">No books found.</TableCell>
                        </TableRow>
                        <TableRow v-for="book in books.data" :key="book.uuid">
                            <TableCell>
                                <div class="font-medium">{{ book.title }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ book.publisher }}{{ book.published_year ? ` (${book.published_year})` : '' }}
                                    <span v-if="book.edition" class="ml-1">· {{ book.edition }}</span>
                                </div>
                            </TableCell>
                            <TableCell>{{ book.author }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="font-mono text-xs">{{ book.isbn }}</Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ book.library?.name ?? '—' }}</TableCell>
                            <TableCell>{{ book.category ? (categoryMap[book.category] ?? book.category) : '—' }}</TableCell>
                            <TableCell class="text-center">
                                <Badge :variant="book.available_copies > 0 ? 'success' : 'secondary'">
                                    {{ book.available_copies }} / {{ book.total_copies }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="bookShow.url({ book: book.uuid })">
                                    <Button variant="ghost" size="icon" title="View Book">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="books.last_page > 1" class="flex justify-end gap-2">
            <Button variant="outline" size="sm" :disabled="!books.prev_page_url" @click="goToPage(books.current_page - 1)">Previous</Button>
            <span class="flex items-center px-2 text-sm text-muted-foreground">{{ books.current_page }} / {{ books.last_page }}</span>
            <Button variant="outline" size="sm" :disabled="!books.next_page_url" @click="goToPage(books.current_page + 1)">Next</Button>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { catalog as booksIndex, show as bookShow } from '@/routes/school/library-management/books';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

interface EnumOption { value: string; label: string }

interface LibraryRef { id: number; uuid: string; name: string }

interface Book {
    uuid: string;
    title: string;
    author: string;
    isbn: string;
    publisher: string;
    edition: string | null;
    published_year: number | null;
    category: string | null;
    available_copies: number;
    total_copies: number;
    library: LibraryRef | null;
}

const props = defineProps<{
    books: {
        data: Book[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { search?: string; category?: string; library?: string };
    languages: EnumOption[];
    categories: EnumOption[];
    libraries: LibraryRef[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: 'Books', href: '#' },
];

const categoryMap = computed(() => Object.fromEntries(props.categories.map(c => [c.value, c.label])));

const filters = reactive({
    search:   props.filters.search   ?? '',
    category: props.filters.category ?? 'all',
    library:  props.filters.library  ?? 'all',
});

const baseUrl = booksIndex.url();

let searchTimer: ReturnType<typeof setTimeout>;
function search() { clearTimeout(searchTimer); searchTimer = setTimeout(applyFilters, 400); }

function applyFilters() {
    router.get(baseUrl, {
        search:   filters.search   || undefined,
        category: filters.category !== 'all' ? filters.category : undefined,
        library:  filters.library  !== 'all' ? filters.library  : undefined,
    }, { preserveState: true, replace: true });
}

function goToPage(page: number) {
    router.get(baseUrl, { ...filters, page }, { preserveState: true });
}
</script>
