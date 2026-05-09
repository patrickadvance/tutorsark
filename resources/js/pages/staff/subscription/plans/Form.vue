<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import * as plansRoute from '@/routes/staff/staff/plans';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Switch } from '@/components/ui/switch';
import { Separator } from '@/components/ui/separator';
import { ArrowLeft } from 'lucide-vue-next';

interface Module {
    id: number;
    name: string;
    slug: string;
}

interface Plan {
    id: number;
    name: string;
    description: string | null;
    prices: Record<string, number>;
    currency: string;
    limits: { class_arms: number | null; students: number | null; staff: number | null; storage_gb: number | null } | null;
    trial_days: number;
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
    module_ids: number[];
}

const props = defineProps<{ plan?: Plan; available_modules: Module[] }>();

const isEditing = computed(() => !!props.plan);

// Supported billing cycles — add a new entry here to support a new cycle
const BILLING_CYCLES: { key: string; label: string }[] = [
    { key: 'monthly', label: 'Monthly' },
    { key: 'termly',  label: 'Termly'  },
    { key: 'annual',  label: 'Annual'  },
];

const form = useForm({
    name:        props.plan?.name        ?? '',
    description: props.plan?.description ?? '',
    prices: Object.fromEntries(
        BILLING_CYCLES.map(c => [c.key, props.plan?.prices?.[c.key] ?? undefined])
    ) as Record<string, number | undefined>,
    currency:    props.plan?.currency    ?? 'NGN',
    limits: {
        class_arms: props.plan?.limits?.class_arms ?? undefined,
        students:   props.plan?.limits?.students   ?? undefined,
        staff:      props.plan?.limits?.staff      ?? undefined,
        storage_gb: props.plan?.limits?.storage_gb ?? undefined,
    },
    trial_days:     props.plan?.trial_days     ?? undefined,
    is_active:      props.plan?.is_active      ?? true,
    is_featured:    props.plan?.is_featured    ?? false,
    sort_order:     props.plan?.sort_order     ?? 0,
    // keyed by module id — true = included; converted back to id array on submit
    module_ids: Object.fromEntries(
        props.available_modules.map(m => [m.id, props.plan?.module_ids?.includes(m.id) ?? false])
    ) as Record<number, boolean>,
});

function submit() {
    const payload = form.transform(data => ({
        ...data,
        module_ids: Object.entries(data.module_ids)
            .filter(([, checked]) => checked)
            .map(([id]) => Number(id)),
    }));

    if (isEditing.value) {
        payload.patch(plansRoute.update.url({ plan: props.plan!.id }));
    } else {
        payload.post(plansRoute.store.url());
    }
}

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Subscriptions', href: '//staff.tutorsark.test/subscriptions' },
    { title: 'Plans', href: '//staff.tutorsark.test/plans' },
    { title: isEditing.value ? `Edit: ${props.plan!.name}` : 'Create Plan', href: '#' },
]);
</script>

