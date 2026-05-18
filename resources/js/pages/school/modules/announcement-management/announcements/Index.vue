<template>
    <SchoolLayout container title="Announcements" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Announcements</h2>
                <p class="text-muted-foreground">Broadcast messages to staff, students, and parents</p>
            </div>
            <Link :href="create.url()">
                <Button>
                    <Plus class="mr-2 h-4 w-4" />
                    New Announcement
                </Button>
            </Link>
        </div>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Title</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Audience</TableHead>
                            <TableHead class="hidden md:table-cell">Author</TableHead>
                            <TableHead class="hidden md:table-cell">Sent</TableHead>
                            <TableHead class="text-right">View</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="announcements.data.length === 0">
                            <TableCell colspan="6" class="py-10 text-center text-muted-foreground">
                                No announcements yet.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="item in announcements.data" :key="item.uuid">
                            <TableCell class="font-medium">
                                <Link :href="show.url(item.uuid)" class="hover:text-primary hover:underline">
                                    {{ item.title }}
                                </Link>
                            </TableCell>
                            <TableCell>
                                <Badge :variant="item.badge_variant as any" class="capitalize">
                                    {{ item.type_label }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <span class="text-sm text-muted-foreground">{{ item.audience_label }}</span>
                            </TableCell>
                            <TableCell class="hidden text-sm text-muted-foreground md:table-cell">
                                {{ item.author.name }}
                            </TableCell>
                            <TableCell class="hidden text-sm text-muted-foreground md:table-cell">
                                {{ formatDate(item.created_at) }}
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="show.url(item.uuid)">
                                    <Button variant="ghost" size="sm" title="View">
                                        <Eye class="h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="announcements.total > announcements.per_page" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Showing {{ announcements.from }}–{{ announcements.to }} of {{ announcements.total }}</span>
            <div class="flex gap-2">
                <Link v-if="announcements.prev_page_url" :href="announcements.prev_page_url">
                    <Button variant="outline" size="sm">Previous</Button>
                </Link>
                <Link v-if="announcements.next_page_url" :href="announcements.next_page_url">
                    <Button variant="outline" size="sm">Next</Button>
                </Link>
            </div>
        </div>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { create, show } from '@/routes/school/announcement-management/announcements';
import type { BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Eye, Plus } from 'lucide-vue-next';

// ── Types ──────────────────────────────────────────────────────────────────────

interface AnnouncementItem {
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

interface Paginated {
    data: AnnouncementItem[];
    from: number;
    to: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    announcements: Paginated;
}

defineProps<Props>();

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Announcements', href: '' },
];

// ── Helpers ────────────────────────────────────────────────────────────────────

const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};
</script>
