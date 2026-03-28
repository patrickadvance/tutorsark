<template>
    <SchoolLayout
        container
        :title="subject ? 'Edit Subject' : 'New Subject'"
        :breadcrumbs="breadcrumbs"
        class="space-y-4"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ subject ? 'Edit Subject' : 'New Subject' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ subject ? 'Update subject details' : 'Add a new subject to the curriculum' }}
                </p>
            </div>
        </div>

        <form class="space-y-6" @submit.prevent="submit">
            <Card class="max-w-2xl">
                <CardHeader>
                    <CardTitle>Subject Details</CardTitle>
                    <CardDescription>
                        Enter the details for this subject. Each subject requires a unique name and code.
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
                            placeholder="e.g. Mathematics"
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
                            placeholder="e.g. MTH"
                            maxlength="10"
                            :class="{ 'border-destructive': form.errors.code }"
                            required
                        />
                        <p class="text-xs text-muted-foreground">Short unique identifier, max 10 characters.</p>
                        <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                    </div>

                    <!-- Type -->
                    <div class="space-y-2">
                        <Label for="type">Type <span class="text-destructive">*</span></Label>
                        <Select v-model="form.type">
                            <SelectTrigger :class="{ 'border-destructive': form.errors.type }">
                                <SelectValue placeholder="Select a type" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="t in types" :key="t" :value="t">
                                    {{ capitalize(t) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p v-if="form.errors.type" class="text-sm text-destructive">{{ form.errors.type }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            placeholder="Optional notes about this subject..."
                            :rows="3"
                            :class="{ 'border-destructive': form.errors.description }"
                        />
                        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <!-- Active -->
                    <div class="flex items-center space-x-3">
                        <Switch id="is_active" v-model:model-value="form.is_active" />
                        <Label for="is_active">Active</Label>
                    </div>
                </CardContent>
            </Card>

            <div class="flex max-w-2xl items-center space-x-3">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ subject ? 'Update Subject' : 'Create Subject' }}
                </Button>
                <Link :href="subjectsIndex.url()">
                    <Button type="button" variant="ghost">Cancel</Button>
                </Link>
            </div>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as subjectsIndex, store, update } from '@/routes/school/subject-management/subjects';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Subject {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    type: string;
    is_active: boolean;
}

interface Props {
    subject?: Subject;
    types: string[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Subjects', href: '/subject-management/subjects' },
    { title: props.subject ? 'Edit Subject' : 'New Subject', href: '#' },
]);

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

const form = useForm({
    name:        props.subject?.name || '',
    code:        props.subject?.code || '',
    description: props.subject?.description || '',
    type:        props.subject?.type || 'core',
    is_active:   props.subject?.is_active ?? true,
});

const submit = () => {
    if (props.subject) {
        form.put(update.url({ subject: props.subject.uuid }));
    } else {
        form.post(store.url());
    }
};
</script>
