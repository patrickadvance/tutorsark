<template>
    <SchoolLayout container :title="textbook.title" :breadcrumbs="breadcrumbs" class="space-y-4">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight">{{ textbook.title }}</h2>
                    <Badge :variant="textbook.is_active ? 'default' : 'secondary'" class="text-xs">
                        <span class="mr-1 inline-block h-1.5 w-1.5 rounded-full" :class="textbook.is_active ? 'bg-green-400' : 'bg-muted-foreground'" />
                        {{ textbook.is_active ? 'Active' : 'Inactive' }}
                    </Badge>
                </div>
                <p v-if="textbook.author" class="mt-1 text-sm text-muted-foreground">by {{ textbook.author }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <Button size="sm" variant="outline" @click="editDialogOpen = true">
                    <Edit class="mr-1.5 h-3.5 w-3.5" />
                    Edit
                </Button>
                <TooltipProvider v-if="hasAllocations">
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <span tabindex="0">
                                <Button size="sm" variant="destructive" disabled>
                                    <Trash2 class="mr-1.5 h-3.5 w-3.5" />
                                    Delete
                                </Button>
                            </span>
                        </TooltipTrigger>
                        <TooltipContent>Cannot delete: this textbook is assigned to one or more subject allocations.</TooltipContent>
                    </Tooltip>
                </TooltipProvider>
                <Button v-else size="sm" variant="destructive" @click="deleteDialogOpen = true">
                    <Trash2 class="mr-1.5 h-3.5 w-3.5" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- Metadata + Resources side by side -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Metadata -->
            <Card class="lg:col-span-2">
                <CardHeader class="border-b py-3">
                    <CardTitle class="text-sm font-semibold">Details</CardTitle>
                </CardHeader>
                <CardContent class="divide-y text-sm">
                    <div v-if="textbook.isbn" class="flex items-center justify-between py-2.5">
                        <span class="text-muted-foreground">ISBN</span>
                        <span class="font-mono">{{ textbook.isbn }}</span>
                    </div>
                    <div v-if="textbook.edition" class="flex items-center justify-between py-2.5">
                        <span class="text-muted-foreground">Edition</span>
                        <span>{{ textbook.edition }}</span>
                    </div>
                    <div v-if="textbook.publisher" class="flex items-center justify-between py-2.5">
                        <span class="text-muted-foreground">Publisher</span>
                        <span>{{ textbook.publisher }}</span>
                    </div>
                    <div v-if="textbook.published_year" class="flex items-center justify-between py-2.5">
                        <span class="text-muted-foreground">Year</span>
                        <span>{{ textbook.published_year }}</span>
                    </div>
                    <div v-if="textbook.description" class="py-2.5">
                        <p class="mb-1 text-muted-foreground">Description</p>
                        <p class="text-foreground">{{ textbook.description }}</p>
                    </div>
                    <div v-if="!hasAnyDetail" class="py-4 text-center text-muted-foreground">
                        No additional details.
                    </div>
                </CardContent>
            </Card>

            <!-- Resources -->
            <Card>
                <CardHeader class="border-b py-3">
                    <CardTitle class="text-sm font-semibold">Resources</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 pt-4">
                    <div v-if="textbook.external_url">
                        <p class="mb-1.5 text-xs text-muted-foreground">External Link</p>
                        <a :href="textbook.external_url" target="_blank" rel="noopener noreferrer">
                            <Button variant="outline" size="sm" class="w-full justify-start gap-2">
                                <Link2 class="h-4 w-4 shrink-0" />
                                <span class="truncate text-xs">{{ textbook.external_url }}</span>
                                <ExternalLink class="ml-auto h-3.5 w-3.5 shrink-0" />
                            </Button>
                        </a>
                    </div>

                    <p v-if="!textbook.external_url" class="text-sm text-muted-foreground">
                        No resources attached.
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Used In Allocations (read-only) -->
        <Card>
            <CardHeader class="border-b py-3">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2">
                        <BookOpen class="h-4 w-4 text-muted-foreground" />
                        <CardTitle class="text-sm font-semibold">Used In</CardTitle>
                        <Badge variant="secondary" class="text-xs font-semibold">{{ filteredAllocations.length }}</Badge>
                    </div>
                    <div class="relative w-full sm:w-56">
                        <Search class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                        <Input v-model="allocationSearch" placeholder="Filter allocations..." class="h-8 pl-8 text-sm" />
                    </div>
                </div>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="h-9 text-xs">Subject</TableHead>
                            <TableHead class="h-9 text-xs">Class</TableHead>
                            <TableHead class="h-9 text-xs hidden sm:table-cell">Session</TableHead>
                            <TableHead class="h-9 text-xs hidden md:table-cell">Teacher</TableHead>
                            <TableHead class="h-9 w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="filteredAllocations.length === 0">
                            <TableCell colspan="5" class="py-8 text-center text-sm text-muted-foreground">
                                {{ allocationSearch ? 'No allocations match your search.' : 'This textbook is not attached to any subject allocation yet.' }}
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="alloc in filteredAllocations" :key="alloc.uuid">
                            <TableCell class="py-2 font-medium">
                                {{ alloc.subject.name }}
                                <Badge variant="outline" class="ml-1.5 text-xs">{{ alloc.subject.code }}</Badge>
                            </TableCell>
                            <TableCell class="py-2">{{ alloc.academicClass.name }}</TableCell>
                            <TableCell class="py-2 hidden sm:table-cell text-muted-foreground text-sm">
                                {{ alloc.academicClass.session?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="py-2 hidden md:table-cell text-sm">
                                {{ alloc.teacher?.name ?? '—' }}
                            </TableCell>
                            <TableCell class="py-2 text-right">
                                <Link :href="allocationShowRoute.url({ academic_class: alloc.academicClass.uuid, subject: alloc.uuid })">
                                    <Button variant="ghost" size="sm" title="View allocation">
                                        <ArrowRight class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Edit Dialog -->
        <TextbookFormDialog v-model:open="editDialogOpen" :textbook="textbook" />

        <!-- Delete Confirmation -->
        <AlertDialog v-model:open="deleteDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Textbook?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This will permanently delete <strong>{{ textbook.title }}</strong> and remove it from all allocations. This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="confirmDelete"
                    >
                        Yes, Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { destroy, index } from '@/routes/school/subject-management/textbooks';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { show as allocationShowRoute } from '@/routes/school/class-management/academic-classes/subjects';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Input } from '@/components/ui/input';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { ArrowRight, BookOpen, Edit, ExternalLink, Link2, Search, Trash2 } from 'lucide-vue-next';
import TextbookFormDialog from './partials/TextbookFormDialog.vue';
import { computed, ref } from 'vue';

const allocationSearch = ref('');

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

interface AllocationItem {
    uuid: string;
    academicClass: { uuid: string; name: string; session: { name: string } | null };
    subject: { name: string; code: string };
    teacher: { name: string } | null;
}

interface Props {
    textbook: Textbook;
    allocations: AllocationItem[];
    hasAllocations: boolean;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Textbooks', href: index.url() },
    { title: props.textbook.title, href: '#' },
];

const deleteDialogOpen = ref(false);
const editDialogOpen = ref(false);

const hasAnyDetail = computed(() =>
    props.textbook.isbn || props.textbook.edition || props.textbook.publisher
    || props.textbook.published_year || props.textbook.description,
);

const filteredAllocations = computed(() => {
    const q = allocationSearch.value.trim().toLowerCase();
    if (!q) return props.allocations;
    return props.allocations.filter(a =>
        a.subject.name.toLowerCase().includes(q)
        || a.subject.code.toLowerCase().includes(q)
        || a.academicClass.name.toLowerCase().includes(q)
        || (a.academicClass.session?.name ?? '').toLowerCase().includes(q)
        || (a.teacher?.name ?? '').toLowerCase().includes(q),
    );
});

const confirmDelete = () => {
    router.delete(destroy.url({ textbook: props.textbook.uuid }), {
        onSuccess: () => router.visit(index.url()),
    });
};
</script>
