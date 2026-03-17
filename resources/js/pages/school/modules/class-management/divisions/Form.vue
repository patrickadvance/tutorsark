<template>
    <SchoolLayout container :title="division ? 'Edit Division' : 'New Division'" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ division ? 'Edit Division' : 'New Division' }}
                </h2>
                <p class="text-muted-foreground">
                    {{ division ? 'Update division details' : 'Create a new school division' }}
                </p>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <Card class="max-w-2xl">
                <CardHeader>
                    <CardTitle>Division Details</CardTitle>
                    <CardDescription>
                        Divisions group classes into logical school levels (e.g. Primary School, Secondary School).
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
                            placeholder="e.g. Primary School"
                            :class="{ 'border-destructive': form.errors.name }"
                            required
                        />
                        <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <!-- Code -->
                    <div class="space-y-2">
                        <Label for="code">Code
                            <span v-if="!division" class="text-destructive">*</span>
                            <span v-else class="text-xs font-normal text-muted-foreground">(cannot be changed after creation)</span>
                        </Label>

                        <!-- Read-only display when editing -->
                        <div v-if="division" class="flex h-9 w-full items-center rounded-md border bg-muted/50 px-3 text-sm font-mono font-semibold tracking-widest">
                            {{ form.code }}
                        </div>

                        <!-- Editable when creating -->
                        <template v-else>
                            <div class="flex gap-2">
                                <Input
                                    id="code"
                                    v-model="form.code"
                                    type="text"
                                    placeholder="e.g. PRI"
                                    minlength="3"
                                    maxlength="3"
                                    class="uppercase"
                                    :class="{ 'border-destructive': form.errors.code }"
                                    required
                                    @input="codeAutoSync = false"
                                />
                                <Button type="button" variant="outline" size="icon" title="Re-generate code from name" @click="form.code = genDivisionCode(form.name); codeAutoSync = false">
                                    <RefreshCw class="h-4 w-4" />
                                </Button>
                            </div>
                            <p class="text-xs text-muted-foreground">Exactly 3 uppercase letters, auto-generated from the division name (e.g. PRI, JSS, SSS).</p>
                        </template>

                        <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            placeholder="Optional notes about this division..."
                            rows="3"
                            :class="{ 'border-destructive': form.errors.description }"
                        />
                        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <!-- Order -->
                    <div class="space-y-2">
                        <Label for="order">Display Order</Label>
                        <Input
                            id="order"
                            v-model.number="form.order"
                            type="number"
                            min="1"
                            :class="{ 'border-destructive': form.errors.order }"
                        />
                        <p class="text-xs text-muted-foreground">Must be unique per school. Lower numbers appear first.</p>
                        <p v-if="form.errors.order" class="text-sm text-destructive">{{ form.errors.order }}</p>
                    </div>
                </CardContent>
            </Card>

            <div class="flex max-w-2xl items-center space-x-3">
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ division ? 'Update Division' : 'Create Division' }}
                </Button>
                <Link :href="divisionsIndex.url()">
                    <Button type="button" variant="ghost">Cancel</Button>
                </Link>
            </div>
        </form>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as divisionsIndex, store, update } from '@/routes/school/class-management/divisions';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2, RefreshCw } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface Division {
    uuid: string;
    name: string;
    code: string;
    description?: string;
    order: number;
}

interface Props {
    division?: Division;
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Divisions', href: '/class-management/divisions' },
    { title: props.division ? 'Edit Division' : 'New Division', href: '#' },
]);

const form = useForm({
    name:        props.division?.name || '',
    code:        props.division?.code || '',
    description: props.division?.description || '',
    order:       props.division?.order ?? 1
});

const genDivisionCode = (name: string): string => {
    if (!name.trim()) return '';
    const words = name.trim().split(/\s+/).filter(Boolean);
    // If 3+ words, take first letter of first 3 words
    const initials = words.map(w => w[0]).join('');
    let code = initials.length >= 3 ? initials.slice(0, 3) : '';
    // Otherwise fall back to first 3 chars of flattened name (no spaces)
    if (code.length < 3) {
        code = name.replace(/\s+/g, '').slice(0, 3);
    }
    // Pad by repeating last char if name is fewer than 3 chars total
    while (code.length < 3) code += code[code.length - 1];
    return code.toUpperCase();
};

// Auto-sync code from name only when creating
const codeAutoSync = ref(!props.division);
watch(() => form.name, (name) => {
    if (codeAutoSync.value) form.code = genDivisionCode(name);
});

const submit = () => {
    if (props.division) {
        form.put(update.url({ division: props.division.uuid }));
    } else {
        form.post(store.url());
    }
};
</script>
