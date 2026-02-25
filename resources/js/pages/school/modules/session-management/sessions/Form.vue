<template>
    <SchoolLayout container class="space-y-4" :title="session ? 'Edit Academic Session' : 'New Academic Session'">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-3xl font-bold tracking-tight">
                    {{ session ? 'Edit Academic Session' : 'New Academic Session' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ session ? 'Update session details' : 'Create a new academic year session' }}
                </p>
            </div>
            <Link :href="index.url()">
                <Button variant="outline">
                    <ArrowLeft class="mr-2 h-4 w-4" />
                    Back to Sessions
                </Button>
            </Link>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <Card class="max-w-2xl">
                <CardHeader>
                    <CardTitle>Session Details</CardTitle>
                    <CardDescription>
                        Session dates are computed automatically from the start and end dates of its terms.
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
                            placeholder="e.g. 2024/2025 Academic Session"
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
                            placeholder="Optional notes about this session..."
                            rows="3"
                            :class="{ 'border-destructive': form.errors.description }"
                        />
                        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <!-- Is Current Toggle -->
                    <div class="flex items-center justify-between rounded-lg border p-4">
                        <div class="space-y-0.5">
                            <Label class="text-base">Set as Current Session</Label>
                            <p class="text-sm text-muted-foreground">
                                Mark this as the active academic session. Only one session can be current at a time.
                            </p>
                        </div>
                        <Switch v-model:model-value="form.is_current" />
                    </div>

                    <!-- Max Terms -->
                    <div class="space-y-2">
                        <Label for="max_terms">Maximum Terms <span class="text-destructive">*</span></Label>
                        <Input
                            id="max_terms"
                            v-model.number="form.max_terms"
                            type="number"
                            min="1"
                            max="10"
                            :class="{ 'border-destructive': form.errors.max_terms }"
                            required
                        />
                        <p class="text-xs text-muted-foreground">How many terms are allowed in this session (1–10).</p>
                        <p v-if="form.errors.max_terms" class="text-sm text-destructive">{{ form.errors.max_terms }}</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Submit -->
            <div class="flex max-w-2xl items-center space-x-3">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ session ? 'Update Session' : 'Create Session' }}
                </Button>
                <Link :href="index.url()">
                    <Button type="button" variant="ghost">Cancel</Button>
                </Link>
            </div>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, store, update } from '@/routes/school/session-management/sessions';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Loader2 } from 'lucide-vue-next';

interface AcademicSession {
    uuid: string;
    name: string;
    description?: string;
    is_current: boolean;
    max_terms: number;
}

interface Props {
    session?: AcademicSession;
}

const props = defineProps<Props>();

const form = useForm({
    name: props.session?.name || '',
    description: props.session?.description || '',
    is_current: props.session?.is_current ?? false,
    max_terms: props.session?.max_terms ?? 3,
});

const submit = () => {
    if (props.session) {
        form.put(update.url({ session: props.session.uuid }));
    } else {
        form.post(store.url());
    }
};
</script>
