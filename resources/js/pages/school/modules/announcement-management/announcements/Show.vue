<template>
    <SchoolLayout container :title="announcement.title" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- ── Hero banner ──────────────────────────────────────────────────── -->
        <div class="relative overflow-hidden rounded-2xl border bg-muted/40">
            <!-- Decorative ring -->
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-foreground/5" />

            <div class="relative px-6 py-6 sm:px-8 sm:py-7">
                <div class="flex items-start gap-5">
                    <!-- Icon -->
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-background shadow-sm">
                        <Megaphone class="h-6 w-6 text-muted-foreground" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <!-- Type badge + title -->
                        <div class="flex flex-wrap items-center gap-2">
                            <Badge :variant="announcement.badge_variant as any" class="capitalize">
                                {{ announcement.type_label }}
                            </Badge>
                        </div>
                        <h1 class="mt-2 text-2xl font-bold leading-tight tracking-tight sm:text-3xl">
                            {{ announcement.title }}
                        </h1>

                        <!-- Meta row -->
                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-muted-foreground">
                            <span class="flex items-center gap-1.5">
                                <UserCircle class="h-4 w-4 shrink-0" />
                                <span class="font-medium text-foreground">{{ announcement.author.name }}</span>
                            </span>
                            <span class="flex items-center gap-1.5">
                                <CalendarDays class="h-4 w-4 shrink-0" />
                                {{ formatDate(announcement.created_at) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Body + Sidebar ───────────────────────────────────────────────── -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Message body -->
            <div class="lg:col-span-2">
                <Card class="h-full">
                    <CardContent class="pt-6">
                        <p class="whitespace-pre-wrap text-foreground" v-html="announcement.body"></p>
                    </CardContent>
                </Card>
            </div>

            <!-- Sidebar -->
            <div class="space-y-4">

                <!-- Sent to -->
                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="flex items-center gap-2 text-sm font-semibold text-muted-foreground uppercase tracking-wide">
                            <Send class="h-3.5 w-3.5" />
                            Sent to
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-2">
                        <div
                            v-for="group in announcement.target_audience"
                            :key="group"
                            class="flex items-center gap-3 rounded-lg bg-muted/50 px-3 py-2.5"
                        >
                            <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-background shadow-sm">
                                <component :is="audienceIcon(group)" class="h-3.5 w-3.5 text-muted-foreground" />
                            </div>
                            <span class="text-sm font-medium">{{ audienceLabel(group) }}</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Details -->
                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="flex items-center gap-2 text-sm font-semibold text-muted-foreground uppercase tracking-wide">
                            <Info class="h-3.5 w-3.5" />
                            Details
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl class="divide-y divide-border text-sm">
                            <div class="flex justify-between gap-2 py-2.5 first:pt-0">
                                <dt class="text-muted-foreground">Author</dt>
                                <dd class="font-medium text-right">{{ announcement.author.name }}</dd>
                            </div>
                            <div class="flex justify-between gap-2 py-2.5 last:pb-0">
                                <dt class="text-muted-foreground">Posted</dt>
                                <dd class="font-medium text-right">{{ formatDateShort(announcement.created_at) }}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

            </div>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index } from '@/routes/school/announcement-management/announcements';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import {
    CalendarDays,
    GraduationCap,
    Info,
    Megaphone,
    Send,
    UserCircle,
    Users,
    UsersRound,
} from 'lucide-vue-next';
import { computed } from 'vue';

// ── Types ──────────────────────────────────────────────────────────────────────

interface Announcement {
    uuid: string;
    title: string;
    body: string;
    type: string;
    type_label: string;
    badge_variant: string;
    target_audience: string[];
    audience_label: string;
    published_at: string | null;
    created_at: string;
    author: { name: string; email: string };
}

interface Props {
    announcement: Announcement;
}

const props = defineProps<Props>();

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Announcements', href: index.url() },
    { title: props.announcement.title, href: '' },
]);


// ── Helpers ────────────────────────────────────────────────────────────────────

const formatDate = (dateStr: string) =>
    new Date(dateStr).toLocaleDateString('en-GB', {
        day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    });

const formatDateShort = (dateStr: string) =>
    new Date(dateStr).toLocaleDateString('en-GB', {
        day: '2-digit', month: 'short', year: 'numeric',
    });

const audienceLabel = (key: string) => ({
    all:      'Everyone',
    staff:    'Staff',
    students: 'Students',
    parents:  'Parents / Guardians',
} as Record<string, string>)[key] ?? key;

const audienceIcon = (key: string) => ({
    all:      UsersRound,
    staff:    Users,
    students: GraduationCap,
    parents:  UsersRound,
} as Record<string, any>)[key] ?? UsersRound;
</script>

