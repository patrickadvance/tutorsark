<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Badge } from '@/components/ui/badge';
import type { BadgeVariants } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Sheet, SheetContent, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { RichTextEditor } from '@/components/ui/rich-text-editor';
import FileAttachmentInput from '@/components/support/FileAttachmentInput.vue';
import { type BreadcrumbItem } from '@/types';
import { Eye, Loader2, Plus, Search, TicketSlash } from 'lucide-vue-next';

interface Category { id: number; name: string }
interface Ticket {
    uuid: string; title: string; priority: string; status: string;
    created_at: string; replies_count: number; category: Category | null;
}
interface Option { value: string; label: string; variant: BadgeVariants['variant'] }
interface Paginated<T> { data: T[]; current_page: number; last_page: number; total: number }

const props = defineProps<{
    tickets: Paginated<Ticket>;
    filters: { status?: string; priority?: string; search?: string };
    statuses: Option[];
    priorities: Option[];
    categories: Category[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Support Tickets', href: '#' },
];

// ── Filters (individual refs to avoid Reka UI SplitterGroup watcher loop) ──
const searchFilter   = ref(props.filters.search   ?? '');
const statusFilter   = ref(props.filters.status   ?? 'all');
const priorityFilter = ref(props.filters.priority ?? 'all');
let timer: ReturnType<typeof setTimeout>;

function applyFilters() {
    const p: Record<string, string> = {};
    if (searchFilter.value)               p.search   = searchFilter.value;
    if (statusFilter.value   !== 'all')   p.status   = statusFilter.value;
    if (priorityFilter.value !== 'all')   p.priority = priorityFilter.value;
    router.get('/support/tickets', p, { preserveState: true, replace: true });
}
function onSearch() { clearTimeout(timer); timer = setTimeout(applyFilters, 400); }

// ── Create ticket dialog ──
const createOpen = ref(false);
const form = useForm({ title: '', description: '', priority: 'medium', category_id: '', attachments: [] as File[] });
const formPriority   = ref('medium');
const formCategoryId = ref('none');

function openCreate() {
    form.reset();
    form.attachments = [];
    formPriority.value   = 'medium';
    formCategoryId.value = 'none';
    createOpen.value = true;
}

function submitCreate() {
    form.priority    = formPriority.value;
    form.category_id = formCategoryId.value === 'none' ? '' : formCategoryId.value;
    form.transform(data => ({
        ...data,
        category_id: data.category_id === '' ? null : data.category_id,
    })).post('/support/tickets', {
        onSuccess: () => { createOpen.value = false; },
    });
}

// ── Helpers ──
function findOption(options: Option[], value: string) {
    return options.find(o => o.value === value);
}
</script>

<template>
    <Head title="My Support Tickets" />

    <SchoolLayout container title="Support Tickets" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">My Tickets</h2>
                <p class="text-sm text-muted-foreground">Track and manage your support requests.</p>
            </div>
            <Button size="sm" @click="openCreate">
                <Plus class="mr-2 h-4 w-4" /> New Ticket
            </Button>
        </div>

        <!-- Filters -->
        <div class="mb-4 flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-48">
                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input v-model="searchFilter" placeholder="Search tickets…" class="pl-9" @input="onSearch" />
            </div>
            <Select v-model="statusFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-44"><SelectValue placeholder="All Statuses" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="priorityFilter" @update:model-value="applyFilters">
                <SelectTrigger class="w-40"><SelectValue placeholder="All Priorities" /></SelectTrigger>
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
                            <TableHead>Category</TableHead>
                            <TableHead>Priority</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead>Replies</TableHead>
                            <TableHead>Opened</TableHead>
                            <TableHead></TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="tickets.data.length === 0">
                            <TableCell colspan="6" class="py-14 text-center">
                                <TicketSlash class="mx-auto mb-3 h-10 w-10 text-muted-foreground/40" />
                                <p class="text-sm font-medium text-muted-foreground">No tickets yet.</p>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    <button type="button" class="text-primary underline" @click="openCreate">Open your first ticket</button>
                                </p>
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="ticket in tickets.data" :key="ticket.uuid"
                            class="cursor-pointer"
                            @click="router.visit(`/support/tickets/${ticket.uuid}`)"
                        >
                            <TableCell class="font-medium">{{ ticket.title }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ ticket.category?.name ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge :variant="findOption(priorities, ticket.priority)?.variant">
                                    {{ findOption(priorities, ticket.priority)?.label ?? ticket.priority }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="findOption(statuses, ticket.status)?.variant">
                                    {{ findOption(statuses, ticket.status)?.label ?? ticket.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ ticket.replies_count }}</TableCell>
                            <TableCell class="text-sm text-muted-foreground">{{ ticket.created_at }}</TableCell>
                            <TableCell class="text-right">
                                <TooltipProvider>
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Button variant="ghost" size="icon" class="h-8 w-8"
                                                @click.stop="router.visit(`/support/tickets/${ticket.uuid}`)">
                                                <Eye class="h-4 w-4" />
                                            </Button>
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
        <div v-if="tickets.last_page > 1" class="mt-4 flex justify-center gap-2">
            <Button
                v-for="page in tickets.last_page" :key="page"
                :variant="page === tickets.current_page ? 'default' : 'outline'"
                size="sm"
                @click="router.get('/support/tickets', {
                    ...(searchFilter ? { search: searchFilter } : {}),
                    ...(statusFilter !== 'all' ? { status: statusFilter } : {}),
                    ...(priorityFilter !== 'all' ? { priority: priorityFilter } : {}),
                    page: String(page)
                }, { preserveState: true })"
            >{{ page }}</Button>
        </div>

        <!-- Create Ticket Sheet -->
        <Sheet v-model:open="createOpen">
            <SheetContent side="right" class="w-full sm:max-w-lg overflow-y-auto">
                <SheetHeader>
                    <SheetTitle>Open a Support Ticket</SheetTitle>
                </SheetHeader>
                <form @submit.prevent="submitCreate" class="space-y-4 mt-6">
                    <div class="space-y-1.5">
                        <Label for="c-title">Title <span class="text-destructive">*</span></Label>
                        <Input id="c-title" v-model="form.title" placeholder="Brief summary of the issue" />
                        <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label>Priority <span class="text-destructive">*</span></Label>
                            <Select v-model="formPriority">
                                <SelectTrigger><SelectValue placeholder="Select priority" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="p in priorities" :key="p.value" :value="p.value">
                                        {{ p.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p v-if="form.errors.priority" class="text-xs text-destructive">{{ form.errors.priority }}</p>
                        </div>
                        <div class="space-y-1.5">
                            <Label>Category</Label>
                            <Select v-model="formCategoryId">
                                <SelectTrigger><SelectValue placeholder="Select category" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">None</SelectItem>
                                    <SelectItem v-for="c in categories" :key="c.id" :value="String(c.id)">
                                        {{ c.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="c-desc">Description <span class="text-destructive">*</span></Label>
                        <RichTextEditor
                            id="c-desc"
                            v-model="form.description"
                            placeholder="Describe the issue in detail…"
                            :max-length="5000"
                        />
                        <p v-if="form.errors.description" class="text-xs text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <FileAttachmentInput
                            v-model="form.attachments"
                            :disabled="form.processing"
                        />
                        <p v-if="form.errors['attachments.0']" class="text-xs text-destructive">{{ form.errors['attachments.0'] }}</p>
                    </div>

                    <SheetFooter class="gap-2 pt-2">
                        <Button type="button" variant="outline" :disabled="form.processing" @click="createOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing" class="gap-1.5">
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                            Submit Ticket
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    </SchoolLayout>
</template>
