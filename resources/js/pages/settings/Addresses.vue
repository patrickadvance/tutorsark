<script setup lang="ts">
import {
    index as addressesIndex,
    store as storeAddress,
    update as updateAddress,
    destroy as destroyAddress,
    setPrimary as setPrimaryAddress,
    setLocation as setLocationRoute,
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
    DialogContent,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Card, CardContent, CardFooter } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import InputError from '@/components/InputError.vue';
import { Separator } from '@/components/ui/separator';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Home, Briefcase, GraduationCap, MapPin, MapPinCheck, LocateFixed, Plus, Star, Pencil, Trash2, Loader2, ExternalLink } from 'lucide-vue-next';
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

// ── Location dialog ──────────────────────────────────────────────────────────

type LocationStep = 'idle' | 'capturing' | 'preview' | 'saving';

const locationDialog    = ref(false);
const locationDialogUuid = ref<string | null>(null);
const locationStep      = ref<LocationStep>('idle');
const capturedCoords    = ref<{ latitude: number; longitude: number } | null>(null);
const locationError     = ref<string | null>(null);

const openLocationDialog = (uuid: string) => {
    locationDialogUuid.value = uuid;
    locationStep.value       = 'idle';
    capturedCoords.value     = null;
    locationError.value      = null;
    locationDialog.value     = true;
};

const captureInDialog = () => {
    if (!navigator.geolocation) {
        locationError.value = 'Geolocation is not supported by your browser.';
        return;
    }
    locationStep.value  = 'capturing';
    locationError.value = null;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            capturedCoords.value = {
                latitude:  position.coords.latitude,
                longitude: position.coords.longitude,
            };
            locationStep.value = 'preview';
        },
        (err) => {
            locationStep.value  = 'idle';
            locationError.value = err.code === 1
                ? 'Location permission denied. Please allow location access in your browser.'
                : 'Could not get your location. Please try again.';
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
};

