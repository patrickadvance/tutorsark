<template>
    <SchoolLayout container title="School Calendar" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">School Calendar</h2>
                <p class="text-muted-foreground">Manage holidays, breaks and school events</p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                New Event
            </Button>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Year selector -->
            <Select v-model="filters.year" @update:model-value="applyFilters">
                <SelectTrigger class="w-28">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem v-for="y in yearOptions" :key="y" :value="String(y)">{{ y }}</SelectItem>
                </SelectContent>
            </Select>

            <!-- Month pills -->
            <div class="flex flex-wrap gap-1">
                <Button
                    v-for="m in monthOptions"
                    :key="m.value"
                    :variant="filters.month === m.value ? 'default' : 'outline'"
                    size="sm"
                    @click="setMonth(m.value)"
                >
                    {{ m.label }}
                </Button>
            </div>

            <!-- Type filter -->
            <Select v-model="filters.type" @update:model-value="applyFilters">
                <SelectTrigger class="w-36">
                    <SelectValue placeholder="All Types" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="t in eventTypes" :key="t.value" :value="t.value">{{ t.label }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Title</TableHead>
                            <TableHead>Date</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Applies To</TableHead>
                            <TableHead class="hidden md:table-cell">Location</TableHead>
                            <TableHead class="hidden md:table-cell">Flags</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="events.data.length === 0">
                            <TableCell colspan="7" class="py-10 text-center text-muted-foreground">
                                No events found for this period.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="event in events.data" :key="event.uuid">
                            <TableCell class="font-medium">{{ event.title }}</TableCell>
                            <TableCell class="whitespace-nowrap text-sm">
                                {{ formatDate(event.date) }}
                                <span v-if="event.end_date && event.end_date !== event.date" class="text-muted-foreground">
                                    – {{ formatDate(event.end_date) }}
                                </span>
                            </TableCell>
                            <TableCell>
                                <Badge
                                    variant="outline"
                                    :style="{
                                        backgroundColor: event.type_color + '20',
                                        color: event.type_color,
                                        borderColor: event.type_color + '40',
                                    }"
                                >
                                    {{ event.type_label }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary">{{ event.applies_to_label }}</Badge>
                            </TableCell>
                            <TableCell class="hidden text-muted-foreground md:table-cell">
                                {{ event.location || '—' }}
                            </TableCell>
                            <TableCell class="hidden md:table-cell">
                                <div class="flex flex-wrap gap-1">
                                    <Badge v-if="event.is_recurring" variant="outline" class="text-xs">Recurring</Badge>
                                    <Badge v-if="event.is_half_day" variant="outline" class="capitalize text-xs">
                                        Half Day ({{ event.half_day_period }})
                                    </Badge>
                                </div>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" title="Edit" @click="openEdit(event)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        title="Delete"
                                        class="text-destructive hover:text-destructive"
                                        @click="confirmDelete(event)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="events.total > events.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ events.from }}–{{ events.to }} of {{ events.total }}</span>
            <div class="flex gap-2">
                <Link v-if="events.prev_page_url" :href="events.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="events.next_page_url" :href="events.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>

        <!-- Create / Edit Dialog -->
        <CalendarEventDialog
            :open="dialog.open"
            :event="dialog.event"
            :event-types="eventTypes"
            :applies-to-opts="appliesToOpts"
            @update:open="dialog.open = $event"
        />

        <!-- Delete confirmation -->
        <AlertDialog v-model:open="deleteDialog.open">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Event?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Delete <strong>{{ deleteDialog.event?.title }}</strong>? This cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="deleteEvent"
                    >
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, destroy } from '@/routes/school/attendance-management/calendar-events';
import CalendarEventDialog from './partials/CalendarEventDialog.vue';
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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

// ── Types ──────────────────────────────────────────────────────────────────────

interface SelectOption {
    value: string;
    label: string;
}

interface CalendarEventItem {
    uuid: string;
    title: string;
    description: string | null;
    date: string;
    end_date: string | null;
    type: string;
    type_label: string;
    type_color: string;
    applies_to: string;
    applies_to_label: string;
    is_half_day: boolean;
    half_day_period: string | null;
    is_recurring: boolean;
    location: string | null;
}

interface PaginatedEvents {
    data: CalendarEventItem[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    events: PaginatedEvents;
    eventTypes: SelectOption[];
    appliesToOpts: SelectOption[];
    filters: { year?: string | number; month?: string; type?: string };
}

const props = defineProps<Props>();

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Attendance Management', href: '/attendance-management/dashboard' },
    { title: 'Calendar', href: '' },
];

// ── Year / Month options ───────────────────────────────────────────────────────

const currentYear = new Date().getFullYear();

const yearOptions = computed(() => {
    const years: number[] = [];
    for (let y = currentYear - 2; y <= currentYear + 3; y++) years.push(y);
    return years;
});

const monthOptions: SelectOption[] = [
    { value: 'all', label: 'All' },
    { value: '1', label: 'Jan' },
    { value: '2', label: 'Feb' },
    { value: '3', label: 'Mar' },
    { value: '4', label: 'Apr' },
    { value: '5', label: 'May' },
    { value: '6', label: 'Jun' },
    { value: '7', label: 'Jul' },
    { value: '8', label: 'Aug' },
    { value: '9', label: 'Sep' },
    { value: '10', label: 'Oct' },
    { value: '11', label: 'Nov' },
    { value: '12', label: 'Dec' },
];

// ── Filters ────────────────────────────────────────────────────────────────────

const filters = reactive({
    year:  String(props.filters?.year ?? currentYear),
    month: String(props.filters?.month ?? 'all'),
    type:  props.filters?.type ?? 'all',
});

const applyFilters = () => {
    router.get(
        index.url(),
        {
            year:  filters.year,
            month: filters.month !== 'all' ? filters.month : undefined,
            type:  filters.type !== 'all' ? filters.type : undefined,
        },
        { preserveState: true, replace: true },
    );
};

const setMonth = (month: string) => {
    filters.month = month;
    applyFilters();
};

// ── Date formatting ────────────────────────────────────────────────────────────

const formatDate = (dateStr: string) => {
    // Parse as local date to avoid UTC offset shifting the day
    const [year, month, day] = dateStr.split('-').map(Number);
    return new Date(year, month - 1, day).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

// ── Create / Edit Dialog ───────────────────────────────────────────────────────

const dialog = reactive<{ open: boolean; event: CalendarEventItem | null }>({
    open:  false,
    event: null,
});

const openCreate = () => {
    dialog.event = null;
    dialog.open  = true;
};

const openEdit = (event: CalendarEventItem) => {
    dialog.event = event;
    dialog.open  = true;
};

// ── Delete ─────────────────────────────────────────────────────────────────────

const deleteDialog = reactive<{ open: boolean; event: CalendarEventItem | null }>({
    open:  false,
    event: null,
});

const confirmDelete = (event: CalendarEventItem) => {
    deleteDialog.event = event;
    deleteDialog.open  = true;
};

const deleteEvent = () => {
    if (!deleteDialog.event) return;
    router.delete(destroy.url({ calendar_event: deleteDialog.event.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            deleteDialog.open  = false;
            deleteDialog.event = null;
        },
    });
};
</script>
