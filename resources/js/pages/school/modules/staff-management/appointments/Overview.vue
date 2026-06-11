<template>
    <SchoolLayout container title="Appointments" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Appointments</h2>
                <p class="text-muted-foreground">Manage staff appointments by department, division, class, subject and more</p>
            </div>
        </div>

        <!-- Context type cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link v-for="card in contextTypes" :key="card.value" :href="index.url({ context_type: card.value })">
                <Card class="h-full transition-colors hover:border-primary/50 hover:bg-muted/30">
                    <CardHeader>
                        <CardTitle class="flex items-center justify-between">
                            {{ card.label }}
                            <Badge v-if="card.vacant_roles > 0" variant="destructive">
                                {{ card.vacant_roles }} vacant
                            </Badge>
                        </CardTitle>
                        <CardDescription>
                            {{ card.item_count }} {{ card.item_count === 1 ? 'item' : 'items' }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p class="text-sm text-muted-foreground">
                            <span class="font-medium text-foreground">{{ card.active_appointments }}</span>
                            active appointment{{ card.active_appointments === 1 ? '' : 's' }}
                        </p>
                    </CardContent>
                </Card>
            </Link>

            <!-- History card -->
            <Link :href="index.url({ context_type: historyTab.value })">
                <Card class="h-full transition-colors hover:border-primary/50 hover:bg-muted/30">
                    <CardHeader>
                        <CardTitle>{{ historyTab.label }}</CardTitle>
                        <CardDescription>View the full appointment audit log</CardDescription>
                    </CardHeader>
                </Card>
            </Link>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index } from '@/routes/school/staff-management/appointments';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';

interface ContextTypeCard {
    value: string;
    label: string;
    item_count: number;
    active_appointments: number;
    vacant_roles: number;
}

interface Tab {
    value: string;
    label: string;
}

defineProps<{
    contextTypes: ContextTypeCard[];
    historyTab: Tab;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Staff Management', href: '/staff-management/staff' },
    { title: 'Appointments', href: '/staff-management/appointments' },
];
</script>
