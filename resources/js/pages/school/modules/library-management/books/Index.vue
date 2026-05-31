<template>
    <SchoolLayout container title="Books" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Book Catalog</h2>
                <p class="text-muted-foreground">{{ library.name }} · {{ books.total }} books</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Add Book
            </Button>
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
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Title / Publisher</TableHead>
                            <TableHead>Author</TableHead>
                            <TableHead>ISBN</TableHead>
                            <TableHead>Language</TableHead>
                            <TableHead>Category</TableHead>
                            <TableHead class="text-center">Pages</TableHead>
                            <TableHead class="text-center">Copies</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="books.data.length === 0">
                            <TableCell colspan="8" class="py-10 text-center text-muted-foreground">No books found.</TableCell>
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
                            <TableCell>{{ languageMap[book.language] ?? book.language }}</TableCell>
                            <TableCell>{{ book.category ? (categoryMap[book.category] ?? book.category) : '—' }}</TableCell>
                            <TableCell class="text-center">{{ book.pages ?? '—' }}</TableCell>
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

    <!-- Create Dialog -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Add Book</DialogTitle>
                <DialogDescription>Fields marked <span class="text-destructive">*</span> are required.</DialogDescription>
            </DialogHeader>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- Title -->
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Title <span class="text-destructive">*</span></Label>
                    <Input v-model="form.title" placeholder="Introduction to Chemistry" />
                    <InputError :message="form.errors.title" />
                </div>

                <!-- Author -->
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Author <span class="text-destructive">*</span></Label>
                    <Input v-model="form.author" placeholder="John Smith" />
                    <InputError :message="form.errors.author" />
                </div>

                <!-- ISBN -->
                <div class="space-y-1.5">
                    <Label>ISBN <span class="text-destructive">*</span></Label>
                    <Input v-model="form.isbn" placeholder="978-3-16-148410-0" />
                    <InputError :message="form.errors.isbn" />
                </div>

                <!-- Publisher -->
                <div class="space-y-1.5">
                    <Label>Publisher <span class="text-destructive">*</span></Label>
                    <Input v-model="form.publisher" placeholder="Pearson Education" />
                    <InputError :message="form.errors.publisher" />
                </div>

                <!-- Edition -->
                <div class="space-y-1.5">
                    <Label>Edition <span class="text-destructive">*</span></Label>
                    <Input v-model="form.edition" placeholder="5th Edition" />
                    <InputError :message="form.errors.edition" />
                </div>

                <!-- Published Year -->
                <div class="space-y-1.5">
                    <Label>Published Year <span class="text-destructive">*</span></Label>
                    <Input v-model="(form.published_year as any)" type="number" min="1000" :max="currentYear" placeholder="2024" />
                    <InputError :message="form.errors.published_year" />
                </div>

                <!-- Language -->
                <div class="space-y-1.5">
                    <Label>Language <span class="text-destructive">*</span></Label>
                    <Select v-model="form.language">
                        <SelectTrigger>
                            <SelectValue placeholder="Select language" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="lang in languages" :key="lang.value" :value="lang.value">
                                {{ lang.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.language" />
                </div>

                <!-- Category -->
                <div class="space-y-1.5">
                    <Label>Category <span class="text-destructive">*</span></Label>
                    <Select v-model="form.category">
                        <SelectTrigger>
                            <SelectValue placeholder="Select category" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="cat in categories" :key="cat.value" :value="cat.value">
                                {{ cat.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.category" />
                </div>

                <!-- Pages -->
                <div class="space-y-1.5">
                    <Label>Number of Pages</Label>
                    <Input v-model="(form.pages as any)" type="number" min="1" max="9999" placeholder="320" />
                    <InputError :message="form.errors.pages" />
                </div>

                <!-- Call Number -->
                <div class="space-y-1.5">
                    <Label>Call Number</Label>
                    <Input v-model="form.call_number" placeholder="540 SMI" />
                    <InputError :message="form.errors.call_number" />
                </div>

                <!-- External URL -->
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>External URL</Label>
                    <Input v-model="form.external_url" type="url" placeholder="https://example.com/book" />
                    <InputError :message="form.errors.external_url" />
                </div>

                <!-- Description -->
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Description</Label>
                    <Textarea v-model="form.description" rows="3" placeholder="Brief description of the book…" />
                    <InputError :message="form.errors.description" />
                </div>

                <!-- Active toggle (edit only) removed — managed on book detail page -->
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : 'Add Book' }}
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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { show as bookShow } from '@/routes/school/library-management/books';
import { index as libraryBooksIndex, store as libraryBooksStore } from '@/routes/school/library-management/libraries/books';
import { show as libraryShow } from '@/routes/school/library-management/libraries';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Eye, Loader2, Plus } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

interface EnumOption { value: string; label: string }

interface Book {
    uuid: string;
    title: string;
    author: string;
    isbn: string;
    publisher: string;
    edition: string;
    published_year: number;
    pages: number | null;
    language: string;
    genre: string[] | null;
    category: string | null;
    call_number: string | null;
    cover_image: string | null;
    external_url: string | null;
    description: string | null;
    total_copies: number;
    available_copies: number;
    is_active: boolean;
}

interface Library { uuid: string; name: string }

const props = defineProps<{
    library: Library;
    books: { data: Book[]; current_page: number; last_page: number; total: number; prev_page_url: string | null; next_page_url: string | null };
    filters: { search?: string; category?: string };
    languages: EnumOption[];
    categories: EnumOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: props.library.name, href: libraryShow.url({ library: props.library.uuid }) },
    { title: 'Books', href: '#' },
];

const currentYear = new Date().getFullYear();

const languageMap = computed(() => Object.fromEntries(props.languages.map(l => [l.value, l.label])));
const categoryMap = computed(() => Object.fromEntries(props.categories.map(c => [c.value, c.label])));

const filters = reactive({ search: props.filters.search ?? '', category: props.filters.category ?? 'all' });

const dialogOpen = ref(false);

const form = useForm({
    title: '',
    author: '',
    isbn: '',
    publisher: '',
    edition: '',
    published_year: null as number | null,
    pages: null as number | null,
    language: 'english',
    category: '' as string,
    call_number: '',
    cover_image: '',
    external_url: '',
    description: '',
});

function submit() {
    form.post(libraryBooksStore.url({ library: props.library.uuid }), { onSuccess: () => { dialogOpen.value = false; form.reset(); } });
}

function openCreate() {
    form.reset();
    form.language = 'english';
    dialogOpen.value = true;
}

let searchTimer: ReturnType<typeof setTimeout>;
function search() { clearTimeout(searchTimer); searchTimer = setTimeout(applyFilters, 400); }

function applyFilters() {
    router.get(libraryBooksIndex.url({ library: props.library.uuid }), {
        search: filters.search || undefined,
        category: filters.category !== 'all' ? filters.category : undefined,
    }, { preserveState: true, replace: true });
}

function goToPage(page: number) {
    router.get(libraryBooksIndex.url({ library: props.library.uuid }), { ...filters, page }, { preserveState: true });
}
</script>
