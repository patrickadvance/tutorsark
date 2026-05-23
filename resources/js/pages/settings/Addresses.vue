<script setup lang="ts">
import {
    index as addressesIndex,
    store as storeAddress,
    update as updateAddress,
    destroy as destroyAddress,
    setPrimary as setPrimaryAddress,
} from '@/routes/settings/addresses';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import InputError from '@/components/InputError.vue';
import { Separator } from '@/components/ui/separator';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Home, Briefcase, GraduationCap, MapPin, Plus, Star, Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface LabelOption {
    value: string;
    label: string;
}

interface AddressRow {
    uuid: string;
    label: string | null;
    address: string;
    city: string | null;
    state: string | null;
    country: string | null;
    postal_code: string | null;
    latitude: string | null;
    longitude: string | null;
    is_primary: boolean;
}

interface Props {
    addresses: AddressRow[];
    labelOptions: LabelOption[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Addresses', href: addressesIndex.url() },
];

// ── Icon map ──────────────────────────────────────────────────────────────────

const labelIconMap: Record<string, unknown> = {
    home:   Home,
    work:   Briefcase,
    school: GraduationCap,
    other:  MapPin,
};

const labelIcon = (label: string | null) => labelIconMap[label ?? ''] ?? MapPin;

// ── Add dialog ────────────────────────────────────────────────────────────────

const addDialog = ref(false);

const addForm = useForm({
    label:       'home',
    address:     '',
    city:        '',
    state:       '',
    country:     '',
    postal_code: '',
});

const openAddDialog = () => {
    addForm.reset();
    addForm.label = 'home';
    addDialog.value = true;
};

const submitAdd = () => {
    addForm.post(storeAddress.url(), {
        preserveScroll: true,
        onSuccess: () => {
            addDialog.value = false;
            addForm.reset();
        },
    });
};

// ── Edit dialog ───────────────────────────────────────────────────────────────

const editDialog = ref(false);
const editingUuid = ref('');

const editForm = useForm({
    label:       '',
    address:     '',
    city:        '',
    state:       '',
    country:     '',
    postal_code: '',
});

const openEditDialog = (row: AddressRow) => {
    editingUuid.value    = row.uuid;
    editForm.label       = row.label       ?? 'home';
    editForm.address     = row.address;
    editForm.city        = row.city        ?? '';
    editForm.state       = row.state       ?? '';
    editForm.country     = row.country     ?? '';
    editForm.postal_code = row.postal_code ?? '';
    editDialog.value = true;
};

const submitEdit = () => {
    editForm.patch(updateAddress(editingUuid.value).url, {
        preserveScroll: true,
        onSuccess: () => { editDialog.value = false; },
    });
};

// ── Delete dialog ─────────────────────────────────────────────────────────────

const deleteDialog = ref(false);
const deletingUuid = ref('');

const confirmDelete = (uuid: string) => {
    deletingUuid.value = uuid;
    deleteDialog.value = true;
};

const submitDelete = () => {
    useForm({}).delete(destroyAddress(deletingUuid.value).url, {
        preserveScroll: true,
        onSuccess: () => { deleteDialog.value = false; },
    });
};

// ── Set primary ───────────────────────────────────────────────────────────────

const setPrimary = (uuid: string) => {
    useForm({}).patch(setPrimaryAddress(uuid).url, { preserveScroll: true });
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatAddress = (row: AddressRow): string =>
    [row.address, row.city, row.state, row.country].filter(Boolean).join(', ');

const labelDisplay = (value: string | null): string =>
    props.labelOptions.find(o => o.value === value)?.label ?? 'Address';
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Addresses" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6 max-w-2xl">

                <div class="flex items-start justify-between gap-4">
                    <HeadingSmall
                        title="Your addresses"
                        description="Manage your saved addresses. Your primary address is used by default for transport and other services."
                    />
                    <Button size="sm" class="shrink-0" @click="openAddDialog">
                        <Plus class="h-4 w-4 mr-1" />
                        Add address
                    </Button>
                </div>

                <Separator />

                <!-- Empty state -->
                <div
                    v-if="addresses.length === 0"
                    class="flex flex-col items-center justify-center rounded-xl border border-dashed py-16 text-center text-muted-foreground gap-3"
                >
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                        <MapPin class="h-6 w-6 opacity-50" />
                    </div>
                    <div>
                        <p class="text-sm font-medium text-foreground">No addresses saved</p>
                        <p class="text-xs text-muted-foreground mt-0.5">Add an address to use for transport and other services.</p>
                    </div>
                    <Button variant="outline" size="sm" @click="openAddDialog">
                        <Plus class="h-4 w-4 mr-1" />
                        Add your first address
                    </Button>
                </div>

                <!-- Address cards -->
                <div v-else class="flex flex-col gap-3">
                    <div
                        v-for="row in addresses"
                        :key="row.uuid"
                        class="group relative flex items-start justify-between rounded-xl border p-4 gap-4 transition-colors"
                        :class="row.is_primary
                            ? 'border-primary/50 bg-primary/5 dark:bg-primary/10'
                            : 'hover:bg-muted/40'"
                    >
                        <!-- Left: icon + details -->
                        <div class="flex items-start gap-3 min-w-0">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg"
                                :class="row.is_primary ? 'bg-primary/15 text-primary' : 'bg-muted text-muted-foreground'"
                            >
                                <component :is="labelIcon(row.label)" class="h-4 w-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-semibold leading-tight">
                                        {{ labelDisplay(row.label) }}
                                    </span>
                                    <Badge
                                        v-if="row.is_primary"
                                        variant="default"
                                        class="text-xs px-1.5 py-0"
                                    >
                                        Primary
                                    </Badge>
                                </div>
                                <p class="text-sm text-muted-foreground mt-0.5">{{ formatAddress(row) }}</p>
                                <p v-if="row.postal_code" class="text-xs text-muted-foreground/70 mt-0.5">
                                    {{ row.postal_code }}
                                </p>
                            </div>
                        </div>

                        <!-- Right: actions -->
                        <div class="flex items-center gap-1 shrink-0">
                            <Button
                                v-if="!row.is_primary"
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-muted-foreground hover:text-amber-500"
                                title="Set as primary"
                                @click="setPrimary(row.uuid)"
                            >
                                <Star class="h-4 w-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-muted-foreground hover:text-foreground"
                                title="Edit"
                                @click="openEditDialog(row)"
                            >
                                <Pencil class="h-4 w-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-8 w-8 text-muted-foreground hover:text-destructive"
                                title="Remove"
                                @click="confirmDelete(row.uuid)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </div>

            </div>
        </SettingsLayout>
    </AppLayout>

    <!-- ── Add address dialog ──────────────────────────────────────────────── -->
    <Dialog v-model:open="addDialog">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Add address</DialogTitle>
                <DialogDescription>Save a new address to your account.</DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitAdd" class="flex flex-col gap-4 mt-2">
                <div class="grid gap-2">
                    <Label for="add-label">Label</Label>
                    <Select
                        :model-value="addForm.label"
                        @update:model-value="(v) => (addForm.label = String(v ?? 'home'))"
                    >
                        <SelectTrigger id="add-label">
                            <SelectValue placeholder="Select label" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="opt in labelOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="addForm.errors.label" />
                </div>
                <div class="grid gap-2">
                    <Label for="add-address">Street address <span class="text-destructive">*</span></Label>
                    <Input id="add-address" v-model="addForm.address" placeholder="123 Main St" required />
                    <InputError :message="addForm.errors.address" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="add-city">City</Label>
                        <Input id="add-city" v-model="addForm.city" placeholder="Lagos" />
                        <InputError :message="addForm.errors.city" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="add-state">State / Province</Label>
                        <Input id="add-state" v-model="addForm.state" placeholder="Lagos State" />
                        <InputError :message="addForm.errors.state" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="add-country">Country</Label>
                        <Input id="add-country" v-model="addForm.country" placeholder="Nigeria" />
                        <InputError :message="addForm.errors.country" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="add-postal">Postal code</Label>
                        <Input id="add-postal" v-model="addForm.postal_code" placeholder="100001" />
                        <InputError :message="addForm.errors.postal_code" />
                    </div>
                </div>
                <DialogFooter class="mt-2">
                    <Button type="button" variant="ghost" @click="addDialog = false">Cancel</Button>
                    <Button type="submit" :disabled="addForm.processing">Save address</Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- ── Edit address dialog ─────────────────────────────────────────────── -->
    <Dialog v-model:open="editDialog">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Edit address</DialogTitle>
                <DialogDescription>Update the details for this address.</DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitEdit" class="flex flex-col gap-4 mt-2">
                <div class="grid gap-2">
                    <Label for="edit-label">Label</Label>
                    <Select
                        :model-value="editForm.label"
                        @update:model-value="(v) => (editForm.label = String(v ?? 'home'))"
                    >
                        <SelectTrigger id="edit-label">
                            <SelectValue placeholder="Select label" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="opt in labelOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="editForm.errors.label" />
                </div>
                <div class="grid gap-2">
                    <Label for="edit-address">Street address <span class="text-destructive">*</span></Label>
                    <Input id="edit-address" v-model="editForm.address" placeholder="123 Main St" required />
                    <InputError :message="editForm.errors.address" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="edit-city">City</Label>
                        <Input id="edit-city" v-model="editForm.city" placeholder="Lagos" />
                        <InputError :message="editForm.errors.city" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-state">State / Province</Label>
                        <Input id="edit-state" v-model="editForm.state" placeholder="Lagos State" />
                        <InputError :message="editForm.errors.state" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <Label for="edit-country">Country</Label>
                        <Input id="edit-country" v-model="editForm.country" placeholder="Nigeria" />
                        <InputError :message="editForm.errors.country" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-postal">Postal code</Label>
                        <Input id="edit-postal" v-model="editForm.postal_code" placeholder="100001" />
                        <InputError :message="editForm.errors.postal_code" />
                    </div>
                </div>
                <DialogFooter class="mt-2">
                    <Button type="button" variant="ghost" @click="editDialog = false">Cancel</Button>
                    <Button type="submit" :disabled="editForm.processing">Update address</Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- ── Delete confirmation ─────────────────────────────────────────────── -->
    <AlertDialog v-model:open="deleteDialog">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Remove address?</AlertDialogTitle>
                <AlertDialogDescription>
                    This address will be permanently removed. If it was your primary address,
                    the next available address will be promoted automatically.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="submitDelete"
                >
                    Remove
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
