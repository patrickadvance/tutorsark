<template>
    <PublicLayout title="Admission Schedules">
        <!-- Header -->
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-primary/10">
                <CalendarDays class="h-7 w-7 text-primary" />
            </div>
            <h1 class="text-2xl font-bold tracking-tight">Admission Schedules</h1>
            <p class="mt-2 text-muted-foreground">
                Select an open admission window to begin your application.
            </p>
        </div>

        <!-- No schedules -->
        <div v-if="schedules.length === 0" class="rounded-xl border border-dashed bg-muted/30 py-16 text-center">
            <CalendarX class="mx-auto h-10 w-10 text-muted-foreground/50" />
            <p class="mt-3 text-sm font-medium text-muted-foreground">No open admission schedules at this time.</p>
            <p class="mt-1 text-xs text-muted-foreground">Please check back later or contact the school for more information.</p>
        </div>

        <!-- Schedule cards -->
        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card
                v-for="schedule in schedules"
                :key="schedule.uuid"
                class="overflow-hidden transition-shadow hover:shadow-md"
                :class="{ 'opacity-60': !schedule.is_open }"
            >
                <CardHeader class="pb-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <CardTitle class="text-base leading-snug">{{ schedule.name }}</CardTitle>
                            <CardDescription v-if="schedule.session" class="mt-0.5">{{ schedule.session }}</CardDescription>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="schedule.is_open ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400' : 'bg-muted text-muted-foreground'"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="schedule.is_open ? 'bg-emerald-500' : 'bg-muted-foreground'" />
                            {{ schedule.is_open ? 'Open' : 'Closed' }}
                        </span>
                    </div>
                </CardHeader>

                <CardContent class="pb-4">
                    <p v-if="schedule.description" class="mb-3 text-sm text-muted-foreground line-clamp-2">{{ schedule.description }}</p>
                    <dl class="space-y-1.5 text-sm">
                        <div class="flex items-center gap-2 text-muted-foreground">
                            <Clock class="h-3.5 w-3.5 shrink-0" />
                            <span>Closes: {{ schedule.closes_at ? formatDate(schedule.closes_at) : 'No deadline' }}</span>
                        </div>
                        <div v-if="schedule.application_fee" class="flex items-center gap-2 text-muted-foreground">
                            <Banknote class="h-3.5 w-3.5 shrink-0" />
                            <span>Fee: <strong class="text-foreground">{{ formatAmount(schedule.application_fee) }}</strong></span>
                        </div>
                        <div v-if="schedule.remaining !== null" class="flex items-center gap-2 text-muted-foreground">
                            <Users class="h-3.5 w-3.5 shrink-0" />
                            <span>{{ schedule.remaining }} slot{{ schedule.remaining !== 1 ? 's' : '' }} remaining</span>
                        </div>
                    </dl>
                </CardContent>

                <CardFooter class="border-t bg-muted/30 flex items-center justify-between gap-3 px-5 py-3">
                    <span class="text-xs text-muted-foreground">
                        <template v-if="!schedule.is_open">Applications closed</template>
                        <template v-else-if="schedule.closes_at">Closes {{ formatDate(schedule.closes_at) }}</template>
                        <template v-else>No deadline</template>
                    </span>
                    <Button v-if="schedule.is_open" size="sm" as="a" :href="schedule.apply_url">
                        Apply Now <ArrowRight class="ml-1.5 h-3.5 w-3.5" />
                    </Button>
                </CardFooter>
            </Card>
        </div>

        <!-- Track link -->
        <div class="mt-8 text-center">
            <p class="text-sm text-muted-foreground">
                Already applied?
                <a :href="track.url()" class="font-medium text-primary hover:underline">Track your application</a>
            </p>
        </div>
    </PublicLayout>
</template>

<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { track } from '@/routes/school/admission-management/applications';
import { ArrowRight, Banknote, CalendarDays, CalendarX, Clock, Users } from 'lucide-vue-next';

interface Schedule {
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    session: string | null;
    opens_at: string;
    closes_at: string | null;
    capacity: number | null;
    application_fee: number | null;
    is_open: boolean;
    remaining: number | null;
    apply_url: string;
}

defineProps<{ schedules: Schedule[] }>();

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
}

function formatAmount(amount: number): string {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount);
}
</script>
