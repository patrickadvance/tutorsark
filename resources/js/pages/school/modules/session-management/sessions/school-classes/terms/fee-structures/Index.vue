<template>
    <SchoolLayout container :title="`${schoolClass.name} – Fee Structures`" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Fee Structures</h2>
                <p class="text-muted-foreground">{{ schoolClass.name }} &mdash; {{ term.name }}</p>
            </div>
            <Button @click="addDialogOpen = true">
                <Plus class="mr-2 h-4 w-4" />
                Add Fee
            </Button>
        </div>

        <!-- Term pills -->
        <div v-if="sessionTerms.length > 1" class="flex flex-wrap gap-2">
            <Link
                v-for="t in sessionTerms"
                :key="t.uuid"
                :href="feeStructuresIndex.url({ session: session.uuid, school_class: schoolClass.uuid, term: t.uuid })"
            >
                <Button :variant="t.uuid === term.uuid ? 'default' : 'outline'" size="sm">
                    {{ t.name }}
                </Button>
            </Link>
        </div>

        <!-- Fee structures table -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <!-- Empty state -->
            <div v-if="feeStructures.length === 0" class="py-16 text-center text-sm text-muted-foreground">
                No fee structures for <strong>{{ schoolClass.name }}</strong> in <strong>{{ term.name }}</strong> yet.
            </div>

            <template v-else>
                <!-- Summary bar -->
                <div class="grid grid-cols-3 divide-x border-b bg-muted/30">
                    <div class="px-4 py-3">
                        <p class="text-xs text-muted-foreground">Mandatory ({{ mandatory.length }})</p>
                        <p class="font-mono text-sm font-semibold">{{ totalFor(mandatory) }}</p>
                    </div>
                    <div class="px-4 py-3">
                        <p class="text-xs text-muted-foreground">Optional ({{ optional.length }})</p>
                        <p class="font-mono text-sm font-semibold text-muted-foreground">{{ totalFor(optional) }}</p>
                    </div>
                    <div class="px-4 py-3">
                        <p class="text-xs text-muted-foreground">Total (all)</p>
                        <p class="font-mono text-sm font-semibold">{{ totalFor(feeStructures) }}</p>
                    </div>
                </div>

                <!-- Mandatory fees -->
                <template v-if="mandatory.length > 0">
                    <div class="border-b px-4 py-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                        Mandatory Fees
                    </div>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fee Type</TableHead>
                                <TableHead class="text-right">Amount</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="fee in mandatory" :key="fee.uuid">
                                <TableCell>
                                    <p class="font-medium">{{ fee.fee_type }}</p>
                                    <p v-if="fee.description" class="text-xs text-muted-foreground">{{ fee.description }}</p>
                                </TableCell>
                                <TableCell class="text-right font-mono font-medium">
                                    {{ formatAmount(fee.amount) }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                        <TableFooter>
                            <TableRow class="font-semibold">
                                <TableCell>Mandatory Total</TableCell>
                                <TableCell class="text-right font-mono">{{ totalFor(mandatory) }}</TableCell>
                            </TableRow>
                        </TableFooter>
                    </Table>
                </template>

                <!-- Optional fees -->
                <template v-if="optional.length > 0">
                    <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground" :class="{ 'border-t': mandatory.length > 0 }">
                        Optional Fees
                    </div>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fee Type</TableHead>
                                <TableHead class="text-right">Amount</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="fee in optional" :key="fee.uuid" class="text-muted-foreground">
                                <TableCell>
                                    <p class="font-medium text-foreground">{{ fee.fee_type }}</p>
                                    <p v-if="fee.description" class="text-xs text-muted-foreground">{{ fee.description }}</p>
                                </TableCell>
                                <TableCell class="text-right font-mono font-medium text-foreground">
                                    {{ formatAmount(fee.amount) }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                        <TableFooter>
                            <TableRow class="font-semibold">
                                <TableCell>Optional Total</TableCell>
                                <TableCell class="text-right font-mono">{{ totalFor(optional) }}</TableCell>
                            </TableRow>
                        </TableFooter>
                    </Table>
                </template>
            </template>
        </div>

        <FeeStructureFormDialog
            :session="session"
            :school-class="schoolClass"
            :term="term"
            :fee-types="feeTypes"
            v-model:add-open="addDialogOpen"
        />

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as feeStructuresIndex } from '@/routes/school/session-management/sessions/school-classes/terms/fee-structures';
import { show as sessionShow } from '@/routes/school/session-management/sessions';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import FeeStructureFormDialog from './partials/FeeStructureFormDialog.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface FeeStructure {
    uuid: string;
    fee_type_id: number;
    fee_type: string;
    amount: string;
    description: string | null;
    is_optional: boolean;
}

interface FeeType {
    id: number;
    name: string;
}

interface SessionTerm {
    uuid: string;
    name: string;
    position: number;
}

interface Props {
    session:        { uuid: string; name: string };
    schoolClass:    { uuid: string; name: string };
    term:           { uuid: string; name: string };
    sessionTerms:   SessionTerm[];
    feeStructures:  FeeStructure[];
    feeTypes:       FeeType[];
}

const props = defineProps<Props>();

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    { title: props.session.name, href: sessionShow.url({ session: props.session.uuid }) },
    { title: props.schoolClass.name + ' Fees', href: '#' },
]);

// ── Derived lists ─────────────────────────────────────────────────────────────

const mandatory = computed(() => props.feeStructures.filter(f => !f.is_optional));
const optional  = computed(() => props.feeStructures.filter(f => f.is_optional));

// ── Helpers ───────────────────────────────────────────────────────────────────

const formatAmount = (amount: string | number) =>
    Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2 });

const totalFor = (fees: FeeStructure[]) =>
    fees.reduce((sum, f) => sum + Number(f.amount), 0)
        .toLocaleString(undefined, { minimumFractionDigits: 2 });

// ── Dialog state ──────────────────────────────────────────────────────────────

const addDialogOpen = ref(false);
</script>
