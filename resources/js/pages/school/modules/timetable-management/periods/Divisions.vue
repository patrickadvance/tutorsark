<template>
    <SchoolLayout container title="Periods" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div>
            <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Periods</h2>
            <p class="text-muted-foreground">Select a division to manage its bell schedule.</p>
        </div>

        <!-- Division grid -->
        <div v-if="divisions.length === 0" class="py-12 text-center text-muted-foreground">
            No divisions configured.
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link v-for="div in divisions" :key="div.uuid" :href="periodsIndex.url({ division: div.uuid })">
                <Card class="cursor-pointer transition-shadow hover:shadow-md h-full">
                    <CardHeader>
                        <div class="flex items-center justify-between">
                            <CardTitle class="text-base">{{ div.name }}</CardTitle>
                            <CalendarCheck class="h-5 w-5 text-muted-foreground" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <p class="text-sm text-muted-foreground">
                            {{ div.period_count }} {{ div.period_count === 1 ? 'period' : 'periods' }} configured
                        </p>
                    </CardContent>
                </Card>
            </Link>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as periodsIndex } from '@/routes/school/class-management/divisions/periods';
import { index as divisionsIndex } from '@/routes/school/class-management/divisions';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { CalendarCheck } from 'lucide-vue-next';

// ── Types ──────────────────────────────────────────────────────────────────────

interface DivisionItem {
    uuid: string;
    name: string;
    period_count: number;
}

interface Props {
    divisions: DivisionItem[];
}

defineProps<Props>();

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Divisions', href: divisionsIndex.url() },
];
</script>
