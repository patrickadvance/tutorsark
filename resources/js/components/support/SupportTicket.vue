<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge, badgeVariants } from '@/components/ui/badge';
import type { BadgeVariants } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import TicketAttachments from '@/components/support/TicketAttachments.vue';
import type { User } from '@/types';
import { AlertTriangle, Bell, BellOff, Clock, Loader2, MessageCircle, Paperclip, Pencil, UserCheck } from 'lucide-vue-next';

const getInitials = (name: string) =>
    name.split(' ').slice(0, 2).map(n => n[0]).join('').toUpperCase();

interface Author { id: number; name: string; avatar?: string }
interface Agent  { id: number; name: string }
interface Category { id: number; name: string }
interface Option { value: string; label: string; variant: BadgeVariants['variant'] }
interface Attachment {
    uuid: string;
    original_name: string;
    size: number;
    mime_type: string;
    uploaded_by: number;
}

interface Ticket {
    uuid: string;
    title: string;
    description: string;
    status: string;
    priority: string;
    created_at: string;
    due_at?: string | null;
    is_overdue_flag: boolean;
    notify_via_email: boolean;
    category: Category | null;
    submitter: Author;
    assigned_agent?: Agent | null;
    replies: unknown[];
    documents: Attachment[];
}

const props = defineProps<{
    ticket: Ticket;
    statuses?: Option[];
    priorities?: Option[];
    agents?: Agent[];
    isStaff: boolean;
    statusUrl?: string;
    priorityUrl?: string;
    assignUrl?: string;
    updateUrl?: string;          // school: notify_via_email only
    attachmentDownloadBase?: string;
}>();

const page = usePage();
const authUser = computed(() => page.props.auth?.user as User | undefined);

const currentStatus   = () => props.statuses?.find(s => s.value === props.ticket.status);
const currentPriority = () => props.priorities?.find(p => p.value === props.ticket.priority);
const statusOptions   = computed<StatusOption[]>(() =>
    (props.statuses ?? []).map(o => ({ ...o, variant: o.variant ?? undefined }))
);
const replyCount      = computed(() => (props.ticket.replies as unknown[]).length);

// Status dialog — delegated to ChangeStatusDialog
const statusOpen = ref(false);

// Priority dialog
const priorityOpen  = ref(false);
const priorityValue = ref(props.ticket.priority);
const priorityForm  = useForm({ priority: props.ticket.priority });

function openPriorityDialog() { priorityValue.value = props.ticket.priority; priorityOpen.value = true; }
function savePriority() {
    priorityForm.priority = priorityValue.value;
    priorityForm.patch(props.priorityUrl!, { onSuccess: () => { priorityOpen.value = false; } });
}

// Assign agent dialog
const assignOpen  = ref(false);
const assignValue = ref<string>(props.ticket.assigned_agent?.id.toString() ?? 'unassigned');
const assignForm  = useForm<{ assigned_to: number | null }>({ assigned_to: props.ticket.assigned_agent?.id ?? null });

function openAssignDialog() { assignValue.value = props.ticket.assigned_agent?.id.toString() ?? 'unassigned'; assignOpen.value = true; }
function saveAssign() {
    assignForm.assigned_to = assignValue.value !== 'unassigned' ? parseInt(assignValue.value) : null;
    assignForm.patch(props.assignUrl!, { onSuccess: () => { assignOpen.value = false; } });
}

// Email notification toggle (submitter only)
const notifyForm = useForm({ notify_via_email: props.ticket.notify_via_email });
function toggleNotify(val: boolean) {
    notifyForm.notify_via_email = val;
    notifyForm.patch(props.updateUrl!, { preserveScroll: true });
}
</script>

