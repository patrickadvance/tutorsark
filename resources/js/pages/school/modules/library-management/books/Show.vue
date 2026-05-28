<template>
    <SchoolLayout container title="Book Detail" class="space-y-4" :breadcrumbs="breadcrumbs">

        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <h2 class="text-xl font-bold tracking-tight sm:text-2xl">{{ book.title }}</h2>
                <p class="text-muted-foreground">by {{ book.author }}</p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <Badge variant="outline">{{ categoryMap[book.category] ?? book.category }}</Badge>
                    <Badge variant="secondary">{{ languageMap[book.language] ?? book.language }}</Badge>
                    <Badge v-if="!book.is_active" variant="destructive">Inactive</Badge>
                </div>
            </div>
            <div class="flex shrink-0 gap-2">
                <Button
                    variant="secondary"
                    :disabled="book.available_copies > 0"
                    :title="book.available_copies > 0 ? 'Copies are available on shelf — issue a loan instead' : 'Reserve this book for a member'"
                    @click="openReserve"
                >
                    <Bookmark class="mr-2 h-4 w-4" />
                    Reserve
                </Button>
                <Button variant="outline" @click="openEdit">
                    <Pencil class="mr-2 h-4 w-4" />
                    Edit Book
                </Button>
                <Button variant="destructive" :disabled="book.total_copies > 0" :title="book.total_copies > 0 ? 'Remove all copies before deleting this book' : ''" @click="deleteDialogOpen = true">
                    <Trash2 class="mr-2 h-4 w-4" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- Details Card -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                <CardTitle class="text-base">Bibliographic Details</CardTitle>
                <Button variant="outline" size="sm" @click="openGenreDialog">
                    <Tags class="mr-2 h-4 w-4" />
                    Manage Genres
                </Button>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">ISBN</p>
                        <p class="font-mono">{{ book.isbn }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Edition</p>
                        <p>{{ book.edition }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Publisher</p>
                        <p>{{ book.publisher }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Published Year</p>
                        <p>{{ book.published_year }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Pages</p>
                        <p>{{ book.pages ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Language</p>
                        <p>{{ languageMap[book.language] ?? book.language }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Category</p>
                        <p>{{ categoryMap[book.category] ?? book.category }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Call Number</p>
                        <p>{{ book.call_number ?? '—' }}</p>
                    </div>
                </div>

                <div v-if="book.description" class="border-t pt-3">
                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Description</p>
                    <p class="text-sm leading-relaxed">{{ book.description }}</p>
                </div>

                <div v-if="book.external_url" class="border-t pt-3">
                    <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">External Resource</p>
                    <a :href="book.external_url" target="_blank" rel="noopener noreferrer" class="text-sm text-primary underline-offset-4 hover:underline">
                        {{ book.external_url }}
                    </a>
                </div>

                <div class="border-t pt-3">
                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-muted-foreground">Genres</p>
                    <div v-if="book.genre && book.genre.length > 0" class="flex flex-wrap gap-1.5">
                        <Badge v-for="g in book.genre" :key="g" variant="secondary">
                            {{ genres.find(x => x.value === g)?.label ?? g }}
                        </Badge>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">No genres assigned.</p>
                </div>
            </CardContent>
        </Card>

        <!-- Copies + Reservations Tabs -->
        <Card>
            <Tabs default-value="copies">
                <!-- Tab bar -->
                <div class="border-b">
                    <TabsList class="h-auto rounded-none bg-transparent p-0">
                        <TabsTrigger
                            value="copies"
                            class="-mb-px rounded-none border-b-2 border-transparent px-5 py-3 text-sm font-medium text-muted-foreground shadow-none data-[state=active]:border-primary data-[state=active]:text-foreground data-[state=active]:shadow-none"
                        >
                            Copies
                            <Badge variant="secondary" class="ml-2 rounded-full px-1.5 text-xs">{{ book.total_copies }}</Badge>
                        </TabsTrigger>
                        <TabsTrigger
                            value="reservations"
                            class="-mb-px rounded-none border-b-2 border-transparent px-5 py-3 text-sm font-medium text-muted-foreground shadow-none data-[state=active]:border-primary data-[state=active]:text-foreground data-[state=active]:shadow-none"
                        >
                            Reservations
                            <Badge variant="secondary" class="ml-2 rounded-full px-1.5 text-xs">{{ reservations.length }}</Badge>
                        </TabsTrigger>
                    </TabsList>
                </div>

                <!-- Copies tab -->
                <TabsContent value="copies" class="mt-0">
                    <div class="flex items-center justify-between border-b px-6 py-3">
                        <p class="text-sm text-muted-foreground">
                            <span class="font-medium text-foreground">{{ book.available_copies }}</span> available ·
                            <span class="font-medium text-foreground">{{ book.total_copies }}</span> total
                        </p>
                        <Button size="sm" @click="openCreateCopy">
                            <Plus class="mr-2 h-4 w-4" />
                            Add Copy
                        </Button>
                    </div>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Barcode</TableHead>
                                <TableHead>Condition</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Source</TableHead>
                                <TableHead>Acquired</TableHead>
                                <TableHead>Cost</TableHead>
                                <TableHead>Notes</TableHead>
                                <TableHead class="text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="book.copies.length === 0">
                                <TableCell colspan="8" class="py-10 text-center text-muted-foreground">No copies yet. Use "Add Copy" above.</TableCell>
                            </TableRow>
                            <TableRow v-for="copy in book.copies" :key="copy.uuid">
                                <TableCell><Badge variant="outline" class="font-mono text-xs">{{ copy.barcode }}</Badge></TableCell>
                                <TableCell><Badge :variant="(conditionVariant(copy.condition) as any)">{{ conditionLabel(copy.condition) }}</Badge></TableCell>
                                <TableCell><Badge :variant="(statusVariant(copy.status) as any)">{{ statusLabel(copy.status) }}</Badge></TableCell>
                                <TableCell class="capitalize">{{ copy.source }}</TableCell>
                                <TableCell>{{ copy.acquisition_date ? formatDate(copy.acquisition_date) : '—' }}</TableCell>
                                <TableCell>{{ copy.cost != null ? copy.cost : '—' }}</TableCell>
                                <TableCell class="max-w-[140px] truncate text-xs text-muted-foreground">{{ copy.notes || '—' }}</TableCell>
                                <TableCell class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <Button
                                            v-if="copy.status === 'available'"
                                            variant="ghost"
                                            size="icon"
                                            title="Issue this copy to a member"
                                            @click="openIssueLoan(copy)"
                                        >
                                            <BookOpen class="h-4 w-4" />
                                        </Button>
                                        <Button variant="ghost" size="icon" title="Change Status" @click="openStatusChange(copy)">
                                            <ArrowRightLeft class="h-4 w-4" />
                                        </Button>
                                        <Button variant="ghost" size="icon" title="Edit" @click="openEditCopy(copy)">
                                            <Pencil class="h-4 w-4" />
                                        </Button>

                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </TabsContent>

                <!-- Reservations tab -->
                <TabsContent value="reservations" class="mt-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Member</TableHead>
                                <TableHead>Reserved</TableHead>
                                <TableHead>Expires</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="reservations.length === 0">
                                <TableCell colspan="5" class="py-10 text-center text-muted-foreground">No reservations for this book.</TableCell>
                            </TableRow>
                            <TableRow v-for="res in reservations" :key="res.uuid">
                                <TableCell>
                                    <div class="font-medium">{{ res.member?.user?.name }}</div>
                                    <div class="font-mono text-xs text-muted-foreground">{{ res.member?.membership_number }}</div>
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ formatDate(res.reserved_at) }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ res.expires_at ? formatDate(res.expires_at) : '—' }}</TableCell>
                                <TableCell>
                                    <Badge :variant="(resStatusVariant(res.status) as any)">{{ resStatusLabel(res.status) }}</Badge>
                                </TableCell>
                                <TableCell class="text-right">
                                    <Button
                                        v-if="res.status === 'pending' || res.status === 'ready_for_pickup'"
                                        variant="ghost" size="icon"
                                        class="text-destructive hover:text-destructive"
                                        title="Cancel reservation"
                                        @click="confirmCancelRes(res)"
                                    >
                                        <X class="h-4 w-4" />
                                    </Button>
                                    <span v-else class="text-sm text-muted-foreground">—</span>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </TabsContent>
            </Tabs>
        </Card>

    </SchoolLayout>

    <!-- Edit Dialog -->
    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Edit Book</DialogTitle>
                <DialogDescription>Fields marked <span class="text-destructive">*</span> are required.</DialogDescription>
            </DialogHeader>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Title <span class="text-destructive">*</span></Label>
                    <Input v-model="form.title" placeholder="Introduction to Chemistry" />
                    <InputError :message="form.errors.title" />
                </div>
                <div class="space-y-1.5">
                    <Label>Author <span class="text-destructive">*</span></Label>
                    <Input v-model="form.author" placeholder="John Smith" />
                    <InputError :message="form.errors.author" />
                </div>
                <div class="space-y-1.5">
                    <Label>ISBN <span class="text-destructive">*</span></Label>
                    <Input v-model="form.isbn" placeholder="978-3-16-148410-0" />
                    <InputError :message="form.errors.isbn" />
                </div>
                <div class="space-y-1.5">
                    <Label>Publisher <span class="text-destructive">*</span></Label>
                    <Input v-model="form.publisher" placeholder="Pearson Education" />
                    <InputError :message="form.errors.publisher" />
                </div>
                <div class="space-y-1.5">
                    <Label>Edition <span class="text-destructive">*</span></Label>
                    <Input v-model="form.edition" placeholder="5th Edition" />
                    <InputError :message="form.errors.edition" />
                </div>
                <div class="space-y-1.5">
                    <Label>Published Year <span class="text-destructive">*</span></Label>
                    <Input v-model="form.published_year" type="number" min="1000" :max="currentYear" placeholder="2024" />
                    <InputError :message="form.errors.published_year" />
                </div>
                <div class="space-y-1.5">
                    <Label>Number of Pages</Label>
                    <Input v-model="(form.pages as any)" type="number" min="1" max="9999" placeholder="320" />
                    <InputError :message="form.errors.pages" />
                </div>
                <div class="space-y-1.5">
                    <Label>Language <span class="text-destructive">*</span></Label>
                    <Select v-model="form.language">
                        <SelectTrigger><SelectValue placeholder="Select language" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="lang in languages" :key="lang.value" :value="lang.value">{{ lang.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.language" />
                </div>
                <div class="space-y-1.5">
                    <Label>Category <span class="text-destructive">*</span></Label>
                    <Select v-model="form.category">
                        <SelectTrigger><SelectValue placeholder="Select category" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="cat in categories" :key="cat.value" :value="cat.value">{{ cat.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.category" />
                </div>
                <div class="space-y-1.5">
                    <Label>Call Number</Label>
                    <Input v-model="form.call_number" placeholder="540 SMI" />
                    <InputError :message="form.errors.call_number" />
                </div>
                <div class="space-y-1.5">
                    <Label>External URL</Label>
                    <Input v-model="form.external_url" type="url" placeholder="https://example.com/book" />
                    <InputError :message="form.errors.external_url" />
                </div>
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Description</Label>
                    <Textarea v-model="form.description" rows="3" placeholder="Brief description of the book…" />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <Checkbox :checked="form.is_active" @update:checked="form.is_active = $event" />
                    <Label class="cursor-pointer font-normal">Active (visible to borrowers)</Label>
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : 'Save Changes' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Delete Confirm -->
    <AlertDialog :open="deleteDialogOpen" @update:open="deleteDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Remove Book</AlertDialogTitle>
                <AlertDialogDescription>
                    Remove <strong>{{ book.title }}</strong> from the catalog? This cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="deleteDialogOpen = false">Cancel</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive hover:bg-destructive/90" @click="deleteBook">Remove</AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>

    <!-- Add / Edit Copy Dialog -->
    <Dialog :open="copyDialogOpen" @update:open="copyDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ copyEditTarget ? 'Edit Copy' : 'Add Copy' }}</DialogTitle>
                <DialogDescription>{{ book.title }}</DialogDescription>
            </DialogHeader>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Barcode <span class="text-destructive">*</span></Label>
                    <Input v-model="copyForm.barcode" placeholder="LIB-001-0001" />
                    <InputError :message="copyForm.errors.barcode" />
                </div>
                <div class="space-y-1.5">
                    <Label>Condition <span class="text-destructive">*</span></Label>
                    <Select v-model="copyForm.condition">
                        <SelectTrigger><SelectValue placeholder="Select condition" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="opt in conditions" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="copyForm.errors.condition" />
                </div>
                <div class="space-y-1.5">
                    <Label>Source <span class="text-destructive">*</span></Label>
                    <Select v-model="copyForm.source">
                        <SelectTrigger><SelectValue placeholder="Select source" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="purchased">Purchased</SelectItem>
                            <SelectItem value="donated">Donated</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="copyForm.errors.source" />
                </div>
                <div class="space-y-1.5">
                    <Label>Acquisition Date</Label>
                    <Input v-model="copyForm.acquisition_date" type="date" />
                    <InputError :message="copyForm.errors.acquisition_date" />
                </div>
                <div class="space-y-1.5">
                    <Label>Cost</Label>
                    <Input v-model="(copyForm.cost as any)" type="number" min="0" step="0.01" placeholder="0.00" />
                    <InputError :message="copyForm.errors.cost" />
                </div>
                <div class="space-y-1.5 sm:col-span-2">
                    <Label>Notes</Label>
                    <Textarea v-model="copyForm.notes" placeholder="Any notes about this copy…" />
                    <InputError :message="copyForm.errors.notes" />
                </div>
            </div>
            <DialogFooter>
                <Button variant="outline" type="button" @click="copyDialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="copyForm.processing" @click="submitCopy">
                    <Loader2 v-if="copyForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ copyForm.processing ? 'Saving…' : copyEditTarget ? 'Save Changes' : 'Add Copy' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Manage Genres Dialog -->
    <Dialog :open="genreDialogOpen" @update:open="genreDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Manage Genres</DialogTitle>
                <DialogDescription>{{ book.title }} — select all applicable genres.</DialogDescription>
            </DialogHeader>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                <label
                    v-for="genre in genres"
                    :key="genre.value"
                    class="flex cursor-pointer items-center gap-2 rounded-md border p-2 text-sm hover:bg-muted/50"
                    :class="{ 'border-primary bg-primary/5': genreForm.genres.includes(genre.value) }"
                >
                    <Checkbox
                        :checked="genreForm.genres.includes(genre.value)"
                        @update:checked="(v: boolean | 'indeterminate') => toggleGenre(genre.value, v === true)"
                    />
                    {{ genre.label }}
                </label>
            </div>
            <DialogFooter>
                <Button variant="outline" type="button" @click="genreDialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="genreForm.processing" @click="submitGenres">
                    <Loader2 v-if="genreForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ genreForm.processing ? 'Saving…' : 'Save Genres' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Cancel Reservation Confirmation -->
    <AlertDialog :open="cancelResDialogOpen" @update:open="cancelResDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Cancel Reservation?</AlertDialogTitle>
                <AlertDialogDescription>
                    This will cancel the reservation for <strong>{{ cancelResTarget?.member?.user?.name }}</strong>. This cannot be undone.
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel @click="cancelResDialogOpen = false">Keep</AlertDialogCancel>
                <AlertDialogAction class="bg-destructive hover:bg-destructive/90" @click="submitCancelRes">
                    Cancel Reservation
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>

    <!-- Issue Loan Dialog -->
    <Dialog :open="issueLoanDialogOpen" @update:open="issueLoanDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Issue Book Copy</DialogTitle>
                <DialogDescription>
                    Issuing copy <span class="font-mono text-xs">{{ issueLoanTarget?.barcode }}</span> — select the member and due date.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="space-y-1.5">
                    <Label>Member <span class="text-destructive">*</span></Label>
                    <Popover v-model:open="loanMemberOpen">
                        <PopoverTrigger as-child>
                            <Button
                                variant="outline"
                                role="combobox"
                                :class="cn('w-full font-normal justify-between', !selectedLoanMember && 'text-muted-foreground', issueLoanForm.errors.member_id && 'border-destructive')"
                            >
                                <span class="truncate text-left">
                                    <template v-if="selectedLoanMember">
                                        {{ selectedLoanMember.user?.name }} — <span class="font-mono text-xs">{{ selectedLoanMember.membership_number }}</span>
                                    </template>
                                    <template v-else>Search by name or membership no.…</template>
                                </span>
                                <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent class="w-[--reka-popover-trigger-width] p-0" align="start">
                            <Command :filter-function="() => []">
                                <CommandInput :model-value="loanMemberSearch" placeholder="Search name or membership no.…" @update:model-value="onLoanMemberSearch" />
                                <CommandList>
                                    <CommandEmpty>
                                        <span v-if="membersLoading" class="flex items-center justify-center gap-2"><Loader2 class="h-4 w-4 animate-spin" /> Searching…</span>
                                        <span v-else>No active members found.</span>
                                    </CommandEmpty>
                                    <CommandGroup>
                                        <CommandItem
                                            v-for="m in members"
                                            :key="m.id"
                                            :value="m.user?.name + ' ' + m.membership_number"
                                            @select="() => selectLoanMember(m)"
                                        >
                                            <div class="flex min-w-0 flex-1 flex-col">
                                                <span class="truncate text-sm font-medium">{{ m.user?.name }}</span>
                                                <span class="font-mono text-xs text-muted-foreground">{{ m.membership_number }} · {{ m.member_type }}</span>
                                            </div>
                                            <Check :class="cn('ml-2 h-4 w-4 shrink-0', issueLoanForm.member_id === m.id ? 'opacity-100' : 'opacity-0')" />
                                        </CommandItem>
                                    </CommandGroup>
                                </CommandList>
                            </Command>
                        </PopoverContent>
                    </Popover>
                    <InputError :message="issueLoanForm.errors.member_id" />
                </div>

                <div class="space-y-1.5">
                    <Label>Due Date <span class="text-destructive">*</span></Label>
                    <Input v-model="issueLoanForm.due_date" type="date" />
                    <InputError :message="issueLoanForm.errors.due_date" />
                </div>

                <div class="space-y-1.5">
                    <Label>Notes</Label>
                    <Textarea v-model="issueLoanForm.notes" placeholder="Any notes…" />
                    <InputError :message="issueLoanForm.errors.notes" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="issueLoanDialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="issueLoanForm.processing" @click="submitIssueLoan">
                    <Loader2 v-if="issueLoanForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ issueLoanForm.processing ? 'Issuing…' : 'Issue Book' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Reserve Dialog -->
    <Dialog :open="reserveDialogOpen" @update:open="reserveDialogOpen = $event">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Reserve Book</DialogTitle>
                <DialogDescription>{{ book.title }} — select the member to reserve this book for.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div v-if="reserveForm.errors.book_id" class="rounded-md border border-destructive/50 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    {{ reserveForm.errors.book_id }}
                </div>

                <div class="space-y-1.5">
                    <Label>Member <span class="text-destructive">*</span></Label>
                    <Popover v-model:open="memberOpen">
                        <PopoverTrigger as-child>
                            <Button
                                variant="outline"
                                role="combobox"
                                :class="cn('w-full font-normal justify-between', !selectedMember && 'text-muted-foreground', reserveForm.errors.member_id && 'border-destructive')"
                            >
                                <span class="truncate text-left">
                                    <template v-if="selectedMember">
                                        {{ selectedMember.user?.name }} — <span class="font-mono text-xs">{{ selectedMember.membership_number }}</span>
                                    </template>
                                    <template v-else>Search by name or membership no.…</template>
                                </span>
                                <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent class="w-[--reka-popover-trigger-width] p-0" align="start">
                            <Command :filter-function="() => []">
                                <CommandInput :model-value="memberSearch" placeholder="Search name or membership no.…" @update:model-value="onMemberSearch" />
                                <CommandList>
                                    <CommandEmpty>
                                        <span v-if="membersLoading" class="flex items-center justify-center gap-2"><Loader2 class="h-4 w-4 animate-spin" /> Searching…</span>
                                        <span v-else>No active members found.</span>
                                    </CommandEmpty>
                                    <CommandGroup>
                                        <CommandItem
                                            v-for="m in members"
                                            :key="m.id"
                                            :value="m.user?.name + ' ' + m.membership_number"
                                            @select="() => selectMember(m)"
                                        >
                                            <div class="flex min-w-0 flex-1 flex-col">
                                                <span class="truncate text-sm font-medium">{{ m.user?.name }}</span>
                                                <span class="font-mono text-xs text-muted-foreground">{{ m.membership_number }} · {{ m.member_type }}</span>
                                            </div>
                                            <Check :class="cn('ml-2 h-4 w-4 shrink-0', reserveForm.member_id === m.id ? 'opacity-100' : 'opacity-0')" />
                                        </CommandItem>
                                    </CommandGroup>
                                </CommandList>
                            </Command>
                        </PopoverContent>
                    </Popover>
                    <InputError :message="reserveForm.errors.member_id" />
                </div>

                <div class="space-y-1.5">
                    <Label>Expires At <span class="text-xs text-muted-foreground">(optional)</span></Label>
                    <Input v-model="reserveForm.expires_at" type="date" />
                    <InputError :message="reserveForm.errors.expires_at" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="reserveDialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="reserveForm.processing" @click="submitReserve">
                    <Loader2 v-if="reserveForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ reserveForm.processing ? 'Reserving…' : 'Reserve' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>

    <!-- Change Copy Status Dialog -->
    <ChangeStatusDialog
        v-if="copyStatusTarget"
        :open="copyStatusDialogOpen"
        :submit-url="`${copyBaseUrl}/${copyStatusTarget.uuid}/change-status`"
        :current-status="copyStatusTarget.status"
        :statuses="(statuses as StatusOption[])"
        title="Change Copy Status"
        :description="`Update status for copy <strong>${copyStatusTarget.barcode}</strong>.`"
        @update:open="copyStatusDialogOpen = $event"
    />
</template>

<script setup lang="ts">
import ChangeStatusDialog, { type StatusOption } from '@/components/ChangeStatusDialog.vue';
import InputError from '@/components/InputError.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { useAxios } from '@/composables/useAxios';
import { cn } from '@/lib/utils';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { ArrowRightLeft, Bookmark, BookOpen, Check, ChevronsUpDown, Loader2, Pencil, Plus, Tags, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface EnumOption { value: string; label: string; variant?: string }

interface BookCopyItem {
    id: number;
    uuid: string;
    barcode: string;
    condition: string;
    status: string;
    source: string;
    acquisition_date: string | null;
    cost: number | null;
    notes: string | null;
}

interface Book {
    id: number;
    uuid: string;
    title: string;
    author: string;
    isbn: string;
    publisher: string;
    edition: string;
    published_year: number;
    pages: number | null;
    language: string;
    genre: string[] | null;
    category: string;
    call_number: string | null;
    cover_image: string | null;
    external_url: string | null;
    description: string | null;
    total_copies: number;
    available_copies: number;
    is_active: boolean;
    copies: BookCopyItem[];
}

interface Library { uuid: string; name: string }

interface BookReservation {
    uuid: string;
    reserved_at: string;
    expires_at: string | null;
    status: string;
    member: { membership_number: string; user: { name: string } | null } | null;
}

const props = defineProps<{
    library: Library;
    book: Book;
    reservations: BookReservation[];
    languages: EnumOption[];
    categories: EnumOption[];
    genres: EnumOption[];
    conditions: EnumOption[];
    statuses: EnumOption[];
    reservationStatuses: EnumOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Library Management', href: '/library-management/libraries' },
    { title: props.library.name, href: `/library-management/libraries/${props.library.uuid}` },
    { title: 'Books', href: `/library-management/libraries/${props.library.uuid}/books` },
    { title: props.book.title, href: '#' },
];

const currentYear = new Date().getFullYear();

const languageMap = computed(() => Object.fromEntries(props.languages.map(l => [l.value, l.label])));
const categoryMap = computed(() => Object.fromEntries(props.categories.map(c => [c.value, c.label])));

const dialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const copyDialogOpen = ref(false);
const copyEditTarget = ref<BookCopyItem | null>(null);

const bookUrl = `/library-management/libraries/${props.library.uuid}/books/${props.book.uuid}`;

const form = useForm({
    title:          props.book.title,
    author:         props.book.author,
    isbn:           props.book.isbn,
    publisher:      props.book.publisher,
    edition:        props.book.edition,
    published_year: props.book.published_year,
    pages:          props.book.pages,
    language:       props.book.language,
    category:       props.book.category,
    call_number:    props.book.call_number ?? '',
    cover_image:    props.book.cover_image ?? '',
    external_url:   props.book.external_url ?? '',
    description:    props.book.description ?? '',
    is_active:      props.book.is_active,
});

function openEdit() {
    form.title          = props.book.title;
    form.author         = props.book.author;
    form.isbn           = props.book.isbn;
    form.publisher      = props.book.publisher;
    form.edition        = props.book.edition;
    form.published_year = props.book.published_year;
    form.pages          = props.book.pages;
    form.language       = props.book.language;
    form.category       = props.book.category;
    form.call_number    = props.book.call_number ?? '';
    form.cover_image    = props.book.cover_image ?? '';
    form.external_url   = props.book.external_url ?? '';
    form.description    = props.book.description ?? '';
    form.is_active      = props.book.is_active;
    dialogOpen.value    = true;
}

function submit() {
    form.patch(bookUrl, { onSuccess: () => { dialogOpen.value = false; } });
}

function deleteBook() {
    router.delete(bookUrl);
}

// ─── Copy management ──────────────────────────────────────────────────────────

const copyBaseUrl = `/library-management/libraries/${props.library.uuid}/books/${props.book.uuid}/copies`;

const copyForm = useForm({
    barcode: '',
    condition: 'good',
    source: 'purchased',
    acquisition_date: '',
    cost: null as number | null,
    notes: '',
});

function openCreateCopy() {
    copyEditTarget.value = null;
    copyForm.reset();
    copyForm.condition = 'good';
    copyForm.source    = 'purchased';
    copyDialogOpen.value = true;
}

function openEditCopy(copy: BookCopyItem) {
    copyEditTarget.value      = copy;
    copyForm.barcode          = copy.barcode;
    copyForm.condition        = copy.condition;
    copyForm.source           = copy.source;
    copyForm.acquisition_date = copy.acquisition_date ?? '';
    copyForm.cost             = copy.cost;
    copyForm.notes            = copy.notes ?? '';
    copyDialogOpen.value      = true;
}

function submitCopy() {
    if (copyEditTarget.value) {
        copyForm.patch(`${copyBaseUrl}/${copyEditTarget.value.uuid}`, { onSuccess: () => { copyDialogOpen.value = false; } });
    } else {
        copyForm.post(copyBaseUrl, { onSuccess: () => { copyDialogOpen.value = false; copyForm.reset(); } });
    }
}

// ─── Genre management ─────────────────────────────────────────────────────────

const genreDialogOpen = ref(false);
const genreForm = useForm({ genres: [...(props.book.genre ?? [])] as string[] });

function openGenreDialog() {
    genreForm.genres = [...(props.book.genre ?? [])];
    genreDialogOpen.value = true;
}

function toggleGenre(value: string, checked: boolean) {
    if (checked) {
        if (!genreForm.genres.includes(value)) genreForm.genres.push(value);
    } else {
        genreForm.genres = genreForm.genres.filter(g => g !== value);
    }
}

function submitGenres() {
    genreForm.patch(`/library-management/books/${props.book.uuid}/genres`, {
        onSuccess: () => { genreDialogOpen.value = false; },
    });
}

// ─── Copy status change ───────────────────────────────────────────────────────

const copyStatusDialogOpen = ref(false);
const copyStatusTarget = ref<BookCopyItem | null>(null);

function openStatusChange(copy: BookCopyItem) {
    copyStatusTarget.value = copy;
    copyStatusDialogOpen.value = true;
}

function conditionVariant(c: string): string {
    return props.conditions.find(x => x.value === c)?.variant
        ?? ({ good: 'success', fair: 'warning', damaged: 'destructive', lost: 'secondary' } as Record<string, string>)[c]
        ?? 'outline';
}
function conditionLabel(c: string): string { return props.conditions.find(x => x.value === c)?.label ?? c; }
function statusVariant(s: string): string { return props.statuses.find(x => x.value === s)?.variant ?? 'outline'; }
function statusLabel(s: string): string { return props.statuses.find(x => x.value === s)?.label ?? s; }
function formatDate(d: string): string {
    return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

// ─── Reservation ─────────────────────────────────────────────────────────────

interface MemberOption { id: number; membership_number: string; member_type: string; user: { name: string; email: string } | null; }

const { get } = useAxios();
const reserveDialogOpen = ref(false);
const memberOpen = ref(false);
const memberSearch = ref('');
const members = ref<MemberOption[]>([]);
const membersLoading = ref(false);

const reserveBaseUrl = `/library-management/libraries/${props.library.uuid}/reservations`;
const reserveApiBase = `/library-management/libraries/${props.library.uuid}`;

const selectedMember = computed(() => members.value.find(m => m.id === reserveForm.member_id) ?? null);

async function fetchMembers(search = '') {
    membersLoading.value = true;
    try {
        members.value = await get<MemberOption[]>(`${reserveApiBase}/api/members${search ? `?search=${encodeURIComponent(search)}` : ''}`);
    } finally {
        membersLoading.value = false;
    }
}

let memberTimer: ReturnType<typeof setTimeout>;

function onMemberSearch(val: string | number) {
    memberSearch.value = String(val);
    clearTimeout(memberTimer);
    memberTimer = setTimeout(() => fetchMembers(memberSearch.value), 300);
}

function selectMember(m: MemberOption) { reserveForm.member_id = m.id; memberOpen.value = false; }

watch(memberOpen, (open) => { if (open) fetchMembers(memberSearch.value); });

const reserveForm = useForm({ book_id: props.book.id, member_id: null as number | null, expires_at: '' });

function openReserve() {
    reserveForm.reset();
    memberSearch.value = '';
    members.value = [];
    reserveDialogOpen.value = true;
}

function submitReserve() {
    reserveForm
        .transform(data => ({ ...data, expires_at: data.expires_at || null }))
        .post(reserveBaseUrl, { onSuccess: () => { reserveDialogOpen.value = false; reserveForm.reset(); } });
}

// ─── Cancel Reservation (from book page) ─────────────────────────────────────

const cancelResDialogOpen = ref(false);
const cancelResTarget = ref<BookReservation | null>(null);

function confirmCancelRes(res: BookReservation) { cancelResTarget.value = res; cancelResDialogOpen.value = true; }

function submitCancelRes() {
    if (!cancelResTarget.value) return;
    router.patch(`${reserveBaseUrl}/${cancelResTarget.value.uuid}/cancel`, {}, {
        onSuccess: () => { cancelResDialogOpen.value = false; cancelResTarget.value = null; },
    });
}

function resStatusVariant(s: string): string { return props.reservationStatuses.find(x => x.value === s)?.variant ?? 'outline'; }
function resStatusLabel(s: string): string { return props.reservationStatuses.find(x => x.value === s)?.label ?? s; }

// ─── Loan Issuance ─────────────────────────────────────────────────────────────
const issueLoanDialogOpen = ref(false);
const issueLoanTarget = ref<BookCopyItem | null>(null);
const loanMemberOpen = ref(false);
const loanMemberSearch = ref('');

const loanBaseUrl = `/library-management/libraries/${props.library.uuid}/loans`;

const selectedLoanMember = computed(() => members.value.find(m => m.id === issueLoanForm.member_id) ?? null);

let loanMemberTimer: ReturnType<typeof setTimeout>;

function onLoanMemberSearch(val: string | number) {
    loanMemberSearch.value = String(val);
    clearTimeout(loanMemberTimer);
    loanMemberTimer = setTimeout(() => fetchMembers(loanMemberSearch.value), 300);
}

function selectLoanMember(m: MemberOption) { issueLoanForm.member_id = m.id; loanMemberOpen.value = false; }

watch(loanMemberOpen, (open) => { if (open) fetchMembers(loanMemberSearch.value); });

const issueLoanForm = useForm({ book_copy_id: null as number | null, member_id: null as number | null, due_date: '', notes: '' });

function openIssueLoan(copy: BookCopyItem) {
    issueLoanTarget.value = copy;
    issueLoanForm.reset();
    issueLoanForm.book_copy_id = copy.id;
    loanMemberSearch.value = '';
    members.value = [];
    issueLoanDialogOpen.value = true;
}

function submitIssueLoan() {
    issueLoanForm.post(loanBaseUrl, { onSuccess: () => { issueLoanDialogOpen.value = false; issueLoanForm.reset(); } });
}
</script>
