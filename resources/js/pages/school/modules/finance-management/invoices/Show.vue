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
                        <Badge :variant="typeVariant(invoice.type)" class="capitalize">
                            {{ invoice.type_label }}
                        </Badge>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-sm text-muted-foreground">
                        <span v-if="invoice.invoice_number" class="font-mono font-semibold text-foreground">{{ invoice.invoice_number }}</span>
                        <span v-if="invoice.invoice_number" class="opacity-40">·</span>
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
                        v-if="canRecordPayment"
                        size="sm"
                        :disabled="invoice.status === 'paid' || invoice.status === 'cancelled'"
                        @click="openPaymentDialog"
                    >
                        <Plus class="mr-1.5 h-3.5 w-3.5" />
                        Record Payment
                    </Button>
                    <Button
                        v-if="Number(invoice.available_for_refund) > 0"
                        size="sm"
                        variant="outline"
                        @click="openRefundDialog"
                    >
                        <RotateCcw class="mr-1.5 h-3.5 w-3.5" />
                        Request Refund
                    </Button>
                </div>
            </div>

            <!-- Summary Cards: 6 stats telling the full payment story -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                <!-- 1. Invoice total -->
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Total</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums">{{ formatAmount(invoice.total) }}</p>
                    </CardContent>
                </Card>

                <!-- 2. Gross confirmed payments -->
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Total Paid</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-green-600">{{ formatAmount(invoice.total_paid) }}</p>
                    </CardContent>
                </Card>

                <!-- 3. Remaining balance the student still owes -->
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

                <!-- 4. How much was overpaid (gross, before refunds) -->
                <Card :class="Number(invoice.overpaid_amount) <= 0 ? 'opacity-40' : ''">
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Overpaid</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-amber-600">{{ formatAmount(invoice.overpaid_amount) }}</p>
                    </CardContent>
                </Card>

                <!-- 5. How much has been refunded (approved + processed) -->
                <Card :class="Number(invoice.total_refunded) <= 0 ? 'opacity-40' : ''">
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Refunded</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-blue-600">{{ formatAmount(invoice.total_refunded) }}</p>
                    </CardContent>
                </Card>

                <!-- 6. Left to refund = overpaid − refunded (includes pending requests) -->
                <Card :class="Number(invoice.refund_balance) <= 0 ? 'opacity-40' : ''">
                    <CardContent class="p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Left to Refund</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-amber-600">{{ formatAmount(invoice.refund_balance) }}</p>
                        <p v-if="Number(invoice.pending_refund_total) > 0" class="mt-1 text-xs text-muted-foreground">
                            {{ formatAmount(invoice.pending_refund_total) }} pending
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Tabs -->
            <Tabs v-model="activeTab" class="space-y-0">
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-1">
                        <TabsList class="h-11 gap-0 bg-transparent p-0">
                            <TabsTrigger
                                value="items"
                                class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm gap-1.5 data-[state=active]:border-primary data-[state=active]:shadow-none"
                            >
                                <BadgeDollarSign class="mr-1.5 h-3.5 w-3.5 inline" />
                                Items
                                <Badge variant="secondary" class="h-4 px-1.5 text-[10px]">{{ items.length }}</Badge>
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

                    <!-- Items Tab -->
                    <TabsContent value="items" class="m-0">
                        <div>
                            <div v-if="items.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                                No items on this invoice.
                            </div>
                            <Table v-else>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Description</TableHead>
                                        <TableHead>Category</TableHead>
                                        <TableHead class="text-right">Amount</TableHead>
                                        <TableHead class="hidden lg:table-cell text-right">Discount</TableHead>
                                        <TableHead class="text-right">Net</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead v-if="canDiscount || canWaive" class="w-20">Actions</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="item in items" :key="item.uuid" :class="item.is_waived ? 'opacity-50' : ''">
                                        <TableCell class="font-medium">{{ item.title }}</TableCell>
                                        <TableCell>
                                            <Badge variant="outline" class="text-xs capitalize">{{ item.category_label }}</Badge>
                                        </TableCell>
                                        <TableCell class="text-right font-mono text-sm">{{ formatAmount(item.total_amount) }}</TableCell>
                                        <TableCell class="hidden lg:table-cell text-right font-mono text-sm">
                                            <span v-if="Number(item.discount_amount) > 0" class="text-green-600">
                                                -{{ formatAmount(item.discount_amount) }}
                                            </span>
                                            <span v-else class="text-muted-foreground">—</span>
                                        </TableCell>
                                        <TableCell class="text-right font-mono text-sm font-medium">
                                            <s v-if="item.is_waived" class="text-muted-foreground">{{ formatAmount(item.net_amount) }}</s>
                                            <span v-else>{{ formatAmount(item.net_amount) }}</span>
                                        </TableCell>
                                        <TableCell>
                                            <Badge v-if="item.is_waived" variant="outline" class="text-xs">Waived</Badge>
                                            <Badge v-else-if="Number(item.discount_amount) > 0" variant="secondary" class="text-xs">Discounted</Badge>
                                            <span v-else class="text-xs text-muted-foreground">Active</span>
                                        </TableCell>
                                        <TableCell v-if="canDiscount || canWaive">
                                            <div class="flex items-center gap-1">
                                                <Button
                                                    v-if="canDiscount && !item.is_waived"
                                                    variant="ghost"
                                                    size="icon"
                                                    class="h-7 w-7"
                                                    title="Apply Discount"
                                                    @click="openDiscountDialog(item)"
                                                >
                                                    <Percent class="h-3.5 w-3.5" />
                                                </Button>
                                                <Button
                                                    v-if="canWaive"
                                                    variant="ghost"
                                                    size="icon"
                                                    class="h-7 w-7"
                                                    :title="item.is_waived ? 'Un-waive' : 'Waive'"
                                                    @click="toggleWaive(item.uuid)"
                                                >
                                                    <MinusCircle class="h-3.5 w-3.5" />
                                                </Button>
                                            </div>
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
                                        <TableCell
                                            class="text-right font-mono text-sm font-semibold"
                                            :class="p.status === 'confirmed' ? 'text-green-600' : 'text-muted-foreground'"
                                        >
                                            {{ formatAmount(p.amount) }}
                                        </TableCell>
                                        <TableCell>
                                            <Badge :variant="paymentStatusVariant(p.status)" class="text-xs capitalize">
                                                {{ p.status_label }}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <Link :href="showPaymentRoute.url({ payment: p.uuid })">
                                                <Button variant="ghost" size="icon" class="h-8 w-8">
                                                    <Eye class="h-4 w-4" />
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
                                            <button class="cursor-pointer" @click="openHistoryDialog(r)" title="View status history">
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
                                                <Button v-if="r.status === 'pending'" size="sm" variant="outline" class="h-7 text-xs" @click="openApproveDialog(r.uuid)">Approve</Button>
                                                <Button v-if="r.status === 'pending'" size="sm" variant="destructive" class="h-7 text-xs" @click="openRejectDialog(r.uuid)">Reject</Button>
                                                <Button v-if="r.status === 'approved'" size="sm" class="h-7 text-xs" @click="openProcessDialog(r.uuid)">Mark Processed</Button>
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
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Record Payment</DialogTitle>
                <DialogDescription>
                    Record a payment for {{ invoice.student?.name }}'s invoice.
                    Outstanding balance: <strong>{{ formatAmount(invoice.balance) }}</strong>
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitPayment" class="space-y-4 w-full min-w-0">
                <div class="space-y-1.5">
                    <Label for="pay-amount">Amount <span class="text-destructive">*</span></Label>
                    <Input id="pay-amount" v-model="paymentForm.amount" type="number" min="0.01" step="0.01" placeholder="0.00" :class="{ 'border-destructive': paymentForm.errors.amount }" />
                    <p v-if="paymentForm.errors.amount" class="text-xs text-destructive">{{ paymentForm.errors.amount }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label>Payment Channel <span class="text-destructive">*</span></Label>
                    <Select :model-value="paymentForm.channel" @update:model-value="(v) => (paymentForm.channel = String(v ?? ''))">
                        <SelectTrigger :class="{ 'border-destructive': paymentForm.errors.channel }">
                            <SelectValue placeholder="Select channel" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="m in paymentMethods" :key="m.value" :value="m.value">{{ m.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="paymentForm.errors.channel" class="text-xs text-destructive">{{ paymentForm.errors.channel }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label>Bank Account <span class="text-destructive">*</span></Label>
                    <Select :model-value="paymentForm.bank_account_id ? String(paymentForm.bank_account_id) : ''" @update:model-value="(v) => (paymentForm.bank_account_id = v ? Number(v) : '')">
                        <SelectTrigger :class="{ 'border-destructive': paymentForm.errors.bank_account_id }">
                            <SelectValue placeholder="Select account" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="a in bankAccounts" :key="a.id" :value="String(a.id)">{{ a.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="paymentForm.errors.bank_account_id" class="text-xs text-destructive">{{ paymentForm.errors.bank_account_id }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="pay-date">Payment Date <span class="text-destructive">*</span></Label>
                    <Input id="pay-date" v-model="paymentForm.paid_at" type="datetime-local" :max="nowDateTime" :class="{ 'border-destructive': paymentForm.errors.paid_at }" />
                    <p v-if="paymentForm.errors.paid_at" class="text-xs text-destructive">{{ paymentForm.errors.paid_at }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="pay-ref">Reference Number <span class="text-destructive">*</span></Label>
                    <Input id="pay-ref" v-model="paymentForm.reference_number" placeholder="e.g. Bank teller / cheque / POS ref" :class="{ 'border-destructive': paymentForm.errors.reference_number }" />
                    <p v-if="paymentForm.errors.reference_number" class="text-xs text-destructive">{{ paymentForm.errors.reference_number }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="pay-notes">Notes</Label>
                    <Textarea id="pay-notes" v-model="paymentForm.notes" placeholder="Optional notes…" :rows="2" class="resize-none" />
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="paymentDialog = false" :disabled="paymentForm.processing">Cancel</Button>
                    <Button type="submit" :disabled="paymentForm.processing || !paymentForm.channel || !paymentForm.paid_at || !paymentForm.bank_account_id || !paymentForm.reference_number">
                        {{ paymentForm.processing ? 'Saving…' : 'Record Payment' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Discount Item Dialog -->
    <Dialog v-model:open="discountDialog">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Apply Discount</DialogTitle>
                <DialogDescription>
                    Apply a discount to <strong>{{ selectedItem?.title }}</strong>.
                    Max: {{ formatAmount(selectedItem?.total_amount ?? '0') }}
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitDiscount" class="space-y-4 w-full min-w-0">
                <div class="space-y-1.5">
                    <Label for="disc-amount">Discount Amount <span class="text-destructive">*</span></Label>
                    <Input id="disc-amount" v-model="discountForm.discount_amount" type="number" min="0.01" :max="selectedItem?.total_amount" step="0.01" placeholder="0.00" :class="{ 'border-destructive': discountForm.errors.discount_amount }" />
                    <p v-if="discountForm.errors.discount_amount" class="text-xs text-destructive">{{ discountForm.errors.discount_amount }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="disc-reason">Reason <span class="text-destructive">*</span></Label>
                    <Textarea id="disc-reason" v-model="discountForm.discount_reason" placeholder="Reason for discount…" :rows="2" class="resize-none" :class="{ 'border-destructive': discountForm.errors.discount_reason }" />
                    <p v-if="discountForm.errors.discount_reason" class="text-xs text-destructive">{{ discountForm.errors.discount_reason }}</p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="discountDialog = false" :disabled="discountForm.processing">Cancel</Button>
                    <Button type="submit" :disabled="discountForm.processing || !discountForm.discount_amount || !discountForm.discount_reason">
                        {{ discountForm.processing ? 'Saving…' : 'Apply Discount' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Request Refund Dialog -->
    <Dialog v-model:open="refundDialog">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Request Refund</DialogTitle>
                <DialogDescription>
                    <span v-if="Number(invoice.available_for_refund) > 0">
                        Maximum refundable: <strong>{{ formatAmount(invoice.available_for_refund) }}</strong>
                        <template v-if="Number(invoice.pending_refund_total) > 0">
                            &nbsp;({{ formatAmount(invoice.pending_refund_total) }} already pending)
                        </template>
                    </span>
                    <span v-else class="text-destructive">No amount is available to refund right now.</span>
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitRefund" class="space-y-4 w-full min-w-0">
                <div class="space-y-1.5">
                    <Label for="ref-amount">Amount <span class="text-destructive">*</span></Label>
                    <Input id="ref-amount" v-model="refundForm.amount" type="number" min="0.01" :max="invoice.available_for_refund" step="0.01" placeholder="0.00" :class="{ 'border-destructive': refundForm.errors.amount }" />
                    <p class="text-xs text-muted-foreground">Max: {{ formatAmount(invoice.available_for_refund) }}</p>
                    <p v-if="refundForm.errors.amount" class="text-xs text-destructive">{{ refundForm.errors.amount }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="ref-reason">Reason <span class="text-destructive">*</span></Label>
                    <Textarea id="ref-reason" v-model="refundForm.reason" placeholder="Explain why this refund is needed…" :rows="3" class="resize-none" :class="{ 'border-destructive': refundForm.errors.reason }" />
                    <p v-if="refundForm.errors.reason" class="text-xs text-destructive">{{ refundForm.errors.reason }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label>Bank Account <span class="text-destructive">*</span></Label>
                    <Select v-model="refundForm.bank_account_id">
                        <SelectTrigger :class="{ 'border-destructive': refundForm.errors.bank_account_id }">
                            <SelectValue placeholder="Select a bank account" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="acct in userBankAccounts" :key="acct.id" :value="String(acct.id)">{{ acct.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="refundForm.errors.bank_account_id" class="text-xs text-destructive">{{ refundForm.errors.bank_account_id }}</p>
                    <p v-if="userBankAccounts.length === 0" class="text-xs text-amber-600">No bank accounts registered.</p>
                </div>
                <div class="space-y-1.5">
                    <Label for="ref-notes">Notes</Label>
                    <Textarea id="ref-notes" v-model="refundForm.notes" placeholder="Optional notes…" :rows="2" class="resize-none" />
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="refundDialog = false" :disabled="refundForm.processing">Cancel</Button>
                    <Button type="submit" :disabled="refundForm.processing || !refundForm.amount || !refundForm.reason || !refundForm.bank_account_id">
                        {{ refundForm.processing ? 'Submitting…' : 'Submit Request' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Approve Refund Dialog -->
    <Dialog v-model:open="approveDialog">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Approve Refund</DialogTitle>
                <DialogDescription>Are you sure you want to approve this refund request?</DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="approveDialog = false" :disabled="approvingRefund">Cancel</Button>
                <Button @click="confirmApproveRefund" :disabled="approvingRefund">
                    {{ approvingRefund ? 'Approving…' : 'Approve Refund' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Mark Processed Dialog -->
    <Dialog v-model:open="processDialog">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Mark Refund as Processed</DialogTitle>
                <DialogDescription>Enter the transfer details confirming the money has been sent.</DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitProcess" class="space-y-4 w-full min-w-0">
                <div class="space-y-1.5">
                    <Label for="proc-ref">Transfer Reference <span class="text-destructive">*</span></Label>
                    <Input id="proc-ref" v-model="processForm.transfer_reference" placeholder="e.g. TRF2026040500123" :class="{ 'border-destructive': processForm.errors.transfer_reference }" />
                    <p v-if="processForm.errors.transfer_reference" class="text-xs text-destructive">{{ processForm.errors.transfer_reference }}</p>
                </div>
                <div class="space-y-1.5">
                    <Label>School Bank Account <span class="text-destructive">*</span></Label>
                    <Select v-model="processForm.transfer_bank_id">
                        <SelectTrigger :class="{ 'border-destructive': processForm.errors.transfer_bank_id }">
                            <SelectValue placeholder="Select bank account" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="acct in bankAccounts" :key="acct.id" :value="String(acct.id)">{{ acct.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <p v-if="processForm.errors.transfer_bank_id" class="text-xs text-destructive">{{ processForm.errors.transfer_bank_id }}</p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="processDialog = false" :disabled="processForm.processing">Cancel</Button>
                    <Button type="submit" :disabled="processForm.processing || !processForm.transfer_reference || !processForm.transfer_bank_id">
                        {{ processForm.processing ? 'Saving…' : 'Confirm Processed' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Reject Refund Dialog -->
    <Dialog v-model:open="rejectDialog">
        <DialogScrollContent class="sm:max-w-sm">
            <DialogHeader>
                <DialogTitle>Reject Refund</DialogTitle>
                <DialogDescription>Provide a reason for rejecting this refund request.</DialogDescription>
            </DialogHeader>
            <form @submit.prevent="submitReject" class="space-y-4">
                <div class="space-y-1.5">
                    <Label for="rej-reason">Rejection Reason <span class="text-destructive">*</span></Label>
                    <Textarea id="rej-reason" v-model="rejectForm.rejection_reason" placeholder="Explain why this refund is being rejected…" :rows="3" class="resize-none" :class="{ 'border-destructive': rejectForm.errors.rejection_reason }" />
                    <p v-if="rejectForm.errors.rejection_reason" class="text-xs text-destructive">{{ rejectForm.errors.rejection_reason }}</p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="rejectDialog = false" :disabled="rejectForm.processing">Cancel</Button>
                    <Button type="submit" variant="destructive" :disabled="rejectForm.processing || !rejectForm.rejection_reason">
                        {{ rejectForm.processing ? 'Rejecting…' : 'Reject Refund' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogScrollContent>
    </Dialog>

    <!-- Status History Dialog -->
    <Dialog v-model:open="historyDialog">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Refund Status History</DialogTitle>
                <DialogDescription>
                    <span class="font-semibold text-amber-600">{{ formatAmount(selectedRefund?.amount ?? '0') }}</span>
                    <span v-if="selectedRefund?.reason"> — {{ selectedRefund.reason }}</span>
                </DialogDescription>
            </DialogHeader>
            <div class="space-y-0 py-2 max-h-80 overflow-y-auto">
                <div v-for="(sc, i) in selectedRefund?.status_history" :key="i" class="flex gap-3">
                    <div class="flex flex-col items-center">
                        <div class="mt-1 h-2.5 w-2.5 rounded-full shrink-0" :class="historyDotClass(sc.to)" />
                        <div v-if="i < (selectedRefund?.status_history?.length ?? 0) - 1" class="mt-1 w-px flex-1 bg-border" />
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
                <p v-if="!selectedRefund?.status_history?.length" class="py-6 text-center text-sm text-muted-foreground">No status changes recorded yet.</p>
            </div>
            <DialogFooter>
                <Button variant="outline" @click="historyDialog = false">Close</Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import {
    index as invoicesIndex,
} from '@/routes/school/finance-management/invoices';
import { store as storePaymentRoute } from '@/routes/school/finance-management/invoices/payments';
import { show as showPaymentRoute } from '@/routes/school/finance-management/payments';
import {
    store as storeRefund,
    approve as approveRefundRoute,
    reject as rejectRefundRoute,
    process as processRefundRoute,
} from '@/routes/school/finance-management/invoices/refunds';
import {
    discount as discountItemRoute,
    waive as waiveItemRoute,
} from '@/routes/school/finance-management/invoices/items';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, useForm, router } from '@inertiajs/vue3';
import { BadgeDollarSign, CreditCard, Eye, MinusCircle, Percent, Plus, RotateCcw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface InvoiceItem {
    uuid: string;
    title: string;
    category: string;
    category_label: string;
    total_amount: string;
    discount_amount: string;
    discount_reason: string | null;
    net_amount: string;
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
    status: string;
    status_label: string;
}

interface Invoice {
    uuid: string;
    invoice_number: string | null;
    type: string;
    type_label: string;
    status: string;
    status_label: string;
    due_date: string | null;
    notes: string | null;
    is_school_fee: boolean;
    total: string;
    total_paid: string;
    total_refunded: string;
    balance: string;
    overpaid_amount: string;      // gross overpaid (total paid − invoice total)
    refund_balance: string;       // overpaid − settled refunds = still left to refund
    available_for_refund: string; // refund_balance − pending requests = requestable now
    pending_refund_total: string; // sum of pending refund requests
    student: { id: number; name: string } | null;
    session: { id: number; name: string } | null;
    term: { id: number; name: string } | null;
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
    items: InvoiceItem[];
    payments: PaymentRow[];
    paymentMethods: { value: string; label: string }[];
    bankAccounts: { id: number; label: string }[];
    refunds: RefundRow[];
    userBankAccounts: { id: number; label: string }[];
    canRecordPayment: boolean;
    canDiscount: boolean;
    canWaive: boolean;
}

const props = defineProps<Props>();

// ── Helpers ───────────────────────────────────────────────────────────────────

const todayDate = new Date().toISOString().split('T')[0];
const nowDateTime = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16);

const activeTab = ref(props.refunds.some(r => r.status === 'pending') ? 'refunds' : 'items');

const isDueOverdue = computed(() => {
    if (!props.invoice.due_date) return false;
    return new Date(props.invoice.due_date) < new Date(todayDate);
});

const formatAmount = (v: string | number) =>
    new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(Number(v));

const statusVariant = (s: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (s) {
        case 'paid':      return 'default';
        case 'partial':   return 'secondary';
        case 'pending':   return 'outline';
        case 'cancelled': return 'destructive';
        default:          return 'outline';
    }
};

const typeVariant = (type: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (type) {
        case 'school_fee': return 'default';
        case 'transport':  return 'secondary';
        default:           return 'outline';
    }
};

const paymentStatusVariant = (s: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    switch (s) {
        case 'confirmed':  return 'default';
        case 'pending':    return 'secondary';
        case 'cancelled':  return 'destructive';
        default:           return 'outline';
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

// ── Payment dialog ─────────────────────────────────────────────────────────────

const paymentDialog = ref(false);

const paymentForm = useForm({
    amount:           '',
    channel:          '',
    paid_at:          nowDateTime,
    bank_account_id:  '' as string | number,
    reference_number: '',
    notes:            '',
});

const openPaymentDialog = () => {
    paymentForm.reset();
    paymentForm.paid_at = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    paymentDialog.value = true;
};

const submitPayment = () => {
    paymentForm.post(storePaymentRoute.url({ invoice: props.invoice.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            paymentDialog.value = false;
            paymentForm.reset();
        },
    });
};

// ── Discount dialog ────────────────────────────────────────────────────────────

const discountDialog = ref(false);
const selectedItem = ref<InvoiceItem | null>(null);

const discountForm = useForm({
    discount_amount: '',
    discount_reason: '',
});

const openDiscountDialog = (item: InvoiceItem) => {
    selectedItem.value = item;
    discountForm.reset();
    discountDialog.value = true;
};

const submitDiscount = () => {
    if (!selectedItem.value) return;
    discountForm.patch(discountItemRoute.url({ invoice: props.invoice.uuid, invoiceItem: selectedItem.value.uuid }), {
        preserveScroll: true,
        onSuccess: () => {
            discountDialog.value = false;
            discountForm.reset();
        },
    });
};

// ── Waive toggle ───────────────────────────────────────────────────────────────

const toggleWaive = (itemUuid: string) => {
    router.patch(waiveItemRoute.url({ invoice: props.invoice.uuid, invoiceItem: itemUuid }), {}, {
        preserveScroll: true,
    });
};

// ── Refund dialog ──────────────────────────────────────────────────────────────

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
    refundForm.post(storeRefund.url({ invoice: props.invoice.uuid }), {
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
    router.patch(approveRefundRoute.url({ invoice: props.invoice.uuid, invoiceRefund: approvingRefundUuid.value }), {}, {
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
    processForm.patch(processRefundRoute.url({ invoice: props.invoice.uuid, invoiceRefund: processingRefundUuid.value }), {
        preserveScroll: true,
        onSuccess: () => {
            processDialog.value = false;
            processForm.reset();
        },
    });
};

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
    rejectForm.patch(rejectRefundRoute.url({ invoice: props.invoice.uuid, invoiceRefund: rejectingRefundUuid.value }), {
        preserveScroll: true,
        onSuccess: () => {
            rejectDialog.value = false;
            rejectForm.reset();
        },
    });
};

// ── Status History Dialog ──────────────────────────────────────────────────────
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
    { title: 'Finance Management', href: '#' },
    { title: 'Invoices', href: invoicesIndex.url() },
    { title: props.invoice.student?.name ?? 'Invoice', href: '#' },
]);
</script>
