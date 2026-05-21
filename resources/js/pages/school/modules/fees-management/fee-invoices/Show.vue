<template>
    <SchoolLayout
        container
        :title="`Invoice – ${invoice.student?.name ?? 'Student'}`"
        :breadcrumbs="breadcrumbs"
    >
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">
                            {{ invoice.student?.name ?? 'Student' }}
                        </h2>
                        <Badge :variant="statusVariant(invoice.status)" class="capitalize">
                            {{ invoice.status_label }}
                        </Badge>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-sm text-muted-foreground">
                        <span v-if="invoice.invoice_number" class="font-mono font-semibold text-foreground">{{ invoice.invoice_number }}</span>
                        <span v-if="invoice.invoice_number" class="opacity-40">·</span>
                        <span v-if="invoice.academic_class">{{ invoice.academic_class.name }}</span>
                        <span v-if="invoice.session" class="opacity-40">·</span>
                        <span v-if="invoice.session">{{ invoice.session.name }}</span>
                        <span v-if="invoice.term" class="opacity-40">·</span>
                        <span v-if="invoice.term">{{ invoice.term.name }}</span>
                        <template v-if="invoice.due_date">
                            <span class="opacity-40">·</span>
                            <span :class="isDueOverdue ? 'text-destructive font-semibold' : ''">
                                Due {{ invoice.due_date }}
                            </span>
                        </template>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <Button
                        size="sm"
                        :disabled="invoice.status === 'paid' || invoice.status === 'cancelled'"
                        @click="openPaymentDialog"
                    >
                        <Plus class="mr-1.5 h-3.5 w-3.5" />
                        Record Payment
                    </Button>
                    <Button
                        v-if="Number(invoice.overpaid_amount) > 0"
                        size="sm"
                        variant="outline"
                        @click="openRefundDialog"
                    >
                        <RotateCcw class="mr-1.5 h-3.5 w-3.5" />
                        Request Refund
                    </Button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Total Charged</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums">{{ formatAmount(invoice.total_charged) }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Total Paid</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-green-600">{{ formatAmount(invoice.total_paid) }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Balance Due</p>
                        <p
                            class="mt-1 font-mono text-xl font-bold tabular-nums"
                            :class="Number(invoice.balance) > 0 ? 'text-destructive' : 'text-green-600'"
                        >
                            {{ formatAmount(invoice.balance) }}
                        </p>
                    </CardContent>
                </Card>
                <Card :class="totalHistoricalOverpaid <= 0 ? 'opacity-40' : ''">
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Total Overpaid</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-amber-600">{{ formatAmount(totalHistoricalOverpaid) }}</p>
                    </CardContent>
                </Card>
                <Card :class="totalRefunded <= 0 ? 'opacity-40' : ''">
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Total Refunded</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-blue-600">{{ formatAmount(totalRefunded) }}</p>
                    </CardContent>
                </Card>
                <Card :class="Number(invoice.overpaid_amount) <= 0 ? 'opacity-40' : ''">
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Overpaid Balance</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-amber-600">{{ formatAmount(invoice.overpaid_amount) }}</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Tabs -->
            <Tabs v-model="activeTab" class="space-y-0">
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-1">
                        <TabsList class="h-11 gap-0 bg-transparent p-0">
                            <TabsTrigger
                                value="fees"
                                class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm gap-1.5 data-[state=active]:border-primary data-[state=active]:shadow-none"
                            >
                                <BadgeDollarSign class="mr-1.5 h-3.5 w-3.5 inline" />
                                Fee Items
                                <Badge variant="secondary" class="h-4 px-1.5 text-[10px]">{{ studentFees.length }}</Badge>
                            </TabsTrigger>
                            <TabsTrigger
                                value="payments"
                                class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm gap-1.5 data-[state=active]:border-primary data-[state=active]:shadow-none"
                            >
                                <CreditCard class="mr-1.5 h-3.5 w-3.5 inline" />
                                Payments
                                <Badge variant="secondary" class="h-4 px-1.5 text-[10px]">{{ payments.length }}</Badge>
                            </TabsTrigger>
                            <TabsTrigger
                                value="refunds"
                                class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm gap-1.5 data-[state=active]:border-primary data-[state=active]:shadow-none"
                            >
                                <RotateCcw class="mr-1.5 h-3.5 w-3.5 inline" />
                                Refunds
                                <Badge
                                    :variant="refunds.some(r => r.status === 'pending') ? 'destructive' : 'secondary'"
                                    class="h-4 px-1.5 text-[10px]"
                                >{{ refunds.length }}</Badge>
                            </TabsTrigger>
                        </TabsList>
                    </div>

                <!-- Fee Items Tab -->
                <TabsContent value="fees" class="m-0">
                    <div class="">
                            <div v-if="studentFees.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                                No fees assigned yet.
                            </div>
                            <Table v-else>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Fee Type</TableHead>
                                        <TableHead>Type</TableHead>
                                        <TableHead class="text-right">Amount</TableHead>
                                        <TableHead class="hidden lg:table-cell text-right">Discount</TableHead>
                                        <TableHead class="text-right">Net</TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="fee in studentFees" :key="fee.uuid">
                                        <TableCell class="font-medium">{{ fee.fee_type ?? '—' }}</TableCell>
                                        <TableCell>
                                            <Badge v-if="fee.is_optional" variant="secondary" class="text-xs">Optional</Badge>
                                            <span v-else class="text-xs text-muted-foreground">Mandatory</span>
                                        </TableCell>
                                        <TableCell class="text-right font-mono">{{ formatAmount(fee.amount) }}</TableCell>
                                        <TableCell class="hidden lg:table-cell text-right font-mono">
                                            <span v-if="Number(fee.discount_amount) > 0" class="text-green-600">
                                                -{{ formatAmount(fee.discount_amount) }}
                                            </span>
                                            <span v-else class="text-muted-foreground">—</span>
                                        </TableCell>
                                        <TableCell class="text-right font-mono font-medium">
                                            {{ formatAmount(netOf(fee)) }}
                                        </TableCell>
                                        <TableCell>
                                            <Badge v-if="fee.is_waived" variant="outline" class="text-xs">Waived</Badge>
                                            <span v-else class="text-xs text-muted-foreground">Active</span>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                            <div v-if="invoice.notes" class="border-t px-4 py-3 text-sm">
                                <span class="text-muted-foreground">Notes: </span>{{ invoice.notes }}
                            </div>
                    </div>
                </TabsContent>

                <!-- Payments Tab -->
                <TabsContent value="payments" class="m-0">
                    <div>
                            <div v-if="payments.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                                No payments recorded yet.
                            </div>
                            <Table v-else>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Date</TableHead>
                                        <TableHead>Channel</TableHead>
                                        <TableHead class="hidden md:table-cell">Receipt No.</TableHead>
                                        <TableHead class="hidden lg:table-cell">Reference</TableHead>
                                        <TableHead class="text-right">Amount</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="p in payments" :key="p.uuid">
                                        <TableCell class="text-sm">{{ p.paid_at }}</TableCell>
                                        <TableCell class="text-sm capitalize">{{ p.channel_label }}</TableCell>
                                        <TableCell class="hidden md:table-cell font-mono text-sm text-muted-foreground">
                                            {{ p.receipt_number ?? '—' }}
                                        </TableCell>
                                        <TableCell class="hidden lg:table-cell font-mono text-sm text-muted-foreground">
                                            {{ p.reference_number ?? '—' }}
                                        </TableCell>
                                        <TableCell class="text-right font-mono text-sm font-semibold"
                                            :class="p.status === 'confirmed' ? 'text-green-600' : 'text-muted-foreground'">
                                            {{ formatAmount(p.amount) }}
                                        </TableCell>
                                        <TableCell>
                                            <Badge :variant="paymentStatusVariant(p.status)" class="text-xs capitalize">
                                                {{ p.status_label }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <Link :href="showPaymentRoute.url({ payment: p.uuid })">
                                                <Button
                                                    size="sm"
                                                    :variant="p.status === 'pending' ? 'default' : 'ghost'"
                                                    class="h-7 text-xs"
                                                >
                                                    {{ p.status === 'pending' ? 'Confirm' : 'View' }}
                                                </Button>
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                    </div>
                </TabsContent>

                <!-- Refunds Tab -->
                <TabsContent value="refunds" class="m-0">
                    <div>
                            <div v-if="refunds.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                                <p>No refund requests yet.</p>
                                <p v-if="Number(invoice.overpaid_amount) <= 0" class="mt-1 text-xs">
                                    Refunds are only available when the invoice is overpaid.
                                </p>
                            </div>
                            <Table v-else>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Date</TableHead>
                                        <TableHead>Requested By</TableHead>
                                        <TableHead>Reason</TableHead>
                                        <TableHead>Destination Account</TableHead>
                                        <TableHead class="text-right">Amount</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Transfer Details</TableHead>
                                        <TableHead>Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="r in refunds" :key="r.uuid">
                                        <TableCell class="text-sm whitespace-nowrap">{{ r.created_at }}</TableCell>
                                        <TableCell class="text-sm">{{ r.requested_by ?? '—' }}</TableCell>
                                        <TableCell class="max-w-[180px] text-sm">
                                            <p class="truncate" :title="r.reason">{{ r.reason }}</p>
                                            <p v-if="r.notes" class="truncate text-xs text-muted-foreground" :title="r.notes">{{ r.notes }}</p>
                                        </TableCell>
                                        <TableCell class="text-sm">
                                            <template v-if="r.bank_account">
                                                <p class="text-xs font-medium">{{ r.bank_account.bank_name }}</p>
                                                <p class="font-mono text-xs text-muted-foreground">{{ r.bank_account.account_number }}</p>
                                                <p class="text-xs text-muted-foreground">{{ r.bank_account.account_name }}</p>
                                            </template>
                                            <span v-else class="text-muted-foreground">—</span>
                                        </TableCell>
                                        <TableCell class="whitespace-nowrap text-right font-mono text-sm font-semibold text-amber-600">
                                            {{ formatAmount(r.amount) }}
                                        </TableCell>
                                        <TableCell>
                                            <button
                                                class="cursor-pointer"
                                                @click="openHistoryDialog(r)"
                                                title="View status history"
                                            >
                                                <Badge :variant="refundStatusVariant(r.status)" class="text-xs capitalize hover:opacity-80">
                                                    {{ r.status_label }}
                                                </Badge>
                                            </button>
                                        </TableCell>
                                        <TableCell class="text-sm">
                                            <template v-if="r.transfer_reference">
                                                <p class="font-mono text-xs font-medium">{{ r.transfer_reference }}</p>
                                                <template v-if="r.transfer_bank">
                                                    <p class="text-xs font-medium">{{ r.transfer_bank.bank_name }}</p>
                                                    <p class="font-mono text-xs text-muted-foreground">{{ r.transfer_bank.account_number }}</p>
                                                    <p class="text-xs text-muted-foreground">{{ r.transfer_bank.account_name }}</p>
                                                </template>
                                            </template>
                                            <span v-else class="text-xs text-muted-foreground">—</span>
                                        </TableCell>
                                        <TableCell>
                                            <div class="flex items-center gap-1">
                                                <Button
                                                    v-if="r.status === 'pending'"
                                                    size="sm"
                                                    variant="outline"
                                                    class="h-7 text-xs"
                                                    @click="openApproveDialog(r.uuid)"
                                                >
                                                    Approve
                                                </Button>
                                                <Button
                                                    v-if="r.status === 'pending'"
                                                    size="sm"
                                                    variant="destructive"
                                                    class="h-7 text-xs"
                                                    @click="openRejectDialog(r.uuid)"
                                                >
                                                    Reject
                                                </Button>
                                                <Button
                                                    v-if="r.status === 'approved'"
                                                    size="sm"
                                                    class="h-7 text-xs"
                                                    @click="openProcessDialog(r.uuid)"
                                                >
                                                    Mark Processed
                                                </Button>
                                                <span v-if="r.status === 'processed' || r.status === 'rejected'" class="text-xs text-muted-foreground">—</span>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                    </div>
                </TabsContent>
                </div>
            </Tabs>
        </div>
    </SchoolLayout>

    <!-- Record Payment Dialog -->
    <Dialog v-model:open="paymentDialog">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Record Payment</DialogTitle>
                <DialogDescription>
                    Record a payment for {{ invoice.student?.name }}'s {{ invoice.term?.name }} invoice.
                    Outstanding balance: <strong>{{ formatAmount(invoice.balance) }}</strong>
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitPayment" class="space-y-4 w-full min-w-0">
                <!-- Amount -->
                <div class="space-y-1.5">
                    <Label for="pay-amount">Amount <span class="text-destructive">*</span></Label>
                    <Input
                        id="pay-amount"
                        v-model="paymentForm.amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        placeholder="0.00"
                        :class="{ 'border-destructive': paymentForm.errors.amount }"
                    />
                    <p v-if="paymentForm.errors.amount" class="text-xs text-destructive">
                        {{ paymentForm.errors.amount }}
                    </p>
                </div>

                <!-- Channel -->
                <div class="space-y-1.5">
                    <Label>Payment Channel <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="paymentForm.channel"
                        @update:model-value="(v) => (paymentForm.channel = String(v ?? ''))"
                    >
                        <SelectTrigger :class="{ 'border-destructive': paymentForm.errors.channel }">
                            <SelectValue placeholder="Select channel" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="m in paymentMethods" :key="m.value" :value="m.value">
                                {{ m.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="paymentForm.errors.channel" class="text-xs text-destructive">
                        {{ paymentForm.errors.channel }}
                    </p>
                </div>

                <!-- Bank account -->
                <div class="space-y-1.5">
                    <Label>Bank Account <span class="text-destructive">*</span></Label>
                    <Select
                        :model-value="paymentForm.bank_account_id ? String(paymentForm.bank_account_id) : ''"
                        @update:model-value="(v) => (paymentForm.bank_account_id = v ? Number(v) : '')"
                    >
                        <SelectTrigger :class="{ 'border-destructive': paymentForm.errors.bank_account_id }">
                            <SelectValue placeholder="Select account" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="a in bankAccounts" :key="a.id" :value="String(a.id)">
                                {{ a.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="paymentForm.errors.bank_account_id" class="text-xs text-destructive">
                        {{ paymentForm.errors.bank_account_id }}
                    </p>
                </div>

                <!-- Payment date -->
                <div class="space-y-1.5">
                    <Label for="pay-date">Payment Date <span class="text-destructive">*</span></Label>
                    <Input
                        id="pay-date"
                        v-model="paymentForm.paid_at"
                        type="datetime-local"
                        :max="nowDateTime"
                        :class="{ 'border-destructive': paymentForm.errors.paid_at }"
                    />
                    <p v-if="paymentForm.errors.paid_at" class="text-xs text-destructive">
                        {{ paymentForm.errors.paid_at }}
                    </p>
                </div>

                <!-- Reference number -->
                <div class="space-y-1.5">
                    <Label for="pay-ref">Reference Number <span class="text-destructive">*</span></Label>
                    <Input
                        id="pay-ref"
                        v-model="paymentForm.reference_number"
                        placeholder="e.g. Bank teller / cheque / POS ref"
                        :class="{ 'border-destructive': paymentForm.errors.reference_number }"
                    />
                    <p v-if="paymentForm.errors.reference_number" class="text-xs text-destructive">
                        {{ paymentForm.errors.reference_number }}
                    </p>
                </div>

                <!-- Notes -->
                <div class="space-y-1.5">
                    <Label for="pay-notes">Notes</Label>
                    <Textarea
                        id="pay-notes"
                        v-model="paymentForm.notes"
                        placeholder="Optional notes…"
                        :rows="2"
                        class="resize-none"
                    />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="paymentDialog = false"
                        :disabled="paymentForm.processing"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        :disabled="paymentForm.processing || !paymentForm.channel || !paymentForm.paid_at || !paymentForm.bank_account_id || !paymentForm.reference_number"
                    >
                        {{ paymentForm.processing ? 'Saving…' : 'Record Payment' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Request Refund Dialog -->
    <Dialog v-model:open="refundDialog">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Request Refund</DialogTitle>
                <DialogDescription>
                    Request a refund for the overpaid amount on this invoice.
                    Maximum refundable: <strong>{{ formatAmount(invoice.overpaid_amount) }}</strong>
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitRefund" class="space-y-4 w-full min-w-0">
                <!-- Amount -->
                <div class="space-y-1.5">
                    <Label for="ref-amount">Amount <span class="text-destructive">*</span></Label>
                    <Input
                        id="ref-amount"
                        v-model="refundForm.amount"
                        type="number"
                        min="0.01"
                        :max="invoice.overpaid_amount"
                        step="0.01"
                        placeholder="0.00"
                        :class="{ 'border-destructive': refundForm.errors.amount }"
                    />
                    <p class="text-xs text-muted-foreground">Max: {{ formatAmount(invoice.overpaid_amount) }}</p>
                    <p v-if="refundForm.errors.amount" class="text-xs text-destructive">{{ refundForm.errors.amount }}</p>
                </div>

                <!-- Reason -->
                <div class="space-y-1.5">
                    <Label for="ref-reason">Reason <span class="text-destructive">*</span></Label>
                    <Textarea
                        id="ref-reason"
                        v-model="refundForm.reason"
                        placeholder="Explain why this refund is needed…"
                        :rows="3"
                        class="resize-none"
                        :class="{ 'border-destructive': refundForm.errors.reason }"
                    />
                    <p v-if="refundForm.errors.reason" class="text-xs text-destructive">{{ refundForm.errors.reason }}</p>
                </div>

                <!-- Bank Account -->
                <div class="space-y-1.5">
                    <Label for="ref-bank-account">Bank Account <span class="text-destructive">*</span></Label>
                    <Select v-model="refundForm.bank_account_id">
                        <SelectTrigger id="ref-bank-account" :class="{ 'border-destructive': refundForm.errors.bank_account_id }">
                            <SelectValue placeholder="Select a bank account" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="acct in userBankAccounts" :key="acct.id" :value="String(acct.id)">
                                {{ acct.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="refundForm.errors.bank_account_id" class="text-xs text-destructive">{{ refundForm.errors.bank_account_id }}</p>
                    <p v-if="userBankAccounts.length === 0" class="text-xs text-amber-600">
                        No bank accounts registered. The student must add a bank account in their settings first.
                    </p>
                </div>

                <!-- Notes -->
                <div class="space-y-1.5">
                    <Label for="ref-notes">Notes</Label>
                    <Textarea
                        id="ref-notes"
                        v-model="refundForm.notes"
                        placeholder="Optional notes…"
                        :rows="2"
                        class="resize-none"
                    />
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="refundDialog = false" :disabled="refundForm.processing">
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        :disabled="refundForm.processing || !refundForm.amount || !refundForm.reason || !refundForm.bank_account_id"
                    >
                        {{ refundForm.processing ? 'Submitting…' : 'Submit Request' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Approve Refund Dialog -->
    <Dialog v-model:open="approveDialog">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Approve Refund</DialogTitle>
                <DialogDescription>
                    Are you sure you want to approve this refund request? The student will be notified and the refund will be processed to their bank account.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="approveDialog = false" :disabled="approvingRefund">
                    Cancel
                </Button>
                <Button @click="confirmApproveRefund" :disabled="approvingRefund">
                    {{ approvingRefund ? 'Approving…' : 'Approve Refund' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Mark Processed Dialog -->
    <Dialog v-model:open="processDialog">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Mark Refund as Processed</DialogTitle>
                <DialogDescription>
                    Enter the transfer details confirming the money has been sent to the student.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitProcess" class="space-y-4 w-full min-w-0">
                <div class="space-y-1.5">
                    <Label for="proc-ref">Transfer Reference <span class="text-destructive">*</span></Label>
                    <Input
                        id="proc-ref"
                        v-model="processForm.transfer_reference"
                        placeholder="e.g. TRF2026040500123"
                        :class="{ 'border-destructive': processForm.errors.transfer_reference }"
                    />
                    <p v-if="processForm.errors.transfer_reference" class="text-xs text-destructive">{{ processForm.errors.transfer_reference }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="proc-bank">School Bank Account <span class="text-destructive">*</span></Label>
                    <Select v-model="processForm.transfer_bank_id">
                        <SelectTrigger id="proc-bank" :class="{ 'border-destructive': processForm.errors.transfer_bank_id }">
                            <SelectValue placeholder="Select bank account" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="acct in bankAccounts" :key="acct.id" :value="String(acct.id)">
                                {{ acct.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="processForm.errors.transfer_bank_id" class="text-xs text-destructive">{{ processForm.errors.transfer_bank_id }}</p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="processDialog = false" :disabled="processForm.processing">
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="processForm.processing || !processForm.transfer_reference || !processForm.transfer_bank_id">
                        {{ processForm.processing ? 'Saving…' : 'Confirm Processed' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Reject Refund Dialog -->
    <Dialog v-model:open="rejectDialog">
        <DialogContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Reject Refund</DialogTitle>
                <DialogDescription>Provide a reason for rejecting this refund request.</DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitReject" class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="rej-reason">Rejection Reason <span class="text-destructive">*</span></Label>
                    <Textarea
                        id="rej-reason"
                        v-model="rejectForm.rejection_reason"
                        placeholder="Explain why this refund is being rejected…"
                        :rows="3"
                        class="resize-none"
                        :class="{ 'border-destructive': rejectForm.errors.rejection_reason }"
                    />
                    <p v-if="rejectForm.errors.rejection_reason" class="text-xs text-destructive">{{ rejectForm.errors.rejection_reason }}</p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="rejectDialog = false" :disabled="rejectForm.processing">
                        Cancel
                    </Button>
                    <Button type="submit" variant="destructive" :disabled="rejectForm.processing || !rejectForm.rejection_reason">
                        {{ rejectForm.processing ? 'Rejecting…' : 'Reject Refund' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
    <!-- Status History Dialog -->
    <Dialog v-model:open="historyDialog">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Refund Status History</DialogTitle>
                <DialogDescription>
                    <span class="font-semibold text-amber-600">{{ formatAmount(selectedRefund?.amount ?? '0') }}</span>
                    <span v-if="selectedRefund?.reason"> — {{ selectedRefund.reason }}</span>
                </DialogDescription>
            </DialogHeader>
            <div class="space-y-0 py-2 max-h-80 overflow-y-auto">
                <div
                    v-for="(sc, i) in selectedRefund?.status_history"
                    :key="i"
                    class="flex gap-3"
                >
                    <div class="flex flex-col items-center">
                        <div
                            class="mt-1 h-2.5 w-2.5 rounded-full shrink-0"
                            :class="historyDotClass(sc.to)"
                        />
                        <div
                            v-if="i < (selectedRefund?.status_history?.length ?? 0) - 1"
                            class="mt-1 w-px flex-1 bg-border"
                        />
                    </div>
                    <div class="pb-4 min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <Badge :variant="refundStatusVariant(sc.to)" class="text-xs capitalize">{{ sc.to }}</Badge>
                            <span class="text-xs text-muted-foreground">{{ sc.changed_at }}</span>
                        </div>
                        <p v-if="sc.changed_by" class="mt-0.5 text-xs text-muted-foreground">by {{ sc.changed_by }}</p>
                        <p v-if="sc.reason" class="mt-1 text-xs italic text-foreground">{{ sc.reason }}</p>
                    </div>
                </div>
                <p v-if="!selectedRefund?.status_history?.length" class="py-6 text-center text-sm text-muted-foreground">
                    No status changes recorded yet.
                </p>
            </div>
            <DialogFooter>
                <Button variant="outline" @click="historyDialog = false">Close</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog></template>

<script setup lang="ts">
import {
    index as feeInvoicesIndex,
} from '@/routes/school/fees-management/fee-invoices';
import { store as storePayment } from '@/routes/school/fees-management/fee-invoices/payments';
import { show as showPaymentRoute } from '@/routes/school/fees-management/payments';
import { store as storeRefund, approve as approveRefundRoute, reject as rejectRefundRoute, process as processRefundRoute } from '@/routes/school/fees-management/fee-invoices/refunds';
import { Badge } from '@/components/ui/badge';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, useForm, router } from '@inertiajs/vue3';
import { BadgeDollarSign, CreditCard, Plus, RotateCcw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface StudentFeeRow {
    uuid: string;
    fee_type: string | null;
    is_optional: boolean;
    amount: string;
    discount_amount: string;
    discount_reason: string | null;
    is_waived: boolean;
    waive_reason: string | null;
}

interface PaymentRow {
    uuid: string;
    amount: string;
    channel: string;
    channel_label: string;
    paid_at: string;
    receipt_number: string | null;
    reference_number: string | null;
    recorded_by: string | null;
    notes: string | null;
    status: string;
    status_label: string;
    created_at: string;
}

interface Invoice {
    uuid: string;
    invoice_number: string | null;
    status: string;
    status_label: string;
    due_date: string | null;
    notes: string | null;
    created_at: string;
    student: { id: number; name: string } | null;
    academic_class: { uuid: string; name: string } | null;
    enrollment_uuid: string | null;
    session: { id: number; name: string } | null;
    term: { id: number; uuid: string; name: string } | null;
    total_charged: string;
    total_paid: string;
    balance: string;
    overpaid_amount: string;
}

interface RefundStatusChange {
    from: string;
    to: string;
    changed_by: string | null;
    reason: string | null;
    changed_at: string;
}

interface RefundRow {
    uuid: string;
    amount: string;
    reason: string;
    status: string;
    status_label: string;
    status_changed_by: string | null;
    status_at: string | null;
    rejection_reason: string | null;
    bank_account: { bank_name: string; account_number: string; account_name: string } | null;
    transfer_reference: string | null;
    transfer_bank: { bank_name: string; account_name: string; account_number: string } | null;
    notes: string | null;
    requested_by: string | null;
    created_at: string;
    status_history: RefundStatusChange[];
}

interface Props {
    invoice: Invoice;
    studentFees: StudentFeeRow[];
    payments: PaymentRow[];
    paymentMethods: { value: string; label: string }[];
    bankAccounts: { id: number; label: string }[];
    refunds: RefundRow[];
    userBankAccounts: { id: number; label: string }[];
}

const props = defineProps<Props>();

// ── Helpers ───────────────────────────────────────────────────────────────────

const todayDate = new Date().toISOString().split('T')[0];
const nowDateTime = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16);

const activeTab = ref(props.refunds.some(r => r.status === 'pending') ? 'refunds' : 'fees');

const totalRefunded = computed(() =>
    props.refunds
        .filter(r => r.status === 'processed')
        .reduce((sum, r) => sum + Number(r.amount), 0)
);

const totalHistoricalOverpaid = computed(() => Number(props.invoice.overpaid_amount) + totalRefunded.value);

const isDueOverdue = computed(() => {
    if (!props.invoice.due_date) return false;
    return new Date(props.invoice.due_date) < new Date(todayDate);
});

const formatAmount = (v: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(v));

const netOf = (fee: StudentFeeRow) =>
    (Number(fee.amount) - Number(fee.discount_amount)).toFixed(2);

const statusVariant = (s: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (s) {
        case 'paid':      return 'default';
        case 'partial':   return 'secondary';
        case 'pending':   return 'outline';
        case 'cancelled': return 'destructive';
        default:          return 'outline';
    }
};

const refundStatusVariant = (s: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (s) {
        case 'pending':   return 'secondary';
        case 'approved':  return 'outline';
        case 'rejected':  return 'destructive';
        case 'processed': return 'default';
        default:          return 'secondary';
    }
};

const paymentStatusVariant = (s: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (s) {
        case 'confirmed':  return 'default';
        case 'pending':    return 'secondary';
        case 'processing': return 'outline';
        case 'failed':     return 'destructive';
        case 'cancelled':  return 'destructive';
        case 'expired':    return 'destructive';
        default:           return 'outline';
    }
};

// ── Payment dialog ────────────────────────────────────────────────────────────

const paymentDialog = ref(false);

const paymentForm = useForm({
    fee_invoice_uuid: props.invoice.uuid,
    amount:           '',
    channel:          '',
    paid_at:          nowDateTime,
    bank_account_id:  '' as string | number,
    reference_number: '',
    notes:            '',
});

const openPaymentDialog = () => {
    paymentForm.reset();
    paymentForm.fee_invoice_uuid = props.invoice.uuid;
    paymentForm.paid_at = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    paymentDialog.value = true;
};

const submitPayment = () => {
    paymentForm.post(storePayment.url({ feeInvoice: props.invoice.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            paymentDialog.value = false;
            paymentForm.reset();
        },
    });
};

// ── Refund dialog ─────────────────────────────────────────────────────────────

const refundDialog = ref(false);

const refundForm = useForm({
    amount:          '',
    reason:          '',
    bank_account_id: '' as string | number,
    notes:           '',
});

const openRefundDialog = () => {
    refundForm.reset();
    refundDialog.value = true;
};

const submitRefund = () => {
    refundForm.post(storeRefund.url({ feeInvoice: props.invoice.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            refundDialog.value = false;
            refundForm.reset();
        },
    });
};

// ── Refund actions ─────────────────────────────────────────────────────────────

const approveDialog = ref(false);
const approvingRefundUuid = ref('');
const approvingRefund = ref(false);

const openApproveDialog = (refundUuid: string) => {
    approvingRefundUuid.value = refundUuid;
    approveDialog.value = true;
};

const confirmApproveRefund = () => {
    approvingRefund.value = true;
    router.patch(approveRefundRoute.url({ feeInvoice: props.invoice.uuid, feeRefund: approvingRefundUuid.value }), {}, {
        preserveScroll: true,
        onFinish: () => {
            approvingRefund.value = false;
            approveDialog.value = false;
        },
    });
};

const processDialog = ref(false);
const processingRefundUuid = ref('');

const processForm = useForm({
    transfer_reference: '',
    transfer_bank_id:   '' as string | number,
});

const openProcessDialog = (refundUuid: string) => {
    processingRefundUuid.value = refundUuid;
    processForm.reset();
    processDialog.value = true;
};

const submitProcess = () => {
    processForm.patch(processRefundRoute.url({ feeInvoice: props.invoice.uuid, feeRefund: processingRefundUuid.value }), {
        preserveScroll: true,
        onSuccess: () => {
            processDialog.value = false;
            processForm.reset();
        },
    });
};

// ── Reject dialog ─────────────────────────────────────────────────────────────

const rejectDialog = ref(false);
const rejectingRefundUuid = ref('');

const rejectForm = useForm({
    rejection_reason: '',
});

const openRejectDialog = (refundUuid: string) => {
    rejectingRefundUuid.value = refundUuid;
    rejectForm.reset();
    rejectDialog.value = true;
};

const submitReject = () => {
    rejectForm.patch(rejectRefundRoute.url({ feeInvoice: props.invoice.uuid, feeRefund: rejectingRefundUuid.value }), {
        preserveScroll: true,
        onSuccess: () => {
            rejectDialog.value = false;
            rejectForm.reset();
        },
    });
};

// ── Status History Dialog ─────────────────────────────────────────────────────
const historyDialog = ref(false);
const selectedRefund = ref<RefundRow | null>(null);

const openHistoryDialog = (r: RefundRow) => {
    selectedRefund.value = r;
    historyDialog.value = true;
};

const historyDotClass = (status: string): string => {
    switch (status) {
        case 'approved':  return 'bg-primary';
        case 'rejected':  return 'bg-destructive';
        case 'processed': return 'bg-green-500';
        default:          return 'bg-muted-foreground';
    }
};

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Fees Management', href: '/fees-management/fee-types' },
    { title: 'Fee Invoices', href: feeInvoicesIndex.url() },
    { title: props.invoice.student?.name ?? 'Invoice', href: '#' },
]);
</script>
