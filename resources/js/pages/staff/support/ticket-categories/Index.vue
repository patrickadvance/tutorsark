<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogScrollContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { type BreadcrumbItem } from '@/types';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Category {
    uuid: string; id: number; name: string; slug: string;
    description: string | null; is_active: boolean; sort_order: number; tickets_count: number;
}
interface Paginated<T> { data: T[]; current_page: number; last_page: number; total: number }

defineProps<{ categories: Paginated<Category> }>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/staff/dashboard' },
    { title: 'Support', href: '//staff.tutorsark.test/support/tickets' },
    { title: 'Ticket Categories', href: '#' },
];

const dialogOpen = ref(false);
const editing = ref<Category | null>(null);

const form = useForm({
    name: '', description: '', sort_order: 0, is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    dialogOpen.value = true;
}

function openEdit(cat: Category) {
    editing.value = cat;
    form.name        = cat.name;
    form.description = cat.description ?? '';
    form.sort_order  = cat.sort_order;
    form.is_active   = cat.is_active;
    dialogOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.patch(`//staff.tutorsark.test/support/ticket-categories/${editing.value.uuid}`, {
            onSuccess: () => { dialogOpen.value = false; },
        });
    } else {
        form.post('//staff.tutorsark.test/support/ticket-categories', {
            onSuccess: () => { dialogOpen.value = false; form.reset(); },
        });
    }
}

function deleteCategory(cat: Category) {
    if (!confirm(`Delete category "${cat.name}"?`)) return;
    useForm({}).delete(`//staff.tutorsark.test/support/ticket-categories/${cat.uuid}`);
}
</script>

<template>
    <StaffLayout :breadcrumbs="breadcrumbs">
        <Head title="Ticket Categories" />

        <div class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Ticket Categories</h1>
                    <p class="text-sm text-muted-foreground">Manage support ticket categories.</p>
                </div>
                <Button size="sm" @click="openCreate">
                    <Plus class="mr-2 h-4 w-4" /> New Category
                </Button>
            </div>

            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead>Slug</TableHead>
                                <TableHead>Tickets</TableHead>
                                <TableHead>Sort</TableHead>
                                <TableHead>Active</TableHead>
                                <TableHead></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="categories.data.length === 0">
                                <TableCell colspan="6" class="py-10 text-center text-sm text-muted-foreground">No categories yet.</TableCell>
                            </TableRow>
                            <TableRow v-for="cat in categories.data" :key="cat.uuid">
                                <TableCell class="font-medium">{{ cat.name }}</TableCell>
                                <TableCell class="text-muted-foreground text-xs">{{ cat.slug }}</TableCell>
                                <TableCell>{{ cat.tickets_count }}</TableCell>
                                <TableCell>{{ cat.sort_order }}</TableCell>
                                <TableCell>
                                    <Badge :variant="cat.is_active ? 'default' : 'secondary'">
                                        {{ cat.is_active ? 'Active' : 'Inactive' }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <Button variant="ghost" size="icon" title="Edit" @click="openEdit(cat)">
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button variant="ghost" size="icon" title="Delete" class="text-destructive hover:text-destructive hover:bg-destructive/10" @click="deleteCategory(cat)">
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>

        <!-- Create / Edit Dialog -->
        <Dialog v-model:open="dialogOpen">
            <DialogScrollContent>
                <DialogHeader>
                    <DialogTitle>{{ editing ? 'Edit Category' : 'New Category' }}</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-1.5">
                        <Label>Name</Label>
                        <Input v-model="form.name" placeholder="e.g. Technical Support" required />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label>Description</Label>
                        <Input v-model="form.description" placeholder="Optional description" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label>Sort Order</Label>
                            <Input v-model.number="form.sort_order" type="number" min="0" />
                        </div>
                        <div class="flex items-end gap-2 pb-0.5">
                            <input type="checkbox" id="is_active" v-model="form.is_active" class="h-4 w-4" />
                            <Label for="is_active">Active</Label>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" @click="dialogOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ editing ? 'Update' : 'Create' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogScrollContent>
        </Dialog>
    </StaffLayout>
</template>
