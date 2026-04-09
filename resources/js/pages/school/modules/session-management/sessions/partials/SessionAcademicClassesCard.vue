<template>
    <div>
        <div class="flex items-start justify-between border-b px-4 py-3">
            <div>
                <p class="font-semibold">Academic Classes</p>
                <p class="mt-0.5 text-xs text-muted-foreground">Classes assigned to this session.</p>
            </div>
            <div class="flex items-center gap-2">
                <Badge variant="outline" class="shrink-0">{{ academicClasses.length }} assigned</Badge>
                <Button size="sm" @click="dialogOpen = true">
                    <Plus class="mr-1.5 h-3.5 w-3.5" />
                    Add Class
                </Button>
            </div>
        </div>
        <div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Class</TableHead>
                        <TableHead>Classroom</TableHead>
                        <TableHead>Class Teacher</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="academicClasses.length === 0">
                        <TableCell colspan="5" class="py-12 text-center text-muted-foreground">
                            No classes assigned yet.
                        </TableCell>
                    </TableRow>
                    <TableRow v-for="cls in academicClasses" :key="cls.uuid">
                        <TableCell class="font-medium">{{ cls.name }}</TableCell>
                        <TableCell class="text-muted-foreground">{{ cls.classRoom?.name ?? '—' }}</TableCell>
                        <TableCell class="text-muted-foreground">{{ cls.teacher?.name ?? '—' }}</TableCell>
                        <TableCell>
                            <Badge :variant="classStatusVariant(cls.status)">{{ classStatusLabel(cls.status) }}</Badge>
                        </TableCell>
                        <TableCell class="text-right">
                            <Link :href="classShow.url({ academic_class: cls.uuid })" title="View class">
                                <Button variant="ghost" size="sm">
                                    <Eye class="h-4 w-4" />
                                </Button>
                            </Link>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </div>

    <AcademicClassFormDialog
        v-model:open="dialogOpen"
        :session-uuid="sessionUuid"
        :arms="arms"
        :rooms="rooms"
        :grading-systems="gradingSystems"
        :teachers="teachers"
        :used-arm-ids="usedArmIds"
        :used-room-ids="usedRoomIds"
    />
</template>

<script setup lang="ts">
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import AcademicClassFormDialog from '@/pages/school/modules/class-management/academic-classes/partials/AcademicClassFormDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Link } from '@inertiajs/vue3';
import { Eye, Plus } from 'lucide-vue-next';
import { ref } from 'vue';

interface Arm { id: number; label: string }
interface ClassRoom { id: number; name: string }
interface GradingSystem { uuid: string; name: string }
interface Teacher { id: number; name: string }

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    classRoom: { name: string } | null;
    teacher: { name: string } | null;
}

defineProps<{
    sessionUuid: string;
    academicClasses: AcademicClass[];
    arms: Arm[];
    rooms: ClassRoom[];
    gradingSystems: GradingSystem[];
    teachers: Teacher[];
    usedArmIds: number[];
    usedRoomIds: number[];
}>();

const dialogOpen = ref(false);

// ─── Status helpers ───────────────────────────────────────────────────────────
const CLASS_STATUSES: Record<string, { label: string; variant: 'success' | 'secondary' | 'outline' }> = {
    active:   { label: 'Active',   variant: 'success' },
    draft:    { label: 'Draft',    variant: 'outline' },
    archived: { label: 'Archived', variant: 'secondary' },
};

const classStatusVariant = (status: string) => CLASS_STATUSES[status]?.variant ?? 'secondary';
const classStatusLabel   = (status: string) => CLASS_STATUSES[status]?.label   ?? status;</script>
