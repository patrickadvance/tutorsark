<template>
    <SchoolLayout container title="All Reservations" class="space-y-4" :breadcrumbs="breadcrumbs">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">All Reservations</h2>
                <p class="text-muted-foreground">Across all libraries</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <Input v-model="filters.search" placeholder="Search book title or member name…" class="w-full sm:max-w-xs" @input="search" />
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-44"><SelectValue placeholder="Status" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="opt in statuses" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.library" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-48"><SelectValue placeholder="Library" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Libraries</SelectItem>
                    <SelectItem v-for="lib in libraries" :key="lib.uuid" :value="lib.uuid">{{ lib.name }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Book</TableHead>
                            <TableHead>Member</TableHead>
                            <TableHead>Library</TableHead>
                            <TableHead>Reserved</TableHead>
                            <TableHead>Expires</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="reservations.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">No reservations found.</TableCell>
                        </TableRow>
                        <TableRow v-for="res in reservations.data" :key="res.uuid">
                            <TableCell>
                                <div class="font-medium">{{ res.book?.title }}</div>
                                <div class="text-xs text-muted-foreground">{{ res.book?.author }}</div>
                            </TableCell>
                            <TableCell>
                                <div>{{ res.member?.user?.name }}</div>
                                <div class="font-mono text-xs text-muted-foreground">{{ res.member?.membership_number }}</div>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ res.library?.name }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ formatDate(res.reserved_at) }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ res.expires_at ? formatDate(res.expires_at) : '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="(statusVariant(res.status) as any)">{{ statusLabel(res.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Button
                                    v-if="res.status === 'pending' || res.status === 'ready_for_pickup'"
                                    variant="ghost" size="icon"
                                    class="text-destructive hover:text-destructive"
                                    title="Cancel reservation"
                                    @click="confirmCancel(res)"
                                >
                                    <X class="h-4 w-4" />
                                </Button>
                                <span v-else class="text-sm text-muted-foreground">—</span>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="reservations.last_page > 1" class="flex justify-end gap-2">
            <Button variant="outline" size="sm" :disabled="!reservations.prev_page_url" @click="goToPage(reservations.current_page - 1)">Previous</Button>
            <span class="flex items-center px-2 text-sm text-muted-foreground">{{ reservations.current_page }} / {{ reservations.last_page }}</span>
            <Button variant="outline" size="sm" :disabled="!reservations.next_page_url" @click="goToPage(reservations.current_page + 1)">Next</Button>
        </div>

    </SchoolLayout>

    <!-- Cancel Confirmation -->
    <AlertDialog :open="cancelDialogOpen" @update:open="cancelDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Cancel Reservation?</AlertDialogTitle>
                <AlertDialogDescription>
                    Cancel the reservation for <strong>{{ cancelTarget?.book?.title }}</strong>
                    by <strong>{{ cancelTarget?.member?.user?.name }}</strong>? This cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="cancelDialogOpen = false">Keep</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive hover:bg-destructive/90" @click="submitCancel">
                    Cancel Reservation
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface LibraryOption { uuid: string; name: string; }
interface Reservation {
    uuid: string;
    reserved_at: string;
    expires_at: string | null;
    status: string;
    library: LibraryOption | null;
    book: { title: string; author: string } | null;
    member: { membership_number: string; user: { name: string } | null } | null;
}
interface EnumOption { value: string; label: string; variant: string; }

const props = defineProps<{
    reservations: { data: Reservation[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    libraries: LibraryOption[];
    statuses: EnumOption[];
    filters: { search?: string; status?: string; library?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: 'Reservations', href: '#' },
];

const baseUrl = '/library-management/reservations';

const filters = reactive({
    search:  props.filters.search ?? '',
    status:  props.filters.status ?? 'all',
    library: props.filters.library ?? 'all',
});

const cancelDialogOpen = ref(false);
const cancelTarget = ref<Reservation | null>(null);

function confirmCancel(res: Reservation) { cancelTarget.value = res; cancelDialogOpen.value = true; }

function submitCancel() {
    if (!cancelTarget.value) return;
    const resUrl = `/library-management/libraries/${cancelTarget.value.library?.uuid}/reservations`;
    router.patch(`${resUrl}/${cancelTarget.value.uuid}/cancel`, {}, {
        onSuccess: () => { cancelDialogOpen.value = false; cancelTarget.value = null; },
    });
}

function statusVariant(s: string) { return props.statuses.find(x => x.value === s)?.variant ?? 'outline'; }
function statusLabel(s: string)   { return props.statuses.find(x => x.value === s)?.label ?? s; }
function formatDate(d: string)    { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); }

let searchTimer: ReturnType<typeof setTimeout>;
function search() { clearTimeout(searchTimer); searchTimer = setTimeout(applyFilters, 400); }

function applyFilters() {
    router.get(baseUrl, {
        search:  filters.search || undefined,
        status:  filters.status !== 'all' ? filters.status : undefined,
        library: filters.library !== 'all' ? filters.library : undefined,
    }, { preserveState: true, replace: true });
}

function goToPage(page: number) {
    router.get(baseUrl, {
        page,
        search:  filters.search || undefined,
        status:  filters.status !== 'all' ? filters.status : undefined,
        library: filters.library !== 'all' ? filters.library : undefined,
    }, { preserveState: true });
}
</script>
