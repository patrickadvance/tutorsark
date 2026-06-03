<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '@/components/ui/carousel';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Separator } from '@/components/ui/separator';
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
import { RefreshCw, Save, Search, ShieldCheck, X } from 'lucide-vue-next';
import { dashboard } from '@/routes/staff';
import * as platformRolesRoute from '@/routes/staff/platform-roles';

interface Permission {
    value: string;
    description: string;
}

interface PermissionGroup {
    group: string;
    permissions: Permission[];
}

interface Role {
    value: string;
    label: string;
    description: string;
    grant_mode: 'direct' | 'appointment' | 'hybrid';
}

const props = defineProps<{
    role: Role;
    permissionGroups: PermissionGroup[];
    assignedPermissions: string[];
    defaultPermissions: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard.url() },
    { title: 'Platform Roles', href: platformRolesRoute.index.url() },
    { title: props.role.label, href: '#' },
];

const form = useForm({
    permissions: [...props.assignedPermissions],
});

// ── Search / active tab ───────────────────────────────────────────────────

const search = ref('');
const activeGroup = ref(props.permissionGroups[0]?.group ?? '');

const filteredGroups = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.permissionGroups;
    return props.permissionGroups.filter(g =>
        g.permissions.some(
            p => p.value.toLowerCase().includes(q) || p.description.toLowerCase().includes(q),
        ),
    );
});

// Keep active tab valid when search changes
watch(filteredGroups, filtered => {
    if (!filtered.find(g => g.group === activeGroup.value)) {
        activeGroup.value = filtered[0]?.group ?? '';
    }
});

const visibleItems = computed(() => {
    const group = props.permissionGroups.find(g => g.group === activeGroup.value);
    if (!group) return [];
    const q = search.value.trim().toLowerCase();
    if (!q) return group.permissions;
    return group.permissions.filter(
        p => p.value.toLowerCase().includes(q) || p.description.toLowerCase().includes(q),
    );
});

// ── Toggle logic ──────────────────────────────────────────────────────────

function toggle(value: string) {
    const idx = form.permissions.indexOf(value);
    if (idx === -1) form.permissions.push(value);
    else form.permissions.splice(idx, 1);
}

function groupCount(group: PermissionGroup): number {
    return group.permissions.filter(p => form.permissions.includes(p.value)).length;
}

function selectActiveGroup() {
    const group = props.permissionGroups.find(g => g.group === activeGroup.value);
    if (!group) return;
    group.permissions.forEach(p => {
        if (!form.permissions.includes(p.value)) form.permissions.push(p.value);
    });
}

function deselectActiveGroup() {
    const group = props.permissionGroups.find(g => g.group === activeGroup.value);
    if (!group) return;
    const vals = new Set(group.permissions.map(p => p.value));
    form.permissions = form.permissions.filter(v => !vals.has(v));
}

function selectAll() {
    const all = props.permissionGroups.flatMap(g => g.permissions.map(p => p.value));
    form.permissions = [...new Set(all)];
}

function deselectAll() {
    form.permissions = [];
}

// ── Save / Reset ──────────────────────────────────────────────────────────

function save() {
    form.patch(platformRolesRoute.update.url({ role: props.role.value }), {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
    });
}

const resetDialogOpen = ref(false);
const resetting = ref(false);

function confirmReset() {
    resetting.value = true;
    router.post(
        platformRolesRoute.reset.url({ role: props.role.value }),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                resetDialogOpen.value = false;
                form.permissions = [...props.defaultPermissions];
                form.defaults();
            },
            onFinish: () => { resetting.value = false; },
        },
    );
}

// ── Stats ─────────────────────────────────────────────────────────────────

const totalAvailable = computed(() =>
    props.permissionGroups.reduce((sum, g) => sum + g.permissions.length, 0),
);
const totalAssigned = computed(() => form.permissions.length);
</script>

