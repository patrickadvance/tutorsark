<template>
    <SchoolLayout container :title="hostel.name" class="space-y-4 pb-6" :breadcrumbs="breadcrumbs">

        <!-- ─── Hostel header card ─────────────────────────────────────────────── -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="flex items-start justify-between gap-4 p-4 sm:p-5">
                <div class="flex min-w-0 items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 ring-2 ring-primary/20">
                        <Building2 class="h-5 w-5 text-primary" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h1 class="text-base font-semibold leading-tight">{{ hostel.name }}</h1>
                            <Badge v-if="hostel.code" variant="outline" class="font-mono text-[10px]">{{ hostel.code }}</Badge>
                            <Badge :variant="(getStatusOption(hostel.status)?.variant ?? 'secondary') as any" class="text-[10px]">
                                {{ getStatusOption(hostel.status)?.label ?? hostel.status }}
                            </Badge>
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground capitalize">
                            {{ hostel.gender }} hostel<span v-if="hostel.location"> · {{ hostel.location }}</span>
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 gap-2">
                    <template v-if="canEdit">
                        <Button variant="outline" size="sm" class="gap-1.5" @click="openEdit">
                            <Pencil class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Edit</span>
                        </Button>
                        <Button variant="outline" size="sm" class="gap-1.5" @click="statusDialogOpen = true">
                            <RefreshCw class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Status</span>
                        </Button>
                    </template>
                    <Button v-if="canDelete" variant="outline" size="sm" class="gap-1.5 border-destructive/30 text-destructive hover:bg-destructive/10" @click="deleteDialogOpen = true">
                        <Trash2 class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Delete</span>
                    </Button>
                </div>
            </div>

            <!-- Info strip -->
            <div class="grid grid-cols-2 divide-x border-t sm:grid-cols-4 sm:divide-y-0">
                <div class="px-4 py-3 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Capacity</p>
                    <p class="mt-0.5 text-sm font-medium">{{ hostel.capacity }}</p>
                </div>
                <div class="px-4 py-3 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Rooms</p>
                    <p class="mt-0.5 text-sm font-medium">{{ roomCount }}</p>
                </div>
                <div class="border-t px-4 py-3 sm:border-t-0 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Gender</p>
                    <p class="mt-0.5 text-sm font-medium capitalize">{{ hostel.gender }}</p>
                </div>
                <div class="border-t px-4 py-3 sm:border-t-0 sm:px-5">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Warden</p>
                    <p class="mt-0.5 text-sm font-medium">{{ hostel.warden?.name ?? '—' }}</p>
                </div>
            </div>

            <!-- Notes strip -->
            <div v-if="hostel.description" class="border-t px-4 py-3 sm:px-5">
                <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Description</p>
                <p class="mt-0.5 text-sm leading-relaxed text-muted-foreground">{{ hostel.description }}</p>
            </div>
        </div>

        <!-- ─── Navigation grid ───────────────────────────────────────────────── -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Link :href="roomsIndex.url({ hostel: hostel.uuid })" class="block">
                <div class="group flex items-center justify-between rounded-xl border bg-card p-4 shadow-sm transition-colors hover:bg-muted/40">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10">
                            <DoorOpen class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <p class="text-sm font-medium">Rooms</p>
                            <p class="text-xs text-muted-foreground">
                                <span v-if="roomCount > 0">{{ roomCount }} room{{ roomCount === 1 ? '' : 's' }}</span>
                                <span v-else>Manage rooms and allocations</span>
                            </p>
                        </div>
                    </div>
                    <ChevronRight class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                </div>
            </Link>
        </div>

    </SchoolLayout>

    <!-- ─── Edit Dialog ────────────────────────────────────────────────────────── -->
    <Dialog :open="editDialogOpen" @update:open="editDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>Edit Hostel</DialogTitle>
                <DialogDescription>Manage boarding house details and capacity.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Hostel Name <span class="text-destructive">*</span></Label>
                        <Input v-model="editForm.name" placeholder="Block A Hostel" />
                        <InputError :message="editForm.errors.name" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Code</Label>
                        <Input v-model="editForm.code" placeholder="HST-A" />
                        <InputError :message="editForm.errors.code" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Gender <span class="text-destructive">*</span></Label>
                        <Select v-model="editForm.gender">
                            <SelectTrigger><SelectValue placeholder="Select gender" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="boys">Boys</SelectItem>
                                <SelectItem value="girls">Girls</SelectItem>
                                <SelectItem value="mixed">Mixed</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="editForm.errors.gender" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Capacity <span class="text-destructive">*</span></Label>
                        <Input v-model="editForm.capacity" type="number" min="0" />
                        <InputError :message="editForm.errors.capacity" />
                    </div>
                    <div class="space-y-1.5">
                        <Label>Location</Label>
                        <Input v-model="editForm.location" placeholder="North Wing" />
                        <InputError :message="editForm.errors.location" />
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label>Description</Label>
                        <Textarea v-model="editForm.description" placeholder="Optional notes about this hostel..." rows="2" />
                        <InputError :message="editForm.errors.description" />
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="editDialogOpen = false">Cancel</Button>
                <Button type="button" class="gap-1.5" :disabled="editForm.processing" @click="submitEdit">
                    <Loader2 v-if="editForm.processing" class="h-4 w-4 animate-spin" />
                    {{ editForm.processing ? 'Saving…' : 'Save Changes' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="changeStatus.url({ hostel: hostel.uuid })"
        :current-status="hostel.status"
        :statuses="statuses"
        title="Change Hostel Status"
        :description="`Update the status for <strong>${hostel.name}</strong>.`"
    />

    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Hostel</AlertDialogTitle>
                <AlertDialogDescription>
                    Are you sure you want to delete <strong>{{ hostel.name }}</strong>?
                    Existing rooms and allocation history will be preserved.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive text-destructive-foreground hover:bg-destructive/90" @click="executeDelete">
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import InputError from '@/components/InputError.vue';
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
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { changeStatus, destroy, index as hostelsIndex, update } from '@/routes/school/hostel-management/hostels';
import { index as roomsIndex } from '@/routes/school/hostel-management/hostel-rooms';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Building2, ChevronRight, DoorOpen, Loader2, Pencil, RefreshCw, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface HostelDetail {
    uuid: string;
    name: string;
    code?: string | null;
    gender: string;
    capacity: number;
    location?: string | null;
    description?: string | null;
    status: string;
    warden?: { id: number; name: string } | null;
}

interface Props {
    hostel: HostelDetail;
    statuses: StatusOption[];
    roomStatuses: StatusOption[];
    canEdit: boolean;
    canDelete: boolean;
    canManageRooms: boolean;
    roomCount: number;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Hostels', href: hostelsIndex.url() },
    { title: props.hostel.name, href: '#' },
];

const getStatusOption = (value: string) => props.statuses.find((s) => s.value === value);

const editDialogOpen = ref(false);
const statusDialogOpen = ref(false);
const deleteDialogOpen = ref(false);

const executeDelete = () => {
    router.delete(destroy.url({ hostel: props.hostel.uuid }), {
        onSuccess: () => router.visit(hostelsIndex.url()),
    });
};

const editForm = useForm({
    name: props.hostel.name,
    code: props.hostel.code ?? '',
    gender: props.hostel.gender,
    capacity: String(props.hostel.capacity),
    location: props.hostel.location ?? '',
    description: props.hostel.description ?? '',
});

const openEdit = () => {
    editForm.name = props.hostel.name;
    editForm.code = props.hostel.code ?? '';
    editForm.gender = props.hostel.gender;
    editForm.capacity = String(props.hostel.capacity);
    editForm.location = props.hostel.location ?? '';
    editForm.description = props.hostel.description ?? '';
    editForm.clearErrors();
    editDialogOpen.value = true;
};

const submitEdit = () => {
    editForm
        .transform((data) => ({
            ...data,
            capacity: data.capacity === '' ? 0 : Number(data.capacity),
            code: data.code || null,
            location: data.location || null,
            description: data.description || null,
        }))
        .put(update.url({ hostel: props.hostel.uuid }), {
            preserveScroll: true,
            onSuccess: () => { editDialogOpen.value = false; },
        });
};
</script>
