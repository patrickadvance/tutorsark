<template>
    <SchoolLayout container title="Bank Accounts" :breadcrumbs="breadcrumbs" class="space-y-4">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">School Bank Accounts</h2>
                <p class="text-muted-foreground">Bank accounts that students can pay fees into</p>
            </div>
            <Button @click="openAddDialog">
                <Plus class="mr-2 h-4 w-4" />
                Add Account
            </Button>
        </div>

        <!-- Empty state -->
        <div v-if="accounts.length === 0" class="rounded-xl border py-16 text-center text-sm text-muted-foreground">
            No bank accounts added yet.
        </div>

        <!-- Table -->
        <div v-else class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Bank</TableHead>
                        <TableHead>Account Name</TableHead>
                        <TableHead>Account Number</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="account in accounts" :key="account.uuid">
                        <TableCell class="font-medium">{{ account.bank_name }}</TableCell>
                        <TableCell>{{ account.account_name }}</TableCell>
                        <TableCell class="font-mono text-sm">{{ account.account_number }}</TableCell>
                        <TableCell>
                            <Badge :variant="account.is_active ? 'default' : 'secondary'">
                                {{ account.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </TableCell>
                        <TableCell class="text-right">
                            <Button
                                v-if="account.is_active"
                                variant="outline"
                                size="sm"
                                @click="deactivate(account.uuid)"
                            >
                                Deactivate
                            </Button>
                            <span v-else class="text-xs text-muted-foreground">—</span>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </SchoolLayout>

    <!-- Add Account Dialog -->
    <Dialog v-model:open="addDialog">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Add Bank Account</DialogTitle>
                <DialogDescription>
                    Add a school bank account. Accounts cannot be edited — only deactivated.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="bank-name">Bank Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="bank-name"
                        v-model="form.bank_name"
                        placeholder="e.g. First Bank Nigeria"
                        :class="{ 'border-destructive': form.errors.bank_name }"
                    />
                    <p v-if="form.errors.bank_name" class="text-xs text-destructive">{{ form.errors.bank_name }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="account-name">Account Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="account-name"
                        v-model="form.account_name"
                        placeholder="e.g. Sunrise Academy Ltd"
                        :class="{ 'border-destructive': form.errors.account_name }"
                    />
                    <p v-if="form.errors.account_name" class="text-xs text-destructive">{{ form.errors.account_name }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="account-number">Account Number <span class="text-destructive">*</span></Label>
                    <Input
                        id="account-number"
                        v-model="form.account_number"
                        placeholder="e.g. 0123456789"
                        :class="{ 'border-destructive': form.errors.account_number }"
                    />
                    <p v-if="form.errors.account_number" class="text-xs text-destructive">{{ form.errors.account_number }}</p>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="addDialog = false"
                        :disabled="form.processing"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        :disabled="form.processing || !form.bank_name || !form.account_name || !form.account_number"
                    >
                        {{ form.processing ? 'Saving…' : 'Add Account' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import {
    index as bankAccountsIndex,
    store as storeBankAccount,
    deactivate as deactivateAccount,
} from '@/routes/school/finance-management/bank-accounts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';

interface BankAccountRow {
    uuid: string;
    bank_name: string;
    account_name: string;
    account_number: string;
    is_active: boolean;
}

interface Props {
    accounts: BankAccountRow[];
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Finance Management', href: '/finance-management/bank-accounts' },
    { title: 'Bank Accounts', href: bankAccountsIndex.url() },
];

// ── Add dialog ────────────────────────────────────────────────────────────────

const addDialog = ref(false);

const form = useForm({
    bank_name:      '',
    account_name:   '',
    account_number: '',
});

const openAddDialog = () => {
    form.reset();
    addDialog.value = true;
};

const submit = () => {
    form.post(storeBankAccount.url(), {
        preserveScroll: true,
        onSuccess: () => {
            addDialog.value = false;
            form.reset();
        },
    });
};

// ── Deactivate ────────────────────────────────────────────────────────────────

const deactivate = (uuid: string) => {
    useForm({}).patch(deactivateAccount.url({ bankAccount: uuid }), {
        preserveScroll: true,
    });
};
</script>
