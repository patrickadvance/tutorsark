<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Building2, ExternalLink, School } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard().url },
];

const page = usePage();
const user = computed(() => page.props.auth?.user as { name: string; email: string } | null);

interface School {
    id: number;
    name: string;
    logo: string | null;
    domain: string | null;
}

const schools = computed(() => (page.props.schools as School[]) ?? []);

const getInitials = (name: string) =>
    name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">

            <!-- Hero -->
            <div class="relative overflow-hidden rounded-2xl border bg-card px-8 py-8">
                <!-- Decorative background -->
                <div class="pointer-events-none absolute inset-0 bg-linear-to-br from-primary/5 via-transparent to-transparent" />
                <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-primary/5" />
                <div class="pointer-events-none absolute -bottom-10 -left-10 h-40 w-40 rounded-full bg-primary/3" />

                <div class="relative flex items-center justify-between gap-6">
                    <!-- Left: avatar + copy -->
                    <div class="flex items-center gap-5">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-lg font-bold text-primary ring-2 ring-primary/10">
                            {{ user?.name ? getInitials(user.name) : '?' }}
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-widest text-muted-foreground">Central Dashboard</p>
                            <h1 class="mt-0.5 text-2xl font-bold tracking-tight">
                                Welcome back, {{ user?.name?.split(' ')[0] ?? 'there' }}
                            </h1>
                            <p class="mt-1 text-sm text-muted-foreground">
                                <template v-if="schools.length > 0">
                                    You are affiliated with
                                    <span class="font-medium text-foreground">{{ schools.length }} {{ schools.length === 1 ? 'school' : 'schools' }}</span>.
                                    Select one below to open its portal.
                                </template>
                                <template v-else>
                                    You are not affiliated with any school yet. Contact an administrator to get started.
                                </template>
                            </p>
                        </div>
                    </div>

                    <!-- Right: stat pill -->
                    <div class="hidden shrink-0 sm:block">
                        <div class="flex flex-col items-center rounded-2xl border bg-background/70 px-6 py-4 text-center shadow-sm backdrop-blur-sm">
                            <School class="mb-1.5 h-5 w-5 text-primary/60" />
                            <p class="text-3xl font-bold tabular-nums leading-none">{{ schools.length }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">{{ schools.length === 1 ? 'School' : 'Schools' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Schools list -->
            <div>                <p class="mb-3 text-xs font-semibold uppercase tracking-widest text-muted-foreground">
                    Your Schools
                </p>

                <!-- Empty state -->
                <div
                    v-if="schools.length === 0"
                    class="flex flex-col items-center justify-center rounded-xl border border-dashed py-16 text-center text-muted-foreground"
                >
                    <Building2 class="mb-3 h-10 w-10 opacity-30" />
                    <p class="text-sm font-medium">No schools found</p>
                    <p class="mt-1 text-xs">You are not affiliated with any school yet.</p>
                </div>

                <!-- School cards -->
                <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <a
                        v-for="school in schools"
                        :key="school.id"
                        :href="school.domain ? `//${school.domain}/dashboard` : '#'"
                        class="group block"
                    >
                        <Card class="h-full transition-all duration-200 hover:border-primary/40 hover:shadow-md hover:shadow-primary/5 group-hover:bg-muted/20">
                            <CardContent class="flex items-center gap-4 p-5">
                                <!-- Logo / Initials -->
                                <div class="shrink-0">
                                    <img
                                        v-if="school.logo"
                                        :src="school.logo"
                                        :alt="school.name"
                                        class="h-12 w-12 rounded-xl object-cover border"
                                    />
                                    <div
                                        v-else
                                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-base font-bold text-primary"
                                    >
                                        {{ getInitials(school.name) }}
                                    </div>
                                </div>

                                <!-- Info -->
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-sm">{{ school.name }}</p>
                                    <p v-if="school.domain" class="mt-0.5 truncate text-xs text-muted-foreground font-mono">
                                        {{ school.domain }}
                                    </p>
                                    <Badge v-if="!school.domain" variant="outline" class="mt-1 text-[10px]">No domain</Badge>
                                </div>

                                <!-- Arrow -->
                                <ExternalLink class="h-4 w-4 shrink-0 text-muted-foreground/40 transition-colors group-hover:text-primary" />
                            </CardContent>
                        </Card>
                    </a>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
