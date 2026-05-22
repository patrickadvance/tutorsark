<template>
    <div>
        <div class="flex items-start justify-between border-b px-4 py-3">
            <div>
                <p class="font-semibold">Division Heads</p>
                <p class="mt-0.5 text-xs text-muted-foreground">Assign the head for each division in this session.</p>
            </div>
            <Badge variant="outline" class="shrink-0">
                {{ Object.keys(heads).length }} / {{ divisions.length }} assigned
            </Badge>
        </div>
        <div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Division</TableHead>
                        <TableHead>Role Title</TableHead>
                        <TableHead>Assigned To</TableHead>
                        <TableHead class="w-32 text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="divisions.length === 0">
                        <TableCell colspan="4" class="py-10 text-center text-muted-foreground">
                            No divisions configured yet.
                        </TableCell>
                    </TableRow>
                    <TableRow v-for="div in divisions" :key="div.id">
                        <TableCell class="font-medium">{{ div.name }}</TableCell>
                        <TableCell>
                            <Badge variant="secondary" class="text-xs">{{ div.head_title }}</Badge>
                        </TableCell>
                        <TableCell>
                            <span v-if="heads[div.id]" class="font-medium">{{ heads[div.id].user.name }}</span>
                            <span v-else class="text-sm text-muted-foreground">Not assigned</span>
                        </TableCell>
                        <TableCell class="text-right">
                            <Button
                                variant="outline"
                                size="sm"
                                class="h-7 gap-1.5 text-xs"
                                @click="openAssignDialog(div)"
                            >
                                <UserPlus class="h-3 w-3" />
                                {{ heads[div.id] ? 'Change' : 'Assign' }}
                            </Button>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </div>

    <!-- Assign Dialog -->
    <Dialog v-model:open="showDialog">
        <DialogScrollContent>
            <DialogHeader>
                <DialogTitle>Assign {{ assigningDiv?.head_title }}</DialogTitle>
                <DialogDescription>
                    Select a staff member to serve as {{ assigningDiv?.head_title }} for
                    <span class="font-medium text-foreground">{{ assigningDiv?.name }}</span>
                    this session.
                </DialogDescription>
            </DialogHeader>
            <form class="space-y-4" @submit.prevent="submitAssign">
                <SchoolUserSelect
                    v-model="assignForm.user_id"
                    label="Staff Member"
                    hasRelation="staffProfile"
                    :error="assignForm.errors.user_id"
                />
                <DialogFooter>
                    <Button type="button" variant="ghost" @click="showDialog = false">Cancel</Button>
                    <Button type="submit" :disabled="!assignForm.user_id || assignForm.processing">
                        <Loader2 v-if="assignForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Assign
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store as headsStore } from '@/routes/school/class-management/divisions/heads';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useForm } from '@inertiajs/vue3';
import { Loader2, UserPlus } from 'lucide-vue-next';
import { ref } from 'vue';

interface Division {
    id: number;
    uuid: string;
    name: string;
    head_title: string;
}

interface HeadEntry {
    id: number;
    user_id: number;
    user: { id: number; name: string };
}

const props = defineProps<{
    sessionId: number;
    divisions: Division[];
    heads: Record<number, HeadEntry>;
}>();

const showDialog   = ref(false);
const assigningDiv = ref<Division | null>(null);

const assignForm = useForm({
    user_id:             undefined as number | undefined,
    academic_session_id: props.sessionId,
});

const openAssignDialog = (div: Division) => {
    assigningDiv.value = div;
    assignForm.user_id = props.heads[div.id]?.user_id ?? undefined;
    showDialog.value   = true;
};

const submitAssign = () => {
    if (!assigningDiv.value) return;
    assignForm.post(headsStore.url({ division: assigningDiv.value.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            showDialog.value = false;
            assignForm.reset();
        },
    });
};
</script>
