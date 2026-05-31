<template>
    <SchoolLayout container :title="term.name" class="space-y-6" :breadcrumbs="breadcrumbs">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ term.name }}</h2>
                    <Badge :variant="statusVariant(term.status)">{{ statusLabel(term.status) }}</Badge>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <Link
                        :href="sessionShow.url({ session: term.session?.uuid ?? '' })"
                        class="hover:text-foreground hover:underline"
                    >
                        {{ term.session?.name }}
                    </Link>
                    <span v-if="term.start_date || term.end_date">·</span>
                    <span v-if="term.start_date && term.end_date">
                        {{ term.start_date }} — {{ term.end_date }}
                    </span>
                    <span v-else-if="term.start_date">From {{ term.start_date }}</span>
                </div>
            </div>
        </div>

        <!-- Stat cards -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <Card>
                <CardContent class="pt-4">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                        <Bus class="h-4 w-4 text-primary" />
                    </div>
                    <p class="mt-2 text-2xl font-bold">{{ term.transport_schedules_count ?? 0 }}</p>
                    <p class="text-xs text-muted-foreground">Transport Schedules</p>
                </CardContent>
            </Card>
        </div>

        <!-- Navigation cards -->
        <div>
            <h3 class="mb-3 text-sm font-semibold text-muted-foreground uppercase tracking-wide">Module Links</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">

                <!-- Fee Structures — class-specific, go to session page -->
                <Link :href="sessionShow.url({ session: term.session?.uuid ?? '' })">
                    <Card class="cursor-pointer transition-colors hover:bg-muted/40">
                        <CardContent class="flex items-center gap-3 pt-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-500/10">
                                <Banknote class="h-5 w-5 text-blue-600 dark:text-blue-400" />
                            </div>
                            <div class="min-w-0">
                                <p class="font-medium">Fee Structures</p>
                                <p class="text-xs text-muted-foreground truncate">Manage class fee structures for this session</p>
                            </div>
                            <ChevronRight class="ml-auto h-4 w-4 shrink-0 text-muted-foreground" />
                        </CardContent>
                    </Card>
                </Link>

                <!-- Transport Schedules -->
                <Link :href="termTransportSchedulesIndex.url(term)">
                    <Card class="cursor-pointer transition-colors hover:bg-muted/40">
                        <CardContent class="flex items-center gap-3 pt-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10">
                                <Bus class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                            </div>
                            <div class="min-w-0">
                                <p class="font-medium">Transport Schedules</p>
                                <p class="text-xs text-muted-foreground truncate">View routes and schedules for this term</p>
                            </div>
                            <ChevronRight class="ml-auto h-4 w-4 shrink-0 text-muted-foreground" />
                        </CardContent>
                    </Card>
                </Link>
            </div>
        </div>

        <!-- Term details -->
        <Card v-if="term.description">
            <CardHeader>
                <CardTitle class="text-base">Description</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-sm text-muted-foreground">{{ term.description }}</p>
            </CardContent>
        </Card>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { index as termTransportSchedulesIndex } from '@/routes/school/transport-management/terms/transport-schedules';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { type BreadcrumbItem } from '@/types';
import { Link} from '@inertiajs/vue3';
import { Banknote, Bus, ChevronRight } from 'lucide-vue-next';

interface TermSession {
    id: number;
    uuid: string;
    name: string;
    status: string;
}

interface Term {
    uuid: string;
    name: string;
    position: number;
    start_date?: string;
    end_date?: string;
    description?: string;
    status: string;
    session?: TermSession;
    transport_schedules_count?: number;
}

interface Props {
    term: Term;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: 'Terms', href: '/session-management/terms' },
    { title: props.term.name, href: `/session-management/terms/${props.term.uuid}` },
];

const TERM_STATUSES: Record<string, { label: string; variant: 'success' | 'info' | 'secondary' | 'outline' }> = {
    active:    { label: 'Active',    variant: 'success' },
    upcoming:  { label: 'Upcoming',  variant: 'info' },
    completed: { label: 'Completed', variant: 'secondary' },
    draft:     { label: 'Draft',     variant: 'outline' },
};

const statusVariant = (s: string) => TERM_STATUSES[s]?.variant ?? 'outline';
const statusLabel   = (s: string) => TERM_STATUSES[s]?.label   ?? s;
</script>
