<template>
    <SchoolLayout container title="Staff Timetables" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Staff Timetables</h2>
                <p class="text-muted-foreground">
                    View the weekly schedule for each teaching staff member.
                    <span v-if="currentTerm"> Showing entries for <strong>{{ currentTerm.name }}</strong>.</span>
                </p>
            </div>
        </div>

        <!-- Empty -->
        <div v-if="staff.length === 0" class="py-16 text-center text-muted-foreground">
            No active staff found.
        </div>

        <!-- Table -->
        <Card v-else>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Staff Member</TableHead>
                            <TableHead class="text-right">
                                {{ currentTerm ? `${currentTerm.name} Entries` : 'Entries' }}
                            </TableHead>
                            <TableHead class="w-16" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="s in staff" :key="s.uuid">
                            <TableCell class="font-medium">{{ s.name }}</TableCell>
                            <TableCell class="text-right">
                                <Badge v-if="s.entriesCount > 0" variant="secondary">{{ s.entriesCount }}</Badge>
                                <span v-else class="text-sm text-muted-foreground/40">—</span>
                            </TableCell>
                            <TableCell class="text-right">
                                <Link :href="staffShow.url({ staff: s.uuid })">
                                    <Button variant="ghost" size="sm">
                                        View
                                        <ChevronRight class="ml-1 h-4 w-4" />
                                    </Button>
                                </Link>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as staffIndex, show as staffShow } from '@/routes/school/timetable-management/staff';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

interface StaffItem {
    uuid: string;
    name: string;
    entriesCount: number;
}

interface Props {
    staff: StaffItem[];
    currentTerm: { uuid: string; name: string } | null;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Staff Timetables', href: staffIndex.url() },
];
</script>
