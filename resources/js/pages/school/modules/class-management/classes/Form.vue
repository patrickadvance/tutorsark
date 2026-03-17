<template>
    <SchoolLayout
        container
        :title="schoolClass ? 'Edit Class' : 'New Class'"
        :breadcrumbs="breadcrumbs"
        class="space-y-4"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ schoolClass ? 'Edit Class' : 'New Class' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ schoolClass ? 'Update class details' : 'Create a new school class' }}
                </p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <Card class="max-w-2xl">
                <CardHeader>
                    <CardTitle>Class Details</CardTitle>
                    <CardDescription>
                        Enter the details for this school class. Each class belongs to a division and may have multiple arms (sections).
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- Division -->
                    <div class="space-y-2">
                        <Label for="division_id">Division <span class="text-destructive">*</span></Label>
                        <Select v-model="form.division_id">
                            <SelectTrigger :class="{ 'border-destructive': form.errors.division_id }">
                                <SelectValue placeholder="Select a division" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="div in divisions" :key="div.id" :value="String(div.id)">
                                    {{ div.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.division_id" class="text-sm text-destructive">{{ form.errors.division_id }}</p>
                    </div>

                    <!-- Name -->
                    <div class="space-y-2">
                        <Label for="name">Class Name <span class="text-destructive">*</span></Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="e.g. JSS 1"
                            :class="{ 'border-destructive': form.errors.name }"
                            required
                        />
                        <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <!-- Level -->
                    <div class="space-y-2">
                        <Label for="level">Level</Label>
                        <Input
                            id="level"
                            v-model.number="form.level"
                            type="number"
                            min="1"
                            :class="{ 'border-destructive': form.errors.level }"
                        />
                        <p class="text-xs text-muted-foreground">Used for ordering classes within a division (must be unique per division).</p>
                        <p v-if="form.errors.level" class="text-sm text-destructive">{{ form.errors.level }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            placeholder="Optional notes about this class..."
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
                    {{ schoolClass ? 'Update Class' : 'Create Class' }}
                </Button>
                <Link :href="classesIndex.url()">
                    <Button type="button" variant="ghost">Cancel</Button>
                </Link>
            </div>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as classesIndex, store, update } from '@/routes/school/class-management/school-classes';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Division {
    id: number;
    name: string;
}

interface SchoolClass {
    uuid: string;
    name: string;
    description?: string;
    level: number;
    division_id: number;
}

interface Props {
    schoolClass?: SchoolClass;
    divisions: Division[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Classes', href: '/class-management/school-classes' },
    { title: props.schoolClass ? 'Edit Class' : 'New Class', href: '#' },
]);

const form = useForm({
    division_id:  props.schoolClass?.division_id ? String(props.schoolClass.division_id) : '',
    name:         props.schoolClass?.name || '',
    description:  props.schoolClass?.description || '',
    level:        props.schoolClass?.level ?? 1
});

const submit = () => {
    if (props.schoolClass) {
        form.put(update.url({ school_class: props.schoolClass.uuid }));
    } else {
        form.post(store.url());
    }
};
</script>
