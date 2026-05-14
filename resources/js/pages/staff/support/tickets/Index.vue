<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { Badge, badgeVariants } from '@/components/ui/badge';
import type { BadgeVariants } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { type BreadcrumbItem } from '@/types';
import { AlertCircle, Eye, Search } from 'lucide-vue-next';

interface User { id: number; name: string }
interface Category { id: number; name: string }
interface Ticket {
    uuid: string; title: string; priority: string; status: string;
    created_at: string; due_at: string | null; replies_count: number;
    submitter: User; assigned_agent: User | null; category: Category | null;
}
interface Option { value: string; label: string; variant: BadgeVariants['variant'] }
interface Paginated<T> { data: T[]; current_page: number; last_page: number; total: number }

const props = defineProps<{
    tickets: Paginated<Ticket>;
    filters: { status?: string; priority?: string; search?: string };
    statuses: Option[];
    priorities: Option[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/staff/dashboard' },
    { title: 'Support Tickets', href: '#' },
];

const filters = reactive({
    search:   props.filters.search   ?? '',
    status:   props.filters.status   ?? 'all',
    priority: props.filters.priority ?? 'all',
});

let timer: ReturnType<typeof setTimeout>;

function apply() {
    const p: Record<string, string> = {};
    if (filters.search)             p.search   = filters.search;
    if (filters.status   !== 'all') p.status   = filters.status;
    if (filters.priority !== 'all') p.priority = filters.priority;
    router.get('//staff.tutorsark.test/support/tickets', p, { preserveState: true, replace: true });
}

function onSearch() {
    clearTimeout(timer);
    timer = setTimeout(apply, 400);
}

function isOverdue(ticket: Ticket) {
    return ticket.due_at && new Date(ticket.due_at) < new Date() && ['open', 'in_progress', 'waiting_on_customer'].includes(ticket.status);
}
</script>

<template>
    <StaffLayout :breadcrumbs="breadcrumbs">
        <Head title="Support Tickets" />

        <div class="space-y-6 p-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Support Tickets</h1>
                <p class="text-sm text-muted-foreground">All customer support tickets.</p>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-2">
                <div class="relative flex-1 min-w-48">
                    <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input v-model="filters.search" placeholder="Search tickets…" class="pl-9" @input="onSearch" />
                </div>
                <Select v-model="filters.status" @update:model-value="apply">
                    <SelectTrigger class="w-40"><SelectValue placeholder="Status" /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All Statuses</SelectItem>
                        <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                    </SelectContent>
                </Select>
                <Select v-model="filters.priority" @update:model-value="apply">
                    <SelectTrigger class="w-36"><SelectValue placeholder="Priority" /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All Priorities</SelectItem>
                        <SelectItem v-for="p in priorities" :key="p.value" :value="p.value">{{ p.label }}</SelectItem>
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
                                <TableHead>Submitter</TableHead>
                                <TableHead>Category</TableHead>
                                <TableHead>Priority</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Assigned To</TableHead>
                                <TableHead>Replies</TableHead>
                                <TableHead>Opened</TableHead>
                                <TableHead></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="tickets.data.length === 0">
                                <TableCell colspan="8" class="py-10 text-center text-sm text-muted-foreground">No tickets found.</TableCell>
                            </TableRow>
                            <TableRow
                                v-for="ticket in tickets.data"
                                :key="ticket.uuid"
                                :class="isOverdue(ticket) ? 'bg-destructive/5' : ''"
                            >
                                <TableCell>
                                    <div class="flex items-center gap-1.5">
                                        <AlertCircle v-if="isOverdue(ticket)" class="h-3.5 w-3.5 text-destructive" />
                                        <span class="font-medium">{{ ticket.title }}</span>
                                    </div>
                                </TableCell>
                                <TableCell>{{ ticket.submitter.name }}</TableCell>
                                <TableCell>{{ ticket.category?.name ?? '—' }}</TableCell>
                                <TableCell><Badge :variant="priorities.find(p => p.value === ticket.priority)?.variant">{{ priorities.find(p => p.value === ticket.priority)?.label ?? ticket.priority }}</Badge></TableCell>
                                <TableCell><Badge :variant="statuses.find(s => s.value === ticket.status)?.variant">{{ statuses.find(s => s.value === ticket.status)?.label ?? ticket.status }}</Badge></TableCell>
                                <TableCell>{{ ticket.assigned_agent?.name ?? '—' }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ ticket.replies_count }}</TableCell>
                                <TableCell class="text-muted-foreground text-sm">{{ ticket.created_at }}</TableCell>
                                <TableCell class="text-right">
                                    <TooltipProvider>
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Link :href="`//staff.tutorsark.test/support/tickets/${ticket.uuid}`">
                                                    <Button variant="ghost" size="icon" class="h-8 w-8">
                                                        <Eye class="h-4 w-4" />
                                                    </Button>
                                                </Link>
                                            </TooltipTrigger>
                                            <TooltipContent>View ticket</TooltipContent>
                                        </Tooltip>
                                    </TooltipProvider>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <!-- Pagination -->
            <div v-if="tickets.last_page > 1" class="flex justify-center gap-2">
                <Button
                    v-for="page in tickets.last_page" :key="page"
                    :variant="page === tickets.current_page ? 'default' : 'outline'"
                    size="sm"
                    @click="apply"
                >{{ page }}</Button>
            </div>
        </div>
    </StaffLayout>
</template>
