<template>
    <SchoolLayout container title="Student Traits" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Student Traits</h2>
                <p class="text-muted-foreground">Define traits used to assess student development</p>
            </div>
            <Button @click="openCreate()">
                <Plus class="mr-2 h-4 w-4" />
                Add Trait
            </Button>
        </div>

        <!-- Tabbed view -->
        <Tabs v-model="activeTab" class="space-y-0">
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                <div class="border-b px-1">
                    <TabsList class="h-11 gap-0 bg-transparent p-0">
                        <TabsTrigger
                            v-for="cat in categories"
                            :key="cat.value"
                            :value="cat.value"
                            class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                        >
                            <component :is="categoryIcon[cat.value]" class="mr-1.5 inline h-3.5 w-3.5" />
                            {{ cat.label }}
                            <span
                                class="ml-2 inline-flex items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold leading-none"
                                :class="traitsByCategory[cat.value]?.length
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground'"
                            >
                                {{ traitsByCategory[cat.value]?.length ?? 0 }}
                            </span>
                        </TabsTrigger>
                    </TabsList>
                </div>

                <TabsContent
                    v-for="cat in categories"
                    :key="cat.value"
                    :value="cat.value"
                    class="m-0"
                >
                    <!-- Tab card header -->
                    <div class="flex items-center justify-between border-b px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-8 w-8 items-center justify-center rounded-lg"
                                :class="categoryColor[cat.value]"
                            >
                                <component :is="categoryIcon[cat.value]" class="h-4 w-4" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold">{{ cat.label }} Traits</p>
                                <p class="text-xs text-muted-foreground">{{ categoryDescription[cat.value] }}</p>
                            </div>
                        </div>
                        <Button size="sm" variant="outline" @click="openCreate(cat.value)">
                            <Plus class="mr-1.5 h-3.5 w-3.5" />
                            Add {{ cat.label }}
                        </Button>
                    </div>

                    <!-- Empty tab -->
                    <div
                        v-if="!traitsByCategory[cat.value]?.length"
                        class="flex flex-col items-center py-14 text-center"
                    >
                        <component :is="categoryIcon[cat.value]" class="mb-3 h-8 w-8 text-muted-foreground/30" />
                        <p class="text-sm font-medium text-muted-foreground">No {{ cat.label }} traits yet</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Click "Add {{ cat.label }}" to create the first one.
                        </p>
                    </div>

                    <!-- Traits table -->
                    <Table v-else>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="w-14 pl-6 text-center">#</TableHead>
                                <TableHead>Trait Name</TableHead>
                                <TableHead class="w-28 text-center">Status</TableHead>
                                <TableHead class="w-24 pr-6 text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="trait in traitsByCategory[cat.value]"
                                :key="trait.uuid"
                                class="group"
                            >
                                <TableCell class="pl-6 text-center text-sm tabular-nums text-muted-foreground">
                                    {{ trait.position }}
                                </TableCell>
                                <TableCell class="font-medium">
                                    {{ trait.name }}
                                    <Badge v-if="trait.is_system" variant="secondary" class="ml-1.5 text-xs">System</Badge>
                                </TableCell>
                                <TableCell class="text-center">
                                    <Badge :variant="trait.is_active ? 'default' : 'secondary'" class="px-2.5">
                                        {{ trait.is_active ? 'Active' : 'Inactive' }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="pr-6 text-right">
                                    <div v-if="!trait.is_system" class="flex justify-end gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="h-8 w-8 p-0"
                                            title="Edit"
                                            @click="openEdit(trait)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="h-8 w-8 p-0 text-destructive hover:text-destructive"
                                            title="Delete"
                                            @click="confirmDelete(trait)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </TabsContent>
            </div>
        </Tabs>

    </SchoolLayout>

    <!-- Create / Edit dialog -->
    <Dialog v-model:open="dialogOpen">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ editingTrait ? 'Edit Trait' : 'New Trait' }}</DialogTitle>
                <DialogDescription>
                    {{ editingTrait ? 'Update this trait definition.' : 'Define a new trait to assess students.' }}
                </DialogDescription>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="submitForm">
                <div class="space-y-2">
                    <Label for="trait-name">Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="trait-name"
                        v-model="form.name"
                        placeholder="e.g. Punctuality, Creativity, Neatness"
                        :class="{ 'border-destructive': form.errors.name }"
                        autofocus
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>
                <div class="space-y-2">
                    <Label for="trait-category">Category <span class="text-destructive">*</span></Label>
                    <Select v-model="form.category">
                        <SelectTrigger id="trait-category" :class="{ 'border-destructive': form.errors.category }">
                            <SelectValue placeholder="Select category" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="cat in categories" :key="cat.value" :value="cat.value">
                                {{ cat.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="form.errors.category" class="text-sm text-destructive">{{ form.errors.category }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="trait-position">Position</Label>
                        <Input
                            id="trait-position"
                            v-model.number="form.position"
                            type="number"
                            min="0"
                            placeholder="0"
                            :class="{ 'border-destructive': form.errors.position }"
                        />
                        <p v-if="form.errors.position" class="text-sm text-destructive">{{ form.errors.position }}</p>
                    </div>
                    <div class="flex flex-col justify-end space-y-2 pb-0.5">
                        <div class="flex items-center gap-2">
                            <Switch id="trait-active" v-model:checked="form.is_active" />
                            <Label for="trait-active" class="cursor-pointer">Active</Label>
                        </div>
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="dialogOpen = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        {{ editingTrait ? 'Save Changes' : 'Create Trait' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Delete confirmation -->
    <AlertDialog v-model:open="deleteDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Delete Trait?</AlertDialogTitle>
                <AlertDialogDescription>
                    <strong>{{ deletingTrait?.name }}</strong> will be permanently removed.
                    This cannot be undone and will fail if the trait already has recorded ratings.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="submitDelete"
                >
                    Delete
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>

<script setup lang="ts">
import { index as traitsIndex, store, update, destroy } from '@/routes/school/result-management/student-traits';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { Brain, Heart, ListChecks, Loader2, Pencil, Plus, Trash2, Zap } from 'lucide-vue-next';
import { type Component, computed, ref } from 'vue';

interface TraitItem {
    uuid:      string;
    name:      string;
    category:  string;
    position:  number;
    is_active: boolean;
    is_system: boolean;
}

interface CategoryOption {
    value: string;
    label: string;
}

interface Props {
    traits:     TraitItem[];
    categories: CategoryOption[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Result Management', href: '#' },
    { title: 'Student Traits', href: traitsIndex.url() },
];

// ── Category meta ────────────────────────────────────────────────────────────
const categoryIcon: Record<string, Component> = {
    affective:   Heart,
    cognitive:   Brain,
    psychomotor: Zap,
};

const categoryColor: Record<string, string> = {
    affective:   'bg-rose-100 text-rose-600 dark:bg-rose-900/30 dark:text-rose-400',
    cognitive:   'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400',
    psychomotor: 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400',
};

const categoryDescription: Record<string, string> = {
    affective:   'Attitudes, values, emotions and social behaviour',
    cognitive:   'Knowledge, understanding and intellectual skills',
    psychomotor: 'Physical skills, coordination and practical abilities',
};

// ── Active tab ───────────────────────────────────────────────────────────────
const activeTab = ref(props.categories[0]?.value ?? 'affective');

// ── Group by category ────────────────────────────────────────────────────────
const traitsByCategory = computed<Record<string, TraitItem[]>>(() => {
    const map: Record<string, TraitItem[]> = {};
    for (const cat of props.categories) {
        map[cat.value] = props.traits.filter(t => t.category === cat.value);
    }
    return map;
});

// ── Form ─────────────────────────────────────────────────────────────────────
const dialogOpen   = ref(false);
const editingTrait = ref<TraitItem | null>(null);

const form = useForm({
    name:      '',
    category:  'affective',
    position:  0,
    is_active: true,
});

const openCreate = (defaultCategory?: string) => {
    editingTrait.value = null;
    form.reset();
    form.category    = defaultCategory ?? activeTab.value;
    dialogOpen.value = true;
};

const openEdit = (trait: TraitItem) => {
    editingTrait.value = trait;
    form.name      = trait.name;
    form.category  = trait.category;
    form.position  = trait.position;
    form.is_active = trait.is_active;
    dialogOpen.value = true;
};

const submitForm = () => {
    if (editingTrait.value) {
        form.put(update.url({ student_trait: editingTrait.value.uuid }), {
            preserveScroll: true,
            onSuccess: () => { dialogOpen.value = false; },
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => { dialogOpen.value = false; form.reset(); },
        });
    }
};

// ── Delete ────────────────────────────────────────────────────────────────────
const deleteDialogOpen = ref(false);
const deletingTrait    = ref<TraitItem | null>(null);

const confirmDelete = (trait: TraitItem) => {
    deletingTrait.value    = trait;
    deleteDialogOpen.value = true;
};

const submitDelete = () => {
    if (!deletingTrait.value) return;
    router.delete(destroy.url({ student_trait: deletingTrait.value.uuid }), {
        preserveScroll: true,
        onFinish: () => { deletingTrait.value = null; },
    });
};
</script>
