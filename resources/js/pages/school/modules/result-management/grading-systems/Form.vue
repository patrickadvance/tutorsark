<template>
    <SchoolLayout
        container
        :title="gradingSystem ? 'Edit Grading System' : 'New Grading System'"
        :breadcrumbs="breadcrumbs"
        class="space-y-4"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ gradingSystem ? 'Edit Grading System' : 'New Grading System' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ gradingSystem ? 'Update grading system details' : 'Create a new grading system for your school' }}
                </p>
            </div>
        </div>

        <form class="space-y-6" @submit.prevent="submit">
            <Card class="max-w-2xl">
                <CardHeader>
                    <CardTitle>Grading System Details</CardTitle>
                    <CardDescription>
                        Define the grading system name and settings. Add grade scales after creating it.
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <!-- Name -->
                    <div class="space-y-2">
                        <Label for="name">Name <span class="text-destructive">*</span></Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="e.g. Standard Grading, Junior School"
                            :class="{ 'border-destructive': form.errors.name }"
                            required
                        />
                        <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            placeholder="Optional description of when this grading system is used..."
                            :rows="3"
                            :class="{ 'border-destructive': form.errors.description }"
                        />
                        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <!-- Toggles -->
                    <div class="space-y-4">
                        <div class="flex items-center space-x-3">
                            <Switch id="is_active" v-model:model-value="form.is_active" />
                            <Label for="is_active">Active</Label>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="flex max-w-2xl items-center space-x-3">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ gradingSystem ? 'Update Grading System' : 'Create Grading System' }}
                </Button>
                <Link :href="gsIndex.url()">
                    <Button type="button" variant="ghost">Cancel</Button>
                </Link>
            </div>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as gsIndex, store, update } from '@/routes/school/result-management/grading-systems';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface GradingSystem {
    uuid: string;
    name: string;
    description?: string;
    is_active: boolean;
}

interface Props {
    gradingSystem?: GradingSystem;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Grading Systems', href: '/result-management/grading-systems' },
    { title: props.gradingSystem ? 'Edit' : 'New Grading System', href: '#' },
]);

const form = useForm({
    name:        props.gradingSystem?.name || '',
    description: props.gradingSystem?.description || '',
    is_active:   props.gradingSystem?.is_active ?? true,
});

const submit = () => {
    if (props.gradingSystem) {
        form.put(update.url({ grading_system: props.gradingSystem.uuid }));
    } else {
        form.post(store.url());
    }
};
</script>