<template>
    <!-- ─── Gradient background wrapper ───────────────────────────────────── -->
    <div class="mb-6 rounded-2xl bg-linear-to-br from-primary/8 via-background to-muted/30 p-0.5 ring-1 ring-border/40">
        <Card>
            <!-- ─── Card header: badges + title + description ────────────── -->
            <CardHeader class="p-0">
                <!-- Submitter section -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-b bg-muted/30 p-4">
                    <div class="flex items-center gap-3">
                        <Avatar class="h-9 w-9 ring-2 ring-primary/25 ring-offset-1 ring-offset-background">
                            <AvatarImage v-if="ticket.submitter.avatar" :src="ticket.submitter.avatar" :alt="ticket.submitter.name" />
                            <AvatarFallback class="bg-primary text-primary-foreground text-xs font-bold">
                                {{ getInitials(ticket.submitter.name) }}
                            </AvatarFallback>
                        </Avatar>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ ticket.submitter.name }}</p>
                            <p class="text-xs text-muted-foreground">Submitted {{ ticket.created_at }}</p>
                        </div>
                    </div>

                     <!-- Badges + overdue -->
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Status badge -->
                        <button
                            v-if="isStaff && statuses"
                            type="button"
                            :class="[badgeVariants({ variant: currentStatus()?.variant }), 'gap-1.5 cursor-pointer hover:opacity-75 transition-opacity']"
                            title="Click to change status"
                            @click="statusOpen = true"
                        >
                            {{ currentStatus()?.label ?? ticket.status }}
                            <Pencil class="h-2.5 w-2.5" />
                        </button>
                        <Badge v-else :variant="currentStatus()?.variant">
                            {{ currentStatus()?.label ?? ticket.status }}
                        </Badge>

                        <!-- Priority badge -->
                        <button
                            v-if="isStaff && priorities"
                            type="button"
                            :class="[badgeVariants({ variant: currentPriority()?.variant }), 'gap-1.5 cursor-pointer hover:opacity-75 transition-opacity']"
                            title="Click to change priority"
                            @click="openPriorityDialog"
                        >
                            {{ currentPriority()?.label ?? ticket.priority }} priority
                            <Pencil class="h-2.5 w-2.5" />
                        </button>
                        <Badge v-else :variant="currentPriority()?.variant">
                            {{ currentPriority()?.label ?? ticket.priority }} priority
                        </Badge>

                        <!-- Overdue pill -->
                        <span
                            v-if="ticket.is_overdue_flag"
                            class="flex items-center gap-1 rounded-full bg-destructive/10 px-2 py-0.5 text-[10px] font-semibold text-destructive"
                        >
                            <AlertTriangle class="h-2.5 w-2.5" /> Overdue
                        </span>

                        <span class="shrink-0 rounded-full bg-primary/10 px-2.5 py-0.5 text-[10px] font-semibold text-primary">
                            Submitter
                        </span>
                    </div>
                </div>
            </CardHeader>

            <!-- ─── Card body: ticket title + description ───────────────── -->
            <CardContent class="px-5 pt-5 pb-0">
                <!-- Title -->
                <h2 class="text-xl font-bold tracking-tight leading-snug sm:text-2xl">
                    {{ ticket.title }}
                </h2>

                <!-- Description block -->
                <div class="mt-3 mb-3 rounded-lg border border-border/60 bg-muted/30 px-4 py-3.5">
                    <div
                        class="prose prose-sm dark:prose-invert max-w-none text-foreground/85"
                        v-html="ticket.description"
                    />
                </div>

                <!-- Ticket attachments -->
                <div v-if="ticket.documents?.length && attachmentDownloadBase" class="mb-5">
                    <p class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                        <Paperclip class="h-3 w-3" /> Attachments
                    </p>
                    <TicketAttachments
                        :documents="ticket.documents"
                        :download-base="attachmentDownloadBase"
                    />
                </div>
            </CardContent>
            <!-- ─── Card footer: meta ───────────────────────────────────── -->
            <CardFooter class="flex-wrap gap-x-6 gap-y-3 border-t bg-muted/20 px-5 py-3.5">
                <div v-if="ticket.category" class="space-y-0.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Category</p>
                    <p class="text-sm font-medium">{{ ticket.category.name }}</p>
                </div>

                <!-- Assigned agent -->
                <div class="space-y-0.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Assigned to</p>
                    <button
                        v-if="isStaff && agents"
                        type="button"
                        class="flex items-center gap-1.5 text-sm font-medium hover:text-primary transition-colors"
                        title="Click to assign"
                        @click="openAssignDialog"
                    >
                        <UserCheck class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                        {{ ticket.assigned_agent?.name ?? 'Unassigned' }}
                        <Pencil class="h-2.5 w-2.5 text-muted-foreground" />
                    </button>
                    <p v-else class="flex items-center gap-1.5 text-sm font-medium">
                        <UserCheck class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                        {{ ticket.assigned_agent?.name ?? 'Unassigned' }}
                    </p>
                </div>

                <div class="space-y-0.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Replies</p>
                    <p class="flex items-center gap-1.5 text-sm font-medium">
                        <MessageCircle class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                        {{ replyCount }} {{ replyCount === 1 ? 'reply' : 'replies' }}
                    </p>
                </div>

                <div v-if="ticket.due_at" class="space-y-0.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">SLA Due</p>
                    <p
                        class="flex items-center gap-1.5 text-sm font-medium"
                        :class="ticket.is_overdue_flag ? 'text-destructive' : ''"
                    >
                        <Clock class="h-3.5 w-3.5 shrink-0" />
                        {{ ticket.due_at }}
                    </p>
                </div>

                <!-- Email notification toggle (submitter / non-staff only) -->
                <div v-if="!isStaff && updateUrl" class="ml-auto flex items-center gap-2.5">
                    <component :is="notifyForm.notify_via_email ? Bell : BellOff"
                        class="h-3.5 w-3.5 shrink-0"
                        :class="notifyForm.notify_via_email ? 'text-primary' : 'text-muted-foreground'"
                    />
                    <Label for="notify-toggle" class="cursor-pointer text-xs text-muted-foreground select-none">
                        Email me on new replies
                    </Label>
                    <Switch
                        id="notify-toggle"
                        v-model:model-value="notifyForm.notify_via_email"
                        :disabled="notifyForm.processing"
                        @update:model-value="toggleNotify"
                    />
                </div>
            </CardFooter>
        </Card>
    </div>

    <!-- ─── Change Status dialog ──────────────────────────────────────────── -->
    <ChangeStatusDialog
        v-if="isStaff && statuses"
        v-model:open="statusOpen"
        :submit-url="statusUrl!"
        :current-status="ticket.status"
        :statuses="statusOptions"
        title="Change Ticket Status"
    />

    <!-- ─── Assign Agent dialog ─────────────────────────────────────────── -->
    <Dialog v-if="isStaff && agents" v-model:open="assignOpen">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Assign Ticket</DialogTitle>
            </DialogHeader>
            <div class="space-y-4 py-2">
                <!-- Current assignee -->
                <div v-if="ticket.assigned_agent" class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm">
                    <span class="text-muted-foreground">Currently assigned to:</span>
                    <span class="font-medium">{{ ticket.assigned_agent.name }}</span>
                </div>
                <!-- Agent select -->
                <div class="space-y-2">
                    <Label>Assign to</Label>
                    <Select v-model="assignValue">
                        <SelectTrigger>
                            <SelectValue placeholder="Select an agent…" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="unassigned">(Unassigned)</SelectItem>
                            <SelectItem v-for="agent in agents" :key="agent.id" :value="agent.id.toString()">
                                {{ agent.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>
            <DialogFooter>
                <Button variant="outline" :disabled="assignForm.processing" @click="assignOpen = false">Cancel</Button>
                <Button :disabled="assignForm.processing" class="gap-1.5" @click="saveAssign">
                    <Loader2 v-if="assignForm.processing" class="h-4 w-4 animate-spin" />
                    <UserCheck v-else class="h-4 w-4" />
                    Assign
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- ─── Change Priority dialog ────────────────────────────────────────── -->
    <Dialog v-if="isStaff && priorities" v-model:open="priorityOpen">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Change Priority</DialogTitle>
            </DialogHeader>
            <div class="space-y-1.5 py-2">
                <Label>New Priority</Label>
                <Select v-model="priorityValue">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="p in priorities" :key="p.value" :value="p.value">
                            {{ p.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <DialogFooter>
                <Button variant="outline" :disabled="priorityForm.processing" @click="priorityOpen = false">Cancel</Button>
                <Button :disabled="priorityForm.processing" class="gap-1.5" @click="savePriority">
                    <Loader2 v-if="priorityForm.processing" class="h-4 w-4 animate-spin" />
                    Save
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>
