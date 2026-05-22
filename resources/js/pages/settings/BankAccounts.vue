<script setup lang="ts">
import { index as bankAccountsIndex, store as storeBankAccount, deactivate as deactivateAccount } from '@/routes/settings/bank-accounts';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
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
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';

interface BankAccountRow {
    uuid: string;
    bank_name: string;
    account_name: string;
    account_number: string;
    is_active: boolean;
    created_at: string;
}

interface Props {
    accounts: BankAccountRow[];
}

defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Bank Accounts', href: bankAccountsIndex.url() },
];

// ── Add account dialog ────────────────────────────────────────────────────────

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

const deactivateDialogOpen = ref(false);
const accountToDeactivate = ref<string | null>(null);

const openDeactivateDialog = (uuid: string) => {
    accountToDeactivate.value = uuid;
    deactivateDialogOpen.value = true;
};

const confirmDeactivate = () => {
    if (!accountToDeactivate.value) return;
    useForm({}).patch(deactivateAccount.url({ bankAccount: accountToDeactivate.value }), {
        preserveScroll: true,
        onFinish: () => {
            deactivateDialogOpen.value = false;
            accountToDeactivate.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Bank Accounts" />
        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Bank Accounts"
                    description="Bank accounts linked to your profile. Accounts cannot be edited or deleted — only deactivated."
                />
                <Separator />

                <div class="flex justify-end">
                    <Button size="sm" @click="openAddDialog">
                        <Plus class="mr-2 h-4 w-4" />
                        Add Account
                    </Button>
                </div>

                <div v-if="accounts.length === 0" class="rounded-xl border py-12 text-center text-sm text-muted-foreground">
                    No bank accounts added yet.
                </div>

                <div v-else class="overflow-hidden rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Bank</TableHead>
                                <TableHead>Account Name</TableHead>
                                <TableHead>Account Number</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="w-24" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="account in accounts" :key="account.uuid">
                                <TableCell class="font-medium">{{ account.bank_name }}</TableCell>
                                <TableCell>{{ account.account_name }}</TableCell>
                                <TableCell class="font-mono">{{ account.account_number }}</TableCell>
                                <TableCell>
                                    <Badge :variant="account.is_active ? 'default' : 'secondary'">
                                        {{ account.is_active ? 'Active' : 'Inactive' }}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <Button
                                        v-if="account.is_active"
                                        variant="ghost"
                                        size="sm"
                                        class="text-muted-foreground"
                                        @click="openDeactivateDialog(account.uuid)"
                                    >
                                        Deactivate
                                    </Button>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>

    <!-- Deactivate Confirmation -->
    <AlertDialog v-model:open="deactivateDialogOpen">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Deactivate bank account?</AlertDialogTitle>
                <AlertDialogDescription>
                    This action cannot be undone. The account will be marked inactive and can no longer be used.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancel</AlertDialogCancel>
                <AlertDialogAction @click="confirmDeactivate">Deactivate</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>

    <!-- Add Account Dialog -->
    <Dialog v-model:open="addDialog">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Add Bank Account</DialogTitle>
                <DialogDescription>
                    Once added, bank account details cannot be changed. You can only deactivate an account.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="bank-name">Bank Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="bank-name"
                        v-model="form.bank_name"
                        placeholder="e.g. First Bank"
                        :class="{ 'border-destructive': form.errors.bank_name }"
                    />
                    <p v-if="form.errors.bank_name" class="text-xs text-destructive">{{ form.errors.bank_name }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="account-name">Account Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="account-name"
                        v-model="form.account_name"
                        placeholder="e.g. John Doe"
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
                    <Button type="button" variant="outline" @click="addDialog = false" :disabled="form.processing">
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