const saveLocationFromDialog = () => {
    if (!capturedCoords.value || !locationDialogUuid.value) return;
    locationStep.value = 'saving';

    useForm({
        latitude:  capturedCoords.value.latitude,
        longitude: capturedCoords.value.longitude,
    }).patch(setLocationRoute(locationDialogUuid.value).url, {
        preserveScroll: true,
        onSuccess: () => {
            locationDialog.value = false;
            locationStep.value   = 'idle';
            capturedCoords.value = null;
        },
        onError: () => {
            locationStep.value  = 'preview';
            locationError.value = 'Failed to save location. Please try again.';
        },
    });
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const labelDisplay = (value: string | null): string =>
    props.labelOptions.find(o => o.value === value)?.label ?? 'Address';

const formatCoords = (lat: string | null, lng: string | null): string => {
    if (!lat || !lng) return '';
    const la = parseFloat(lat);
    const lo = parseFloat(lng);
    return `${Math.abs(la).toFixed(4)}° ${la >= 0 ? 'N' : 'S'}, ${Math.abs(lo).toFixed(4)}° ${lo >= 0 ? 'E' : 'W'}`;
};

const mapsUrl = (lat: string | null, lng: string | null): string =>
    `https://www.google.com/maps?q=${lat},${lng}`;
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
                    class="flex flex-col items-center justify-center rounded-xl border border-dashed py-16 text-center gap-4"
                >
                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                        <MapPin class="h-7 w-7 text-muted-foreground/40" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-semibold">No addresses saved yet</p>
                        <p class="text-xs text-muted-foreground max-w-xs mx-auto">
                            Add a home, work, or school address to use with transport and other services.
                        </p>
                    </div>
                    <Button variant="outline" size="sm" @click="openAddDialog">
                        <Plus class="h-4 w-4 mr-1.5" />
                        Add your first address
                    </Button>
                </div>

                <!-- Address cards -->
                <div v-else class="flex flex-col gap-3">
                    <Card
                        v-for="row in addresses"
                        :key="row.uuid"
                        class="transition-shadow hover:shadow-md"
                        :class="row.is_primary ? 'border-primary/30 bg-primary/2 dark:bg-primary/4' : ''"
                    >
                        <CardContent class="p-4">
                            <!-- Icon + info + actions -->
                            <div class="flex items-start justify-between gap-3">

                                <!-- Icon -->
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl mt-0.5"
                                    :class="row.is_primary ? 'bg-primary/15 text-primary' : 'bg-muted text-muted-foreground'"
                                >
                                    <component :is="labelIcon(row.label)" class="h-5 w-5" />
                                </div>

                                <!-- Label + address lines -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-semibold leading-tight">{{ labelDisplay(row.label) }}</span>
                                        <Badge
                                            v-if="row.is_primary"
                                            variant="default"
                                            class="text-[10px] px-1.5 h-4 py-0 leading-none"
                                        >
                                            Primary
                                        </Badge>
                                    </div>
                                    <p class="text-sm text-muted-foreground mt-1 leading-snug">{{ row.address }}</p>
                                    <p class="text-xs text-muted-foreground/70 mt-0.5">
                                        {{ [row.city, row.state, row.country].filter(Boolean).join(', ') }}<span v-if="row.postal_code"> &middot; {{ row.postal_code }}</span>
                                    </p>
                                </div>

                                <!-- Actions -->
                                <div class="flex items-center gap-0.5 shrink-0">
                                    <Button
                                        v-if="!row.is_primary"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-muted-foreground/50 hover:text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-950/30"
                                        title="Set as primary"
                                        @click="setPrimary(row.uuid)"
                                    >
                                        <Star class="h-3.5 w-3.5" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-muted-foreground/50 hover:text-foreground"
                                        title="Edit"
                                        @click="openEditDialog(row)"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 text-muted-foreground/50 hover:text-destructive hover:bg-destructive/5"
                                        title="Remove"
                                        @click="confirmDelete(row.uuid)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </div>
                        </CardContent>

                        <!-- Location footer -->
                        <CardFooter class="px-4 pb-4 pt-2.5 border-t border-border/50 flex-wrap gap-3">
                            <!-- Has location saved -->
                            <template v-if="row.latitude && row.longitude">
                                <span class="inline-flex items-center gap-1.5 text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                                    <MapPinCheck class="h-3.5 w-3.5 shrink-0" />
                                    {{ formatCoords(row.latitude, row.longitude) }}
                                </span>
                                <a
                                    :href="mapsUrl(row.latitude, row.longitude)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-0.5 text-xs text-muted-foreground hover:text-primary underline underline-offset-2 transition-colors"
                                >
                                    View on map
                                    <ExternalLink class="h-3 w-3" />
                                </a>
                                <button
                                    type="button"
                                    class="ml-auto inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-primary transition-colors"
                                    @click="openLocationDialog(row.uuid)"
                                >
                                    <LocateFixed class="h-3 w-3" />
                                    Update
                                </button>
                            </template>
                            <!-- No location yet -->
                            <button
                                v-else
                                type="button"
                                class="inline-flex items-center gap-1.5 text-xs text-muted-foreground hover:text-primary transition-colors"
                                @click="openLocationDialog(row.uuid)"
                            >
                                <LocateFixed class="h-3.5 w-3.5" />
                                I'm here — save location
                            </button>
                        </CardFooter>
                    </Card>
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

    <!-- ── Location dialog ────────────────────────────────────────────────── -->
    <Dialog v-model:open="locationDialog">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>
                    {{ locationStep === 'preview' || locationStep === 'saving' ? 'Confirm your location' : 'Save location' }}
                </DialogTitle>
                <DialogDescription>
                    <span v-if="locationStep === 'idle'">Make sure you're physically at this address, then capture your current GPS position.</span>
                    <span v-else-if="locationStep === 'capturing'">Getting your current position…</span>
                    <span v-else>Review the captured coordinates below, then save.</span>
                </DialogDescription>
            </DialogHeader>

            <!-- Idle -->
            <div v-if="locationStep === 'idle'" class="flex flex-col items-center gap-4 py-4">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                    <LocateFixed class="h-6 w-6 text-muted-foreground" />
                </div>
                <div
                    v-if="locationError"
                    class="w-full flex items-start gap-2 rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2.5 text-xs text-destructive"
                >
                    <MapPin class="h-3.5 w-3.5 mt-0.5 shrink-0" />
                    <span>{{ locationError }}</span>
                </div>
            </div>

            <!-- Capturing -->
            <div v-else-if="locationStep === 'capturing'" class="flex flex-col items-center gap-3 py-8">
                <Loader2 class="h-10 w-10 animate-spin text-primary" />
                <p class="text-sm text-muted-foreground text-center">Allow location access if prompted by your browser.</p>
            </div>

            <!-- Preview / Saving -->
            <div v-else class="flex flex-col items-center gap-3 py-4">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-900/20">
                    <MapPinCheck class="h-6 w-6 text-emerald-600 dark:text-emerald-400" />
                </div>
                <div class="text-center">
                    <p class="text-sm font-semibold text-emerald-600 dark:text-emerald-400">Location captured</p>
                    <p class="mt-0.5 font-mono text-xs text-muted-foreground">
                        {{ capturedCoords ? formatCoords(String(capturedCoords.latitude), String(capturedCoords.longitude)) : '' }}
                    </p>
                </div>
                <a
                    v-if="capturedCoords"
                    :href="mapsUrl(String(capturedCoords.latitude), String(capturedCoords.longitude))"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-0.5 text-xs text-muted-foreground hover:text-primary underline underline-offset-2 transition-colors"
                >
                    Preview on map
                    <ExternalLink class="h-3 w-3" />
                </a>
                <div
                    v-if="locationError"
                    class="w-full flex items-start gap-2 rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2.5 text-xs text-destructive"
                >
                    <MapPin class="h-3.5 w-3.5 mt-0.5 shrink-0" />
                    <span>{{ locationError }}</span>
                </div>
            </div>

            <DialogFooter>
                <!-- Idle: Cancel + Get my location -->
                <template v-if="locationStep === 'idle'">
                    <Button variant="ghost" @click="locationDialog = false">Cancel</Button>
                    <Button @click="captureInDialog">
                        <LocateFixed class="mr-1.5 h-4 w-4" />
                        Get my location
                    </Button>
                </template>
                <!-- Capturing: single disabled button -->
                <template v-else-if="locationStep === 'capturing'">
                    <Button disabled class="w-full">
                        <Loader2 class="mr-1.5 h-4 w-4 animate-spin" />
                        Getting location…
                    </Button>
                </template>
                <!-- Preview / Saving: Cancel + Retake + Save -->
                <template v-else>
                    <Button variant="ghost" :disabled="locationStep === 'saving'" @click="locationDialog = false">Cancel</Button>
                    <Button variant="outline" :disabled="locationStep === 'saving'" @click="captureInDialog">
                        <LocateFixed class="mr-1.5 h-4 w-4" />
                        Retake
                    </Button>
                    <Button :disabled="locationStep === 'saving'" @click="saveLocationFromDialog">
                        <Loader2 v-if="locationStep === 'saving'" class="mr-1.5 h-4 w-4 animate-spin" />
                        Save location
                    </Button>
                </template>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
