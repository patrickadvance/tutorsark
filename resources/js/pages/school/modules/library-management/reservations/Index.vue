<template>
    <SchoolLayout container title="Reservations" class="space-y-4" :breadcrumbs="breadcrumbs">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Reservations</h2>
                <p class="text-muted-foreground">{{ library.name }}</p>
            </div>
    </div>

        <!-- Status filter -->
        <div class="flex items-center gap-2">
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-40"><SelectValue placeholder="Status" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="opt in statuses" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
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
                            <TableHead>Reserved</TableHead>
                            <TableHead>Expires</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="reservations.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">No reservations found.</TableCell>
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
                            <TableCell class="text-sm text-muted-foreground">{{ formatDate(res.reserved_at) }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">
                                {{ res.expires_at ? formatDate(res.expires_at) : '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge :variant="(statusVariant(res.status) as any)">{{ statusLabel(res.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <Button
                                    v-if="res.status === 'pending'"
                                    variant="ghost"
                                    size="sm"
                                    class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                    @click="confirmCancel(res)"
                                >
                                    Cancel
                                </Button>
                                <span v-else class="text-muted-foreground">—</span>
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
                    This will cancel the reservation for <strong>{{ cancelTarget?.book?.title }}</strong>
                    by <strong>{{ cancelTarget?.member?.user?.name }}</strong>. This cannot be undone.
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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

interface Reservation {
    uuid: string;
    reserved_at: string;
    expires_at: string | null;
    status: string;
    book: { title: string; author: string } | null;
    member: { membership_number: string; user: { name: string } | null } | null;
}
interface Library { uuid: string; name: string; }
interface EnumOption { value: string; label: string; variant: string; }

const props = defineProps<{
    library: Library;
    reservations: { data: Reservation[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    statuses: EnumOption[];
    filters: { status?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: props.library.name, href: `/library-management/libraries/${props.library.uuid}` },
    { title: 'Reservations', href: '#' },
];

const baseUrl = `/library-management/libraries/${props.library.uuid}/reservations`;

const filters = reactive({ status: props.filters.status ?? 'all' });

const cancelDialogOpen = ref(false);
const cancelTarget = ref<Reservation | null>(null);

function confirmCancel(res: Reservation) {
    cancelTarget.value = res;
    cancelDialogOpen.value = true;
}

function submitCancel() {
    if (!cancelTarget.value) return;
    router.patch(`${baseUrl}/${cancelTarget.value.uuid}/cancel`, {}, {
        onSuccess: () => { cancelDialogOpen.value = false; cancelTarget.value = null; },
    });
}

function statusVariant(s: string) { return props.statuses.find(x => x.value === s)?.variant ?? 'outline'; }
function statusLabel(s: string) { return props.statuses.find(x => x.value === s)?.label ?? s; }
function formatDate(d: string) { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); }

function applyFilters() {
    router.get(baseUrl, { status: filters.status !== 'all' ? filters.status : undefined }, { preserveState: true, replace: true });
}
function goToPage(page: number) { router.get(baseUrl, { ...filters, page }, { preserveState: true }); }
</script>
