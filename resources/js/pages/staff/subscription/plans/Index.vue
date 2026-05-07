<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import * as plansRoute from '@/routes/staff/staff/plans';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem,
    DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent,
    AlertDialogDescription, AlertDialogFooter, AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Plus, MoreHorizontal, Pencil, Trash2, RotateCcw, CreditCard } from 'lucide-vue-next';

interface Plan {
    id: number;
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    prices: Record<string, number>;
    currency: string;
    limits: { class_arms: number | null; students: number | null; staff: number | null; storage_gb: number | null } | null;
    trial_days: number;
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
    subscriptions_count: number;
    modules_count: number;
    deleted_at: string | null;
}

defineProps<{ plans: Plan[] }>();

const deletingPlan = ref<Plan | null>(null);

function confirmDelete(plan: Plan) {
    deletingPlan.value = plan;
}

function deletePlan() {
    if (!deletingPlan.value) return;
    router.delete(plansRoute.destroy.url({ plan: deletingPlan.value.id }), {
        onFinish: () => (deletingPlan.value = null),
    });
}

function restorePlan(plan: Plan) {
    router.post(plansRoute.restore.url({ plan: plan.id }));
}

function formatPrice(amount: number, currency: string) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency }).format(amount);
}
</script>

<template>
    <StaffLayout title="Subscription Plans">
        <Head title="Subscription Plans" />

        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Subscription Plans</h1>
                    <p class="text-sm text-muted-foreground">Manage platform subscription tiers available to schools.</p>
                </div>
                <Button as-child>
                    <Link :href="plansRoute.create.url()">
                        <Plus class="mr-2 h-4 w-4" />
                        New Plan
                    </Link>
                </Button>
            </div>

            <!-- Stats row -->
            <div class="grid gap-4 sm:grid-cols-3">
                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Plans</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-2xl font-bold">{{ plans.length }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Active Plans</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-2xl font-bold">{{ plans.filter(p => p.is_active && !p.deleted_at).length }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Subscriptions</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-2xl font-bold">{{ plans.reduce((sum, p) => sum + p.subscriptions_count, 0) }}</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Table -->
            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Plan</TableHead>
                                <TableHead>Monthly</TableHead>
                                <TableHead>Termly</TableHead>
                                <TableHead>Annual</TableHead>
                                <TableHead>Max Arms</TableHead>
                                <TableHead>Modules</TableHead>
                                <TableHead>Subscribers</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="w-12"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="plan in plans"
                                :key="plan.id"
                                :class="{ 'opacity-50': plan.deleted_at }"
                            >
                                <TableCell>
                                    <div class="flex items-center gap-2">
                                        <CreditCard class="h-4 w-4 text-muted-foreground" />
                                        <div>
                                            <p class="font-medium">{{ plan.name }}</p>
                                            <p v-if="plan.is_featured" class="text-xs text-primary">Featured</p>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell class="font-mono text-sm">
                                    {{ formatPrice(plan.prices?.monthly ?? 0, plan.currency) }}/mo
                                </TableCell>
                                <TableCell class="font-mono text-sm">
                                    {{ formatPrice(plan.prices?.termly ?? 0, plan.currency) }}/term
                                </TableCell>
                                <TableCell class="font-mono text-sm">
                                    {{ formatPrice(plan.prices?.annual ?? 0, plan.currency) }}/yr
                                </TableCell>
                                <TableCell>
                                    {{ plan.limits?.class_arms ?? '∞' }}
                                </TableCell>
                                <TableCell>
                                    <Badge variant="secondary">{{ plan.modules_count }}</Badge>
                                </TableCell>
                                <TableCell>
                                    <Badge variant="secondary">{{ plan.subscriptions_count }}</Badge>
                                </TableCell>
                                <TableCell>
                                    <Badge v-if="plan.deleted_at" variant="destructive">Archived</Badge>
                                    <Badge v-else-if="plan.is_active" variant="default" class="bg-green-500 hover:bg-green-600">Active</Badge>
                                    <Badge v-else variant="secondary">Inactive</Badge>
                                </TableCell>
                                <TableCell>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger as-child>
                                            <Button variant="ghost" size="icon" class="h-8 w-8">
                                                <MoreHorizontal class="h-4 w-4" />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            <DropdownMenuItem v-if="!plan.deleted_at" as-child>
                                                <Link :href="plansRoute.edit.url({ plan: plan.id })" class="flex items-center gap-2">
                                                    <Pencil class="h-4 w-4" /> Edit
                                                </Link>
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator v-if="!plan.deleted_at" />
                                            <DropdownMenuItem
                                                v-if="!plan.deleted_at"
                                                class="text-destructive focus:text-destructive"
                                                @click="confirmDelete(plan)"
                                            >
                                                <Trash2 class="mr-2 h-4 w-4" /> Archive
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                v-if="plan.deleted_at"
                                                @click="restorePlan(plan)"
                                            >
                                                <RotateCcw class="mr-2 h-4 w-4" /> Restore
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="plans.length === 0">
                                <TableCell colspan="8" class="py-12 text-center text-muted-foreground">
                                    No plans yet. Create your first plan.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>

        <!-- Delete confirm dialog -->
        <AlertDialog :open="!!deletingPlan" @update:open="val => !val && (deletingPlan = null)">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Archive "{{ deletingPlan?.name }}"?</AlertDialogTitle>
                    <AlertDialogDescription>
                        The plan will be archived and hidden from school sign-ups. Existing subscriptions are unaffected.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction class="bg-destructive hover:bg-destructive/90" @click="deletePlan">
                        Archive
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </StaffLayout>
</template>
