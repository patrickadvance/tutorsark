<template>
    <SchoolLayout container title="Library Management" class="space-y-4 pb-8" :breadcrumbs="breadcrumbs">

        <!-- Library Identity Card -->
        <div class="rounded-2xl border bg-card shadow-sm">
            <div class="flex items-start justify-between gap-4 p-5">
                <div class="flex items-start gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-2xl font-bold text-primary select-none">
                        {{ library.name.charAt(0).toUpperCase() }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold tracking-tight">{{ library.name }}</h2>
                            <Badge :variant="library.is_active ? 'success' : 'secondary'" class="text-[10px]">
                                {{ library.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </div>
                        <p class="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
                            <MapPin class="h-3.5 w-3.5 shrink-0" />
                            {{ library.location || 'No location set' }}
                        </p>
                        <p v-if="library.description" class="mt-0.5 line-clamp-2 text-xs text-muted-foreground/70">
                            {{ library.description }}
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <Button variant="ghost" size="icon" class="h-8 w-8" title="Edit library" @click="openEdit">
                        <Pencil class="h-3.5 w-3.5" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="h-8 w-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                        title="Delete library"
                        @click="deleteDialogOpen = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </Button>
                </div>
            </div>
        </div>

        <!-- Alert Banners -->
        <div v-if="stats.overdue_loans > 0 || stats.fines_unpaid > 0" class="space-y-2">
            <div
                v-if="stats.overdue_loans > 0"
                class="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-900/50 dark:bg-amber-950/30"
            >
                <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <span class="text-sm font-medium text-amber-800 dark:text-amber-300">
                    {{ stats.overdue_loans }} overdue loan{{ stats.overdue_loans !== 1 ? 's' : '' }} need attention
                </span>
                <Link :href="nav.loans" class="ml-auto text-xs font-semibold text-amber-700 underline underline-offset-2 dark:text-amber-400">
                    View overdue →
                </Link>
            </div>
            <div
                v-if="stats.fines_unpaid > 0"
                class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 dark:border-red-900/50 dark:bg-red-950/30"
            >
                <AlertCircle class="h-4 w-4 shrink-0 text-red-600 dark:text-red-400" />
                <span class="text-sm font-medium text-red-800 dark:text-red-300">
                    {{ formatCurrency(stats.fines_unpaid) }} in unpaid fines outstanding
                </span>
                <Link :href="nav.loans" class="ml-auto text-xs font-semibold text-red-700 underline underline-offset-2 dark:text-red-400">
                    View loans →
                </Link>
            </div>
        </div>

        <!-- Main grid: nav rows + sidebar -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

            <!-- Navigation rows (2/3) -->
            <div class="space-y-3 lg:col-span-2">

                <!-- Books -->
                <Link :href="nav.books" class="group block">
                    <div class="flex items-center gap-4 rounded-xl border bg-card px-5 py-4 shadow-sm transition-all duration-150 group-hover:border-blue-300 group-hover:shadow-md dark:group-hover:border-blue-700">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-500/10">
                            <BookOpen class="h-5 w-5 text-blue-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Books</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                <span class="font-medium text-foreground">{{ stats.total_books }}</span> titles ·
                                <span class="font-medium text-foreground">{{ stats.total_copies }}</span> copies ·
                                <span class="font-semibold text-green-600">{{ stats.available_copies }} available</span>
                            </p>
                        </div>
                        <ChevronRight class="h-4 w-4 shrink-0 text-muted-foreground transition-transform duration-150 group-hover:translate-x-1" />
                    </div>
                </Link>

                <!-- Loans -->
                <Link :href="nav.loans" class="group block">
                    <div class="flex items-center gap-4 rounded-xl border bg-card px-5 py-4 shadow-sm transition-all duration-150 group-hover:border-violet-300 group-hover:shadow-md dark:group-hover:border-violet-700">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-500/10">
                            <BookMarked class="h-5 w-5 text-violet-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Loans</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                <span class="font-medium text-foreground">{{ stats.active_loans }}</span> active ·
                                <span
                                    :class="stats.overdue_loans > 0 ? 'font-semibold text-red-500' : 'font-medium text-foreground'"
                                >{{ stats.overdue_loans }} overdue</span>
                            </p>
                        </div>
                        <span
                            v-if="stats.overdue_loans > 0"
                            class="mr-1 shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold tracking-wide text-red-600 dark:bg-red-950/60 dark:text-red-400"
                        >OVERDUE</span>
                        <ChevronRight class="h-4 w-4 shrink-0 text-muted-foreground transition-transform duration-150 group-hover:translate-x-1" />
                    </div>
                </Link>

                <!-- Members -->
                <Link :href="nav.members" class="group block">
                    <div class="flex items-center gap-4 rounded-xl border bg-card px-5 py-4 shadow-sm transition-all duration-150 group-hover:border-green-300 group-hover:shadow-md dark:group-hover:border-green-700">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-green-500/10">
                            <Users class="h-5 w-5 text-green-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Members</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                <span class="font-medium text-foreground">{{ stats.total_members }}</span> registered library members
                            </p>
                        </div>
                        <ChevronRight class="h-4 w-4 shrink-0 text-muted-foreground transition-transform duration-150 group-hover:translate-x-1" />
                    </div>
                </Link>

                <!-- Reservations -->
                <Link :href="nav.reservations" class="group block">
                    <div class="flex items-center gap-4 rounded-xl border bg-card px-5 py-4 shadow-sm transition-all duration-150 group-hover:border-orange-300 group-hover:shadow-md dark:group-hover:border-orange-700">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-500/10">
                            <Bookmark class="h-5 w-5 text-orange-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Reservations</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                <span class="font-medium text-foreground">{{ stats.pending_reservations }}</span> pending
                            </p>
                        </div>
                        <ChevronRight class="h-4 w-4 shrink-0 text-muted-foreground transition-transform duration-150 group-hover:translate-x-1" />
                    </div>
                </Link>
            </div>

            <!-- Rules sidebar (1/3) -->
            <div class="rounded-xl border bg-card shadow-sm">
                <div class="border-b px-5 py-3.5">
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-muted-foreground">Borrowing Rules</p>
                </div>
                <div class="divide-y">
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5 text-muted-foreground">
                            <DollarSign class="h-3.5 w-3.5" />
                            <span class="text-sm">Fine per day</span>
                        </div>
                        <span class="text-sm font-semibold">{{ formatCurrency(library.fine_per_day) }}</span>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5 text-muted-foreground">
                            <Clock class="h-3.5 w-3.5" />
                            <span class="text-sm">Grace period</span>
                        </div>
                        <span class="text-sm font-semibold">{{ library.grace_period_days }}d</span>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5 text-muted-foreground">
                            <Clock class="h-3.5 w-3.5" />
                            <span class="text-sm">Pickup window</span>
                        </div>
                        <span class="text-sm font-semibold">{{ library.pickup_window_days }}d</span>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5 text-muted-foreground">
                            <GraduationCap class="h-3.5 w-3.5" />
                            <span class="text-sm">Max — Student</span>
                        </div>
                        <span class="text-sm font-semibold">{{ library.max_books_student }} books</span>
                    </div>
                    <div class="flex items-center justify-between px-5 py-3">
                        <div class="flex items-center gap-2.5 text-muted-foreground">
                            <Briefcase class="h-3.5 w-3.5" />
                            <span class="text-sm">Max — Staff</span>
                        </div>
                        <span class="text-sm font-semibold">{{ library.max_books_staff }} books</span>
                    </div>
                </div>
                <!-- Available copies progress -->
                <div class="border-t px-5 py-4">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs text-muted-foreground">Copies on shelf</span>
                        <span class="text-xs font-semibold text-green-600">{{ stats.available_copies }} / {{ stats.total_copies }}</span>
                    </div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full bg-green-500 transition-all duration-500"
                            :style="{ width: stats.total_copies > 0 ? ((stats.available_copies / stats.total_copies) * 100).toFixed(1) + '%' : '0%' }"
                        />
                    </div>
                </div>
            </div>

        </div>

    </SchoolLayout>

    <!-- Edit Dialog -->
    <Dialog :open="editOpen" @update:open="editOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Edit Library</DialogTitle>
                <DialogDescription>Update library configuration and borrowing rules.</DialogDescription>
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
                        <Label for="lib-pickup">Pickup Window (days)</Label>
                        <Input id="lib-pickup" v-model="form.pickup_window_days" type="number" min="1" max="14" />
                        <InputError :message="form.errors.pickup_window_days" />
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
                <Button variant="outline" type="button" @click="editOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="saveEdit">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : 'Save Changes' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Delete Confirm -->
    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Library</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to delete <strong>{{ library.name }}</strong>? This cannot be undone and will remove all associated data.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive hover:bg-destructive/90" @click="deleteLibrary">Delete</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, AlertTriangle, Bookmark, BookMarked, BookOpen, Briefcase, ChevronRight, Clock, DollarSign, GraduationCap, Loader2, MapPin, Pencil, Trash2, Users } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';
import { ref } from 'vue';

interface Library {
    uuid: string;
    name: string;
    location: string | null;
    description: string | null;
    fine_per_day: number;
    grace_period_days: number;
    pickup_window_days: number;
    max_books_student: number;
    max_books_staff: number;
    is_active: boolean;
}

interface Stats {
    total_books: number;
    total_copies: number;
    available_copies: number;
    active_loans: number;
    overdue_loans: number;
    total_members: number;
    pending_reservations: number;
    fines_unpaid: number;
}

const props = defineProps<{
    library: Library;
    stats: Stats;
}>();

const nav = {
    books:        `/library-management/libraries/${props.library.uuid}/books`,
    loans:        `/library-management/libraries/${props.library.uuid}/loans`,
    reservations: `/library-management/libraries/${props.library.uuid}/reservations`,
    members:      `/library-management/libraries/${props.library.uuid}/members`,
};

const editOpen = ref(false);
const deleteDialogOpen = ref(false);

const form = useForm({
    name: props.library.name,
    location: props.library.location ?? '',
    description: props.library.description ?? '',
    fine_per_day: props.library.fine_per_day,
    grace_period_days: props.library.grace_period_days,
    pickup_window_days: props.library.pickup_window_days,
    max_books_student: props.library.max_books_student,
    max_books_staff: props.library.max_books_staff,
});

function openEdit() {
    form.name = props.library.name;
    form.location = props.library.location ?? '';
    form.description = props.library.description ?? '';
    form.fine_per_day = props.library.fine_per_day;
    form.grace_period_days = props.library.grace_period_days;
    form.pickup_window_days = props.library.pickup_window_days;
    form.max_books_student = props.library.max_books_student;
    form.max_books_staff = props.library.max_books_staff;
    editOpen.value = true;
}

function saveEdit() {
    form.patch(`/library-management/libraries/${props.library.uuid}`, {
        onSuccess: () => { editOpen.value = false; },
    });
}

function deleteLibrary() {
    router.delete(`/library-management/libraries/${props.library.uuid}`, {
        onSuccess: () => { deleteDialogOpen.value = false; },
    });
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: props.library.name, href: '#' },
    { title: 'Dashboard', href: '#' },
];

function formatCurrency(amount: number): string {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', minimumFractionDigits: 2 }).format(amount);
}
</script>
