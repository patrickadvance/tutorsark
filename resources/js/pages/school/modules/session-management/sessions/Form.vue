<template>
    <SchoolLayout container class="space-y-4" :title="session ? 'Edit Academic Session' : 'New Academic Session'" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ session ? 'Edit Academic Session' : 'New Academic Session' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ session ? 'Update session details' : 'Create a new academic year session' }}
                </p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <Card class="max-w-2xl">
                <CardHeader>
                    <CardTitle>Session Details</CardTitle>
                    <CardDescription>
                        The session code is derived from the start year,
                        e.g. <span class="font-mono font-medium text-foreground">2026/2027</span>.
                        <template v-if="multiple_academic_sessions">
                            With multiple sessions enabled, a batch letter is appended:
                            <span class="font-mono font-medium text-foreground">2026/A</span>,
                            <span class="font-mono font-medium text-foreground">2026/B</span>, etc.
                        </template>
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
                            placeholder="e.g. 2026 Full-Time Cohort A"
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
                            placeholder="Optional notes about this session…"
                            rows="3"
                            :class="{ 'border-destructive': form.errors.description }"
                        />
                        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <!-- Year + Batch -->
                    <div :class="multiple_academic_sessions ? 'grid grid-cols-2 gap-4' : ''">
                        <!-- Year -->
                        <div class="space-y-2">
                            <Label for="year">Academic Year <span class="text-destructive">*</span></Label>
                            <template v-if="session">
                                <div class="border-input bg-muted/50 flex h-9 items-center rounded-md border px-3 text-sm">
                                    {{ session.year }}
                                </div>
                                <p class="text-muted-foreground text-xs">Cannot be changed.</p>
                            </template>
                            <template v-else>
                                <Input
                                    id="year"
                                    v-model.number="form.year"
                                    type="number"
                                    min="2000"
                                    max="2100"
                                    :class="{ 'border-destructive': form.errors.year }"
                                    required
                                />
                                <p v-if="form.errors.year" class="text-sm text-destructive">{{ form.errors.year }}</p>
                            </template>
                        </div>

                        <!-- Batch (only when multiple sessions are allowed) -->
                        <div v-if="multiple_academic_sessions" class="space-y-2">
                            <Label for="batch">Batch <span class="text-destructive">*</span></Label>
                            <Input
                                id="batch"
                                v-model="form.batch"
                                type="text"
                                maxlength="1"
                                placeholder="A"
                                class="uppercase"
                                :class="{ 'border-destructive': form.errors.batch }"
                                @input="form.batch = (form.batch as string).toUpperCase().replace(/[^A-Z]/g, '')"
                                required
                            />
                            <p v-if="form.errors.batch" class="text-sm text-destructive">{{ form.errors.batch }}</p>
                        </div>
                    </div>

                    <!-- Code preview -->
                    <div class="bg-muted/50 rounded-lg border px-4 py-3">
                        <p class="text-muted-foreground mb-1 text-xs font-medium uppercase tracking-wide">Session code preview</p>
                        <span class="font-mono text-lg font-semibold tracking-widest">{{ codePreview }}</span>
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

                    <!-- Admission Window -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="admission_opens_at">Admission Opens At</Label>
                            <Input
                                id="admission_opens_at"
                                v-model="form.admission_opens_at"
                                type="datetime-local"
                                :class="{ 'border-destructive': form.errors.admission_opens_at }"
                            />
                            <p v-if="form.errors.admission_opens_at" class="text-sm text-destructive">{{ form.errors.admission_opens_at }}</p>
                        </div>
                        <div class="space-y-2">
                            <Label for="admission_closes_at">Admission Closes At</Label>
                            <Input
                                id="admission_closes_at"
                                v-model="form.admission_closes_at"
                                type="datetime-local"
                                :class="{ 'border-destructive': form.errors.admission_closes_at }"
                            />
                            <p v-if="form.errors.admission_closes_at" class="text-sm text-destructive">{{ form.errors.admission_closes_at }}</p>
                        </div>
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
import { computed } from 'vue';
import { type BreadcrumbItem } from '@/types';
import { index, store, update } from '@/routes/school/session-management/sessions';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';

interface AcademicSession {
    uuid: string;
    name: string;
    description?: string;
    year: number;
    batch?: string;
    code: string;
    status: string;
    max_terms: number;
    admission_opens_at?: string | null;
    admission_closes_at?: string | null;
}

interface Props {
    session?: AcademicSession;
    multiple_academic_sessions: boolean;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: props.session ? 'Edit Session' : 'New Session', href: '#' },
]);

const form = useForm({
    name:                 props.session?.name ?? '',
    description:          props.session?.description ?? '',
    year:                 props.session?.year ?? new Date().getFullYear(),
    batch:                props.session?.batch ?? 'A',
    max_terms:            props.session?.max_terms ?? 3,
    admission_opens_at:   props.session?.admission_opens_at ?? '',
    admission_closes_at:  props.session?.admission_closes_at ?? '',
});

const codePreview = computed(() => {
    if (props.multiple_academic_sessions) {
        return `${form.year} / ${form.batch || '?'}`;
    }
    return `${form.year} / ${Number(form.year) + 1}`;
});

const submit = () => {
    if (props.session) {
        form.put(update.url({ session: props.session.uuid }));
    } else {
        form.post(store.url());
    }
};
</script>