<template>
    <StaffLayout :title="isEditing ? `Edit: ${plan!.name}` : 'Create Plan'" :breadcrumbs="breadcrumbs">
        <Head :title="isEditing ? `Edit: ${plan!.name}` : 'Create Plan'" />

        <div class="mx-auto max-w-2xl space-y-6">
            <!-- Header -->
            <div class="flex items-center gap-4">
                <Button variant="ghost" size="icon" as-child>
                    <Link :href="plansRoute.index.url()"><ArrowLeft class="h-4 w-4" /></Link>
                </Button>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ isEditing ? 'Edit Plan' : 'Create Plan' }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ isEditing ? plan!.name : 'Add a new subscription tier for schools.' }}
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">

                <!-- Basic Info -->
                <Card>
                    <CardHeader><CardTitle>Plan Details</CardTitle></CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="name">Plan Name <span class="text-destructive">*</span></Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                placeholder="e.g. Scholar, Prestige"
                            />
                            <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                        </div>
                        <div class="space-y-2">
                            <Label for="description">Description</Label>
                            <Textarea
                                id="description"
                                v-model="form.description"
                                rows="3"
                                placeholder="Brief description of what's included…"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Pricing -->
                <Card>
                    <CardHeader>
                        <CardTitle>Pricing</CardTitle>
                        <CardDescription>Set prices for each billing cycle.</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="currency">Currency</Label>
                            <Input id="currency" v-model="form.currency" maxlength="3" placeholder="NGN" class="w-28" />
                        </div>
                        <div class="grid grid-cols-3 gap-4">
                            <div v-for="cycle in BILLING_CYCLES" :key="cycle.key" class="space-y-2">
                                <Label :for="`price_${cycle.key}`">{{ cycle.label }} Price</Label>
                                <Input
                                    :id="`price_${cycle.key}`"
                                    v-model="form.prices[cycle.key]"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    placeholder="0.00"
                                />
                                <p v-if="(form.errors as any)[`prices.${cycle.key}`]" class="text-sm text-destructive">
                                    {{ (form.errors as any)[`prices.${cycle.key}`] }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Usage Limits -->
                <Card>
                    <CardHeader>
                        <CardTitle>Usage Limits</CardTitle>
                        <CardDescription>Leave blank for unlimited.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label for="limit_class_arms">Max Class Arms</Label>
                                <Input
                                    id="limit_class_arms"
                                    v-model="form.limits.class_arms"
                                    type="number"
                                    min="1"
                                    placeholder="Unlimited"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="limit_students">Max Students</Label>
                                <Input
                                    id="limit_students"
                                    v-model="form.limits.students"
                                    type="number"
                                    min="1"
                                    placeholder="Unlimited"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="limit_staff">Max Staff</Label>
                                <Input
                                    id="limit_staff"
                                    v-model="form.limits.staff"
                                    type="number"
                                    min="1"
                                    placeholder="Unlimited"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="limit_storage_gb">Storage (GB)</Label>
                                <Input
                                    id="limit_storage_gb"
                                    v-model="form.limits.storage_gb"
                                    type="number"
                                    min="1"
                                    placeholder="Unlimited"
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Modules -->
                <Card>
                    <CardHeader>
                        <CardTitle>Modules</CardTitle>
                        <CardDescription>Select which modules are included in this plan.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div class="grid grid-cols-2 gap-3">
                            <label
                                v-for="mod in available_modules"
                                :key="mod.id"
                                class="flex cursor-pointer items-center gap-3 rounded-md border px-3 py-2.5 text-sm transition-colors hover:bg-muted"
                                :class="{ 'border-primary bg-primary/5': form.module_ids[mod.id] }"
                            >
                                <Checkbox
                                    :id="`mod_${mod.id}`"
                                    v-model="form.module_ids[mod.id]"
                                />
                                {{ mod.name }}
                            </label>
                        </div>
                        <p v-if="(form.errors as any).module_ids" class="mt-2 text-sm text-destructive">
                            {{ (form.errors as any).module_ids }}
                        </p>
                    </CardContent>
                </Card>

                <!-- Settings -->
                <Card>
                    <CardHeader><CardTitle>Settings</CardTitle></CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label for="trial_days">Free Trial Days</Label>
                                <Input id="trial_days" v-model="form.trial_days" type="number" min="0" />
                            </div>
                            <div class="space-y-2">
                                <Label for="sort_order">Sort Order</Label>
                                <Input id="sort_order" v-model="form.sort_order" type="number" min="0" />
                            </div>
                        </div>
                        <Separator />
                        <div class="flex items-center justify-between">
                            <div>
                                <Label>Active</Label>
                                <p class="text-xs text-muted-foreground">Available for new school sign-ups</p>
                            </div>
                            <Switch v-model:model-value="form.is_active" />
                        </div>
                        <div class="flex items-center justify-between">
                            <div>
                                <Label>Featured</Label>
                                <p class="text-xs text-muted-foreground">Highlighted on the pricing page</p>
                            </div>
                            <Switch v-model:model-value="form.is_featured" />
                        </div>
                    </CardContent>
                </Card>

                <div class="flex justify-end gap-3">
                    <Button variant="outline" as-child>
                        <Link :href="plansRoute.index.url()">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing
                            ? (isEditing ? 'Saving…' : 'Creating…')
                            : (isEditing ? 'Save Changes' : 'Create Plan') }}
                    </Button>
                </div>
            </form>
        </div>
    </StaffLayout>
</template>