<template>
    <StaffLayout :title="role.label" :breadcrumbs="breadcrumbs">
        <Head :title="`${role.label} — Permissions`" />

        <div class="space-y-6">

            <!-- Page header -->
            <div class="relative overflow-hidden rounded-xl border bg-card shadow-sm">
                <!-- Decorative gradient backdrop -->
                <div class="pointer-events-none absolute inset-0 bg-linear-to-br from-primary/8 via-primary/3 to-transparent" />
                <div class="pointer-events-none absolute -right-10 -top-10 h-48 w-48 rounded-full bg-primary/5 blur-3xl" />

                <div class="relative p-6">
                    <!-- Top row: identity + actions -->
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <!-- Identity -->
                        <div class="flex items-start gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/15 text-primary ring-1 ring-primary/20">
                                <ShieldCheck class="h-6 w-6" />
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-2xl font-bold tracking-tight">{{ role.label }}</h1>
                                    <Badge variant="outline" class="border-primary/30 bg-primary/5 font-mono text-xs text-primary">
                                        {{ role.value }}
                                    </Badge>
                                    <Badge :variant="role.grant_mode === 'appointment' ? 'secondary' : role.grant_mode === 'hybrid' ? 'outline' : 'default'" class="capitalize text-xs">
                                        {{ role.grant_mode }}
                                    </Badge>
                                </div>
                                <p class="mt-1 text-sm text-muted-foreground">{{ role.description }}</p>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex flex-row-reverse flex-wrap shrink-0 items-center gap-2">
                            <Button size="sm" :disabled="form.processing || !form.isDirty" @click="save">
                                <Save class="mr-1.5 h-3.5 w-3.5" /> Save Changes
                            </Button>
                            <Button variant="outline" size="sm" class="bg-background/60 backdrop-blur-sm" @click="resetDialogOpen = true">
                                <RefreshCw class="mr-1.5 h-3.5 w-3.5" /> Reset to Defaults
                            </Button>
                            <Badge v-if="form.isDirty" variant="warning" class="text-xs">
                                Unsaved changes
                            </Badge>
                        </div>
                    </div>

                    <Separator class="my-4" />

                    <!-- Stats row -->
                    <div class="flex flex-wrap items-end gap-6">
                        <!-- Progress -->
                        <div class="min-w-40 flex-1">
                            <div class="mb-1.5 flex items-baseline justify-between gap-2">
                                <span class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Coverage</span>
                                <span class="tabular-nums text-sm font-semibold">
                                    {{ totalAssigned }}<span class="text-muted-foreground font-normal"> / {{ totalAvailable }}</span>
                                </span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-primary/10">
                                <div
                                    class="h-full rounded-full bg-primary transition-all duration-500"
                                    :style="{ width: `${totalAvailable ? Math.round((totalAssigned / totalAvailable) * 100) : 0}%` }"
                                />
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">permissions assigned</p>
                        </div>

                        <!-- Stat chips -->
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="rounded-lg border bg-background/60 px-3.5 py-2 text-center backdrop-blur-sm">
                                <p class="text-xl font-bold tabular-nums leading-none text-foreground">{{ defaultPermissions.length }}</p>
                                <p class="mt-1 text-xs text-muted-foreground">Defaults</p>
                            </div>
                            <div class="rounded-lg border bg-background/60 px-3.5 py-2 text-center backdrop-blur-sm">
                                <p class="text-xl font-bold tabular-nums leading-none text-foreground">{{ permissionGroups.length }}</p>
                                <p class="mt-1 text-xs text-muted-foreground">Groups</p>
                            </div>
                            <div class="rounded-lg border bg-background/60 px-3.5 py-2 text-center backdrop-blur-sm">
                                <p class="text-xl font-bold tabular-nums leading-none text-foreground">{{ totalAvailable }}</p>
                                <p class="mt-1 text-xs text-muted-foreground">Available</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Permissions panel (mirrors ModuleItemsSelector style) -->
            <div class="space-y-3">
                <!-- Label + global counts/actions -->
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-0.5">
                        <Label class="text-base font-semibold">Permissions</Label>
                        <p class="text-sm text-muted-foreground">Select which permissions this role grants</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-muted-foreground">
                            {{ totalAssigned }} / {{ totalAvailable }} selected
                        </span>
                        <Button type="button" variant="outline" size="sm" @click="selectAll">
                            Select All
                        </Button>
                        <Button type="button" variant="outline" size="sm" @click="deselectAll">
                            Deselect All
                        </Button>
                    </div>
                </div>

                <!-- Main bordered panel -->
                <div class="overflow-hidden rounded-lg border border-border">

                    <!-- Search + per-tab scope actions -->
                    <div class="flex items-center gap-2 border-b border-border px-3 py-2">
                        <div class="relative min-w-0 flex-1">
                            <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                v-model="search"
                                type="text"
                                placeholder="Search across all groups..."
                                class="h-8 pl-8 pr-7 text-sm"
                            />
                            <button
                                v-if="search"
                                type="button"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                @click="search = ''"
                            >
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <span v-if="search.trim()" class="shrink-0 text-xs text-muted-foreground">
                            {{ filteredGroups.length }} group{{ filteredGroups.length !== 1 ? 's' : '' }}
                        </span>
                        <template v-else>
                            <Button type="button" variant="ghost" size="sm" class="h-8 shrink-0 px-2 text-xs" @click="selectActiveGroup">
                                Select All
                            </Button>
                            <Button type="button" variant="ghost" size="sm" class="h-8 shrink-0 px-2 text-xs" @click="deselectActiveGroup">
                                None
                            </Button>
                        </template>
                    </div>

                    <!-- Horizontal scrollable tab strip -->
                    <Carousel
                        :opts="{ align: 'start', dragFree: true, containScroll: 'trimSnaps' }"
                        class="border-b border-border bg-muted/30"
                    >
                        <CarouselContent class="ml-0 px-8">
                            <CarouselItem
                                v-for="group in filteredGroups"
                                :key="group.group"
                                class="basis-auto pl-0"
                            >
                                <button
                                    type="button"
                                    class="flex shrink-0 items-center gap-1.5 whitespace-nowrap px-4 py-2.5 text-sm transition-colors"
                                    :class="
                                        activeGroup === group.group
                                            ? 'border-b-2 border-primary font-medium text-foreground'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="activeGroup = group.group"
                                >
                                    {{ group.group }}
                                    <span
                                        v-if="groupCount(group) > 0"
                                        class="rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-semibold leading-none text-primary-foreground"
                                    >
                                        {{ groupCount(group) }}
                                    </span>
                                </button>
                            </CarouselItem>
                        </CarouselContent>
                        <CarouselPrevious
                            type="button"
                            class="left-0 top-0 bottom-0 h-auto w-8 translate-y-0 rounded-none border-y-0 border-l-0 bg-muted/50 shadow-none hover:bg-muted disabled:opacity-0"
                        />
                        <CarouselNext
                            type="button"
                            class="right-0 top-0 bottom-0 h-auto w-8 translate-y-0 rounded-none border-y-0 border-r-0 bg-muted/50 shadow-none hover:bg-muted disabled:opacity-0"
                        />
                    </Carousel>

                    <!-- Items grid -->
                    <ScrollArea v-if="filteredGroups.length > 0 && activeGroup" class="h-80">
                        <div
                            v-if="visibleItems.length > 0"
                            class="grid grid-cols-1 gap-2 p-3 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <label
                                v-for="perm in visibleItems"
                                :key="perm.value"
                                class="flex cursor-pointer items-start gap-2.5 rounded-md border border-border bg-card p-2.5 transition-colors hover:bg-accent/50"
                                :class="{ 'border-primary/40 bg-primary/5': form.permissions.includes(perm.value) }"
                            >
                                <Checkbox
                                    :model-value="form.permissions.includes(perm.value)"
                                    class="mt-0.5 shrink-0"
                                    @update:model-value="toggle(perm.value)"
                                />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium leading-snug">{{ perm.description }}</p>
                                    <p class="mt-0.5 font-mono text-xs text-muted-foreground">{{ perm.value }}</p>
                                </div>
                                <span
                                    v-if="defaultPermissions.includes(perm.value)"
                                    class="mt-0.5 shrink-0 rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground"
                                >
                                    default
                                </span>
                            </label>
                        </div>
                        <div v-else class="flex h-32 items-center justify-center text-sm text-muted-foreground">
                            No permissions found
                        </div>
                    </ScrollArea>

                    <!-- Empty state (all groups filtered out) -->
                    <div v-else class="flex h-32 items-center justify-center text-sm text-muted-foreground">
                        <span v-if="search.trim()">No results for "{{ search }}"</span>
                        <span v-else>No permissions available</span>
                    </div>

                </div>
            </div>

            <!-- Floating save bar -->
            <div
                v-if="form.isDirty"
                class="fixed bottom-6 right-6 z-50 flex items-center gap-2 rounded-xl border bg-background/95 px-4 py-2.5 shadow-lg backdrop-blur"
            >
                <span class="text-sm font-medium">Unsaved changes</span>
                <Button size="sm" :disabled="form.processing" @click="save">
                    <Save class="mr-1.5 h-3.5 w-3.5" /> Save
                </Button>
            </div>

        </div>

        <!-- Reset confirmation dialog -->
        <AlertDialog :open="resetDialogOpen" @update:open="resetDialogOpen = $event">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Reset to defaults?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This will replace all permissions for <strong>{{ role.label }}</strong> with
                        the built-in defaults. Any custom changes will be lost.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel @click="resetDialogOpen = false">Cancel</AlertDialogCancel>
                    <AlertDialogAction :disabled="resetting" @click="confirmReset">
                        Reset
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

    </StaffLayout>
</template>
