<template>
    <SchoolLayout container :title="room ? 'Edit Classroom' : 'New Classroom'" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ room ? 'Edit Classroom' : 'New Classroom' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ room ? 'Update classroom details' : 'Add a new classroom to the school' }}
                </p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <Card class="max-w-2xl">
                <CardHeader>
                    <CardTitle>Classroom Details</CardTitle>
                    <CardDescription>
                        Fill in the details for this classroom.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- Name -->
                    <div class="space-y-2">
                        <Label for="name">Classroom Name <span class="text-destructive">*</span></Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="e.g. Room 101, Science Lab A"
                            :class="{ 'border-destructive': form.errors.name }"
                            required
                        />
                        <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <!-- Code -->
                    <div class="space-y-2">
                        <Label for="code">Code <span class="text-destructive">*</span></Label>
                        <Input
                            id="code"
                            v-model="form.code"
                            type="text"
                            placeholder="e.g. R101, LAB-A"
                            maxlength="20"
                            :class="{ 'border-destructive': form.errors.code }"
                            required
                        />
                        <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                    </div>

                    <!-- Location -->
                    <div class="space-y-2">
                        <Label for="location">Location</Label>
                        <Input
                            id="location"
                            v-model="form.location"
                            type="text"
                            placeholder="e.g. Block A, Ground Floor"
                            :class="{ 'border-destructive': form.errors.location }"
                        />
                        <p v-if="form.errors.location" class="text-sm text-destructive">{{ form.errors.location }}</p>
                    </div>

                    <!-- Capacity -->
                    <div class="space-y-2">
                        <Label for="capacity">Capacity</Label>
                        <Input
                            id="capacity"
                            v-model.number="form.capacity"
                            type="number"
                            min="0"
                            placeholder="Number of students"
                            :class="{ 'border-destructive': form.errors.capacity }"
                        />
                        <p class="text-xs text-muted-foreground">Maximum number of students this room can hold (0 = not specified).</p>
                        <p v-if="form.errors.capacity" class="text-sm text-destructive">{{ form.errors.capacity }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            placeholder="Optional notes about this classroom..."
                            rows="3"
                            :class="{ 'border-destructive': form.errors.description }"
                        />
                        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                    </div>
                </CardContent>
            </Card>

            <div class="flex max-w-2xl items-center space-x-3">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ room ? 'Update Classroom' : 'Create Classroom' }}
                </Button>
                <Link :href="roomsIndex.url()">
                    <Button type="button" variant="ghost">Cancel</Button>
                </Link>
            </div>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as roomsIndex, store, update } from '@/routes/school/class-management/class-rooms';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface ClassRoom {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    location?: string;
    capacity: number;
}

interface Props {
    room?: ClassRoom;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Classrooms', href: '/class-management/class-rooms' },
    { title: props.room ? 'Edit Classroom' : 'New Classroom', href: '#' },
]);

const form = useForm({
    name:         props.room?.name || '',
    code:         props.room?.code || '',
    description:  props.room?.description || '',
    location:     props.room?.location || '',
    capacity:     props.room?.capacity ?? 0
});

const submit = () => {
    if (props.room) {
        form.put(update.url({ class_room: props.room.uuid }));
    } else {
        form.post(store.url());
    }
};
</script>
