<template>
    <SchoolLayout container :title="`${academicClass.name} – Fees`" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">Applicable Fees</h2>
                <p class="text-muted-foreground">Fee structures applicable to {{ academicClass.name }}</p>
            </div>
            <Button @click="generateDialog = true">
                <Wand2 class="mr-2 h-4 w-4" />
                Generate Fees
            </Button>
        </div>

        <!-- Empty state -->
        <Card v-if="applicableFees.length === 0">
            <CardContent class="py-12 text-center text-sm text-muted-foreground">
                No fee structures have been assigned to this class yet.
            </CardContent>
        </Card>

        <Tabs v-else :default-value="feesByTerm[0]?.key" class="space-y-0">
            <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                <!-- Term tabs -->
                <div class="border-b px-1">
                    <TabsList class="h-11 gap-0 bg-transparent p-0">
                        <TabsTrigger
                            v-for="group in feesByTerm"
                            :key="group.key"
                            :value="group.key"
                            class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                        >
                            {{ group.label }}
                            <span class="ml-1.5 rounded-full bg-muted px-1.5 py-0.5 text-xs font-normal tabular-nums text-muted-foreground">
                                {{ group.mandatory.length }}
                            </span>
                        </TabsTrigger>
                    </TabsList>
                </div>

                <TabsContent
                    v-for="group in feesByTerm"
                    :key="group.key"
                    :value="group.key"
                    class="m-0"
                >
                    <!-- Summary bar -->
                    <div v-if="group.fees.length > 0" class="grid grid-cols-3 divide-x border-b bg-muted/30">
                        <div class="px-4 py-3">
                            <p class="text-xs text-muted-foreground">Mandatory ({{ group.mandatory.length }})</p>
                            <p class="font-mono text-sm font-semibold">{{ totalFor(group.mandatory) }}</p>
                        </div>
                        <div class="px-4 py-3">
                            <p class="text-xs text-muted-foreground">Optional ({{ group.optional.length }})</p>
                            <p class="font-mono text-sm font-semibold text-muted-foreground">{{ totalFor(group.optional) }}</p>
                        </div>
                        <div class="px-4 py-3">
                            <p class="text-xs text-muted-foreground">Total (all)</p>
                            <p class="font-mono text-sm font-semibold">{{ totalFor(group.fees) }}</p>
                        </div>
                    </div>

                    <!-- Empty state for term -->
                    <div v-if="group.fees.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                        No fees assigned for this term.
                    </div>

                    <!-- Mandatory fees -->
                    <template v-if="group.mandatory.length > 0">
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
                                <TableRow v-for="fee in group.mandatory" :key="fee.uuid">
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
                                    <TableCell class="text-right font-mono">{{ totalFor(group.mandatory) }}</TableCell>
                                </TableRow>
                            </TableFooter>
                        </Table>
                    </template>

                    <!-- Optional fees -->
                    <template v-if="group.optional.length > 0">
                        <div class="border-t px-4 py-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground" :class="{ 'border-t': group.mandatory.length > 0 }">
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
                                <TableRow v-for="fee in group.optional" :key="fee.uuid" class="text-muted-foreground">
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
                                    <TableCell class="text-right font-mono">{{ totalFor(group.optional) }}</TableCell>
                                </TableRow>
                            </TableFooter>
                        </Table>
                    </template>
                </TabsContent>
            </div>
        </Tabs>

        <!-- Generate Fees Confirm Dialog -->
        <Dialog v-model:open="generateDialog">
            <DialogContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Generate Fee Records</DialogTitle>
                    <DialogDescription>
                        Bulk-create fee records for all active students in
                        <strong>{{ academicClass.name }}</strong>.
                        Already-invoiced fees are skipped automatically.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" @click="generateDialog = false" :disabled="generateForm.processing">
                        Cancel
                    </Button>
                    <Button @click="submitGenerate" :disabled="generateForm.processing">
                        {{ generateForm.processing ? 'Generating…' : 'Generate' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { generate } from '@/routes/school/class-management/academic-classes/fees';
import { show as classShow } from '@/routes/school/class-management/academic-classes';
import { index as classesIndex } from '@/routes/school/class-management/sessions/academic-classes';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Wand2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface ApplicableFee {
    uuid: string;
    fee_type: string;
    description: string | null;
    term: string;
    term_sort: number;
    amount: string;
    is_optional: boolean;
}

interface AcademicClass {
    uuid: string;
    name: string;
    status: string;
    session: { uuid: string; name: string } | null;
}

interface Props {
    academicClass: AcademicClass;
    applicableFees: ApplicableFee[];
    sessionTerms: { name: string; position: number }[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Academic Sessions', href: '/session-management/sessions' },
    {
        title: props.academicClass.session?.name ?? 'Session',
        href: classesIndex.url({ session: props.academicClass.session?.uuid ?? '' }),
    },
    { title: props.academicClass.name, href: classShow.url({ academic_class: props.academicClass.uuid }) },
    { title: 'Fees', href: '#' },
]);

const buildGroup = (key: string, label: string, fees: ApplicableFee[]) => ({
    key,
    label,
    fees,
    mandatory: fees.filter(f => !f.is_optional),
    optional:  fees.filter(f => f.is_optional),
});

const feesByTerm = computed(() => {
    if (props.sessionTerms.length > 0) {
        return props.sessionTerms.map(term =>
            buildGroup(term.name, term.name, props.applicableFees.filter(f => f.term === term.name)),
        );
    }
    return [buildGroup('__all__', 'All Terms', props.applicableFees)];
});

const formatAmount = (amount: string | number) =>
    Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2 });

const totalFor = (fees: ApplicableFee[]) =>
    fees.reduce((sum, f) => sum + Number(f.amount), 0)
        .toLocaleString(undefined, { minimumFractionDigits: 2 });

// ── Generate Fees ─────────────────────────────────────────────────────────────

const generateDialog = ref(false);
const generateForm = useForm({});

const submitGenerate = () => {
    generateForm.post(generate.url({ academic_class: props.academicClass.uuid }), {
        preserveScroll: true,
        onSuccess: () => { generateDialog.value = false; },
    });
};
</script>
