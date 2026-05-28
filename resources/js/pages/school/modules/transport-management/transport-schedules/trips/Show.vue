<template>
    <SchoolLayout container :title="`Trip — ${trip.date}`" class="space-y-4 pb-6" :breadcrumbs="breadcrumbs">

        <!-- ══════════════════════════ TRIP HEADER ════════════════════════════ -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">

            <!-- ── Title row ───────────────────────────────────────────────── -->
            <div class="flex items-start justify-between gap-4 p-4 sm:p-5">
                <div class="flex min-w-0 items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 ring-2 ring-primary/20">
                        <Bus class="h-5 w-5 text-primary" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h1 class="text-base font-semibold leading-tight">
                                {{ schedule.transport_route?.name ?? 'Trip' }}
                            </h1>
                            <Badge v-if="schedule.transport_route?.code" variant="outline" class="font-mono text-[10px]">
                                {{ schedule.transport_route.code }}
                            </Badge>
                            <Badge :variant="typeVariant" class="text-[10px]">
                                {{ getTypeOption(trip.schedule_type)?.label ?? trip.schedule_type }}
                            </Badge>
                        </div>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ trip.date }}<span v-if="schedule.term"> · {{ schedule.term.name }}</span>
                        </p>
                    </div>
                </div>
                <!-- Status badge + Edit -->
                <div class="flex shrink-0 items-center gap-2">
                    <Badge
                        :variant="(trip.status === 'cancelled' ? 'destructive' : trip.status === 'completed' ? 'success' : trip.status === 'in_progress' ? 'info' : 'secondary') as any"
                        class="hidden sm:inline-flex"
                    >
                        {{ tripStatuses.find(s => s.value === trip.status)?.label ?? trip.status }}
                    </Badge>
                    <Button v-if="canEdit && !['completed','cancelled'].includes(trip.status)" variant="outline" size="sm" class="gap-1.5" @click="openEdit">
                        <Pencil class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Edit</span>
                    </Button>
                </div>
            </div>

            <!-- ── Status stepper / cancelled banner ────────────────────── -->
            <div class="border-t px-4 py-3 sm:px-5">
                <div v-if="trip.status !== 'cancelled'" class="flex items-start">
                    <!-- Step: Scheduled -->
                    <div class="flex flex-col items-center">
                        <div :class="[
                            'flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition-colors',
                            statusIndex >= 0 ? 'border-primary bg-primary text-primary-foreground' : 'border-muted-foreground/30 text-muted-foreground'
                        ]">
                            <Check v-if="statusIndex > 0" class="h-3.5 w-3.5" />
                            <span v-else>1</span>
                        </div>
                        <span class="mt-1 text-[10px] font-medium text-muted-foreground">Scheduled</span>
                    </div>
                    <div :class="['mx-1 mt-3 flex-1 h-0.5 transition-colors', statusIndex > 0 ? 'bg-primary' : 'bg-border']" />
                    <!-- Step: In Progress -->
                    <div class="flex flex-col items-center">
                        <div :class="[
                            'flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition-colors',
                            statusIndex === 1 ? 'border-orange-500 bg-orange-500 text-white animate-pulse' :
                            statusIndex > 1  ? 'border-primary bg-primary text-primary-foreground' :
                                               'border-muted-foreground/30 text-muted-foreground'
                        ]">
                            <Check v-if="statusIndex > 1" class="h-3.5 w-3.5" />
                            <span v-else>2</span>
                        </div>
                        <span class="mt-1 text-[10px] font-medium text-muted-foreground whitespace-nowrap">In Progress</span>
                    </div>
                    <div :class="['mx-1 mt-3 flex-1 h-0.5 transition-colors', statusIndex > 1 ? 'bg-primary' : 'bg-border']" />
                    <!-- Step: Completed -->
                    <div class="flex flex-col items-center">
                        <div :class="[
                            'flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold transition-colors',
                            statusIndex === 2 ? 'border-green-600 bg-green-600 text-white' : 'border-muted-foreground/30 text-muted-foreground'
                        ]">
                            <Check v-if="statusIndex === 2" class="h-3.5 w-3.5" />
                            <span v-else>3</span>
                        </div>
                        <span class="mt-1 text-[10px] font-medium text-muted-foreground">Completed</span>
                    </div>
                </div>
                <div v-else class="flex items-center gap-2 text-sm font-medium text-destructive">
                    <XCircle class="h-4 w-4 shrink-0" />
                    This trip was cancelled.
                </div>
            </div>

            <!-- ── Info strip: Date | Driver | Vehicle | Times ──────────── -->
            <div class="grid grid-cols-2 border-t sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x">
                <!-- Date -->
                <div class="flex items-center gap-3 px-4 py-3 sm:px-5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted">
                        <CalendarDays class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Date</p>
                        <p class="truncate text-sm font-semibold">{{ trip.date }}</p>
                    </div>
                </div>
                <!-- Vehicle -->
                <div class="flex items-center gap-3 px-4 py-3 sm:px-5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted">
                        <Truck class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Vehicle</p>
                        <div class="flex items-center gap-1">
                            <p class="truncate text-sm font-semibold">{{ trip.relief_vehicle?.name ?? schedule.vehicle?.name ?? '—' }}</p>
                            <Badge v-if="trip.relief_vehicle" variant="warning" class="shrink-0 px-1 py-0 text-[9px]">Relief</Badge>
                        </div>
                    </div>
                </div>
                <!-- Driver -->
                <div class="col-span-2 sm:col-span-1 flex items-center gap-3 px-4 py-3 sm:px-5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted">
                        <UserRound class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Driver</p>
                        <div class="flex items-center gap-1">
                            <p class="truncate text-sm font-semibold">{{ trip.relief_driver?.name ?? schedule.driver?.name ?? '—' }}</p>
                            <Badge v-if="trip.relief_driver" variant="warning" class="shrink-0 px-1 py-0 text-[9px]">Relief</Badge>
                        </div>
                    </div>
                </div>
                <!-- Times -->
                <div class="col-span-2 sm:col-span-1 flex items-center gap-3 px-4 py-3 sm:px-5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted">
                        <Clock class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-medium uppercase tracking-wide text-muted-foreground">Times</p>
                        <p class="text-xs text-muted-foreground">
                            Est: <span class="font-medium text-foreground">{{ trip.estimated_departure_at ?? '—' }} → {{ trip.estimated_arrival_at ?? '—' }}</span>
                        </p>
                        <p v-if="trip.departed_at || trip.arrived_at" class="text-xs text-muted-foreground">
                            Actual: <span class="font-medium text-foreground">{{ trip.departed_at ?? '—' }} → {{ trip.arrived_at ?? '—' }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- ── Stats grid ────────────────────────────────────────────── -->
            <div class="grid grid-cols-2 border-t sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x">
                <div class="flex items-center gap-3 px-4 py-4 sm:px-5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted">
                        <Users class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="block text-2xl font-bold tabular-nums leading-none">{{ enrollments.length }}</span>
                        <span class="text-[11px] text-muted-foreground">Enrolled</span>
                    </div>
                </div>
                <div class="flex items-center gap-3 px-4 py-4 sm:px-5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100 dark:bg-green-950/40">
                        <UserCheck class="h-4 w-4 text-green-600 dark:text-green-400" />
                    </div>
                    <div>
                        <span class="block text-2xl font-bold tabular-nums leading-none text-green-700 dark:text-green-400">{{ trip.total_boarded }}</span>
                        <span class="text-[11px] text-muted-foreground">Boarded</span>
                    </div>
                </div>
                <div class="flex items-center gap-3 px-4 py-4 sm:px-5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-950/40">
                        <UserX class="h-4 w-4 text-red-500 dark:text-red-400" />
                    </div>
                    <div>
                        <span class="block text-2xl font-bold tabular-nums leading-none text-red-600 dark:text-red-400">{{ trip.total_absent }}</span>
                        <span class="text-[11px] text-muted-foreground">Absent</span>
                    </div>
                </div>
                <div class="flex items-center gap-3 px-4 py-4 sm:px-5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-950/40">
                        <MapPin class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                    </div>
                    <div>
                        <span class="block text-2xl font-bold tabular-nums leading-none text-blue-700 dark:text-blue-400">{{ trip.total_delivered }}</span>
                        <span class="text-[11px] text-muted-foreground">Delivered</span>
                    </div>
                </div>
            </div>

            <!-- Pending checkout warning -->
            <div v-if="pendingCheckout > 0" class="flex items-center gap-2 border-t bg-amber-50/80 px-4 py-2.5 text-xs text-amber-700 dark:bg-amber-950/20 dark:text-amber-400 sm:px-5">
                <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                <span><strong class="font-semibold">{{ pendingCheckout }}</strong> passenger(s) are still on board — not yet alighted.</span>
            </div>

            <!-- Notes -->
            <div v-if="trip.notes" class="border-t px-4 py-3 sm:px-5">
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">Notes:</span> {{ trip.notes }}
                </p>
            </div>

            <!-- Status error -->
            <div v-if="$page.props.errors?.status" class="border-t px-4 py-3 sm:px-5">
                <div class="flex items-start gap-2 rounded-lg border border-destructive/30 bg-destructive/10 px-3 py-2.5 text-sm text-destructive">
                    <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $page.props.errors.status }}</span>
                </div>
            </div>

            <!-- ── Action footer (only for actionable statuses) ──────────── -->
            <div v-if="canEdit && (trip.status === 'scheduled' || trip.status === 'in_progress')" class="border-t bg-muted/30 px-4 py-3 sm:px-5">
                <Button
                    v-if="trip.status === 'scheduled'"
                    class="w-full gap-2 bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 sm:w-auto"
                    :disabled="startDisabled"
                    :title="startDisabled ? 'Record attendance before starting a dropoff trip' : undefined"
                    @click="doChangeStatus('in_progress')"
                >
                    <CirclePlay class="h-4 w-4" />
                    Start Trip
                </Button>
                <Button
                    v-else-if="trip.status === 'in_progress'"
                    class="w-full gap-2 bg-green-600 text-white hover:bg-green-700 disabled:opacity-50 sm:w-auto"
                    :disabled="completeDisabled"
                    :title="completeDisabled ? `${pendingCheckout} student(s) not yet checked out` : undefined"
                    @click="doChangeStatus('completed')"
                >
                    <CircleCheck class="h-4 w-4" />
                    Complete Trip
                </Button>
            </div>
        </div>

        <!-- ══════════════════════════ ATTENDANCE ═════════════════════════════ -->
        <div class="overflow-hidden rounded-xl border bg-card">

            <!-- Empty state -->
            <div v-if="enrollments.length === 0" class="flex flex-col items-center gap-3 py-16 text-center">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                    <Users class="h-6 w-6 text-muted-foreground opacity-50" />
                </div>
                <div>
                    <p class="font-medium">No eligible enrollments</p>
                    <p class="mt-0.5 text-sm text-muted-foreground">No confirmed enrollments match this trip type.</p>
                </div>
            </div>

            <template v-else>
                <!-- Toolbar -->
                <div class="space-y-2 border-b px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="font-medium">Attendance Roster</span>
                            <Badge v-if="isSaved" variant="success" class="gap-1 text-xs">
                                <CheckCircle class="h-3 w-3" />Saved
                            </Badge>
                        </div>
                        <div v-if="canMarkAttendance" class="flex items-center gap-2">
                            <Button variant="outline" size="sm" class="gap-1.5" :disabled="!canBoardNow" @click="markAll('present')">
                                <UserCheck class="h-3.5 w-3.5 text-green-600" />
                                All Boarded
                            </Button>
                            <Button variant="outline" size="sm" class="gap-1.5" :disabled="!canAlightNow" @click="markAll('alighted')">
                                <LogOut class="h-3.5 w-3.5 text-blue-500" />
                                All Alighted
                            </Button>
                            <Button size="sm" class="min-w-22 gap-1.5" :disabled="attendanceForm.processing" @click="saveAttendance">
                                <Loader2 v-if="attendanceForm.processing" class="h-3.5 w-3.5 animate-spin" />
                                <Save v-else class="h-3.5 w-3.5" />
                                {{ attendanceForm.processing ? 'Saving…' : 'Save' }}
                            </Button>
                        </div>
                    </div>
                    <!-- Search -->
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Search passenger…"
                            class="h-8 w-full rounded-md border bg-background pl-8 pr-3 text-sm focus:outline-none focus:ring-1 focus:ring-ring"
                        />
                    </div>
                </div>

                <!-- No search results -->
                <div v-if="filteredPairs.length === 0" class="py-10 text-center text-sm text-muted-foreground">
                    No matching passengers found.
                </div>

            <!-- Responsive table: scrolls horizontally on small screens -->
            <div v-if="filteredPairs.length > 0" class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                <thead class="border-b bg-muted/40">
                        <tr>
                            <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">#</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">Person</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">Board</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">Alight</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-muted-foreground">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="({ record, enrollment }, idx) in filteredPairs"
                            :key="record.attendable_id"
                            :class="[
                                'transition-colors',
                                record.status === 'absent' ? 'bg-red-50/40 dark:bg-red-950/10'
                                : record.check_out ? 'bg-green-50/20 dark:bg-green-950/5'
                                : record.check_in  ? 'bg-blue-50/10 dark:bg-blue-950/5' : ''
                            ]"
                        >
                            <td class="px-3 py-3 text-xs text-muted-foreground">{{ idx + 1 }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <Avatar class="h-8 w-8 shrink-0">
                                        <AvatarImage v-if="enrollment?.avatar" :src="enrollment.avatar" :alt="enrollment?.name" />
                                        <AvatarFallback :class="[
                                            'text-xs font-bold text-white',
                                            record.status === 'absent' ? 'bg-red-400 dark:bg-red-700'
                                            : record.check_out ? 'bg-green-500'
                                            : record.check_in  ? 'bg-blue-500'
                                            : 'bg-muted-foreground/40'
                                        ]">
                                            {{ initials(enrollment?.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div>
                                        <div class="font-medium leading-tight">{{ enrollment?.name }}</div>
                                        <div v-if="enrollment?.email" class="text-xs text-muted-foreground">{{ enrollment?.email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="(getTypeOption(enrollment?.schedule_type)?.variant ?? 'secondary') as any" class="text-[10px]">
                                    {{ getTypeOption(enrollment?.schedule_type)?.label ?? enrollment?.schedule_type }}
                                </Badge>
                            </td>
                            <!-- Status (read-only badge + absent toggle) -->
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span v-if="record.status === 'absent'" class="inline-flex items-center gap-1 rounded-full border border-red-200 bg-red-50 px-2 py-0.5 text-[10px] font-medium text-red-700 dark:border-red-800 dark:bg-red-950/30 dark:text-red-400">
                                        <UserX class="h-3 w-3" />Absent
                                    </span>
                                    <span v-else-if="record.check_out" class="inline-flex items-center gap-1 rounded-full border border-green-200 bg-green-50 px-2 py-0.5 text-[10px] font-medium text-green-700 dark:border-green-800 dark:bg-green-950/30 dark:text-green-400">
                                        <LogOut class="h-3 w-3" />Delivered
                                    </span>
                                    <span v-else-if="record.check_in" class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10px] font-medium text-blue-700 dark:border-blue-800 dark:bg-blue-950/30 dark:text-blue-400">
                                        <LogIn class="h-3 w-3" />On Board
                                    </span>
                                    <span v-else class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-medium text-muted-foreground">
                                        Pending
                                    </span>
                                    <!-- Mark absent (only when not locked) -->
                                    <button
                                        v-if="canMarkAttendance && record.status !== 'absent' && !recordMap[record.attendable_id]?.check_in"
                                        type="button"
                                        title="Mark absent"
                                        class="flex h-5 w-5 items-center justify-center rounded text-muted-foreground transition-colors hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/30"
                                        @click="doAbsent(record)"
                                    >
                                        <UserX class="h-3 w-3" />
                                    </button>
                                    <!-- Undo absent -->
                                    <button
                                        v-else-if="canMarkAttendance && record.status === 'absent'"
                                        type="button"
                                        title="Undo absent"
                                        class="flex h-5 w-5 items-center justify-center rounded text-muted-foreground transition-colors hover:bg-green-50 hover:text-green-600 dark:hover:bg-green-950/30"
                                        @click="record.status = 'present'"
                                    >
                                        <LogIn class="h-3 w-3" />
                                    </button>
                                </div>
                            </td>
                            <!-- Board -->
                            <td class="px-4 py-3">
                                <!-- Locked (already saved) -->
                                <div
                                    v-if="recordMap[record.attendable_id]?.check_in"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                    title="Board time is locked"
                                >
                                    <Lock class="h-3 w-3" />{{ recordMap[record.attendable_id].check_in }}
                                </div>
                                <!-- Board button -->
                                <button
                                    v-else-if="canMarkAttendance"
                                    type="button"
                                    :disabled="!canBoardNow"
                                    :title="!canBoardNow ? (trip.schedule_type === 'pickup' ? 'Trip must be in progress to board' : 'Cannot board after departure') : undefined"
                                    :class="[
                                        'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors',
                                        !canBoardNow
                                            ? 'border-border opacity-40 cursor-not-allowed text-muted-foreground'
                                            : record.check_in
                                                ? 'border-blue-300 bg-blue-50 text-blue-700 hover:bg-blue-100 dark:border-blue-700 dark:bg-blue-900/30 dark:text-blue-400'
                                                : 'border-green-300 bg-green-50 text-green-700 hover:bg-green-100 dark:border-green-700 dark:bg-green-900/30 dark:text-green-400'
                                    ]"
                                    @click="doBoard(record)"
                                >
                                    <LogIn class="h-3 w-3" />
                                    {{ record.check_in || 'Board now' }}
                                </button>
                                <span v-else class="text-xs text-muted-foreground">{{ record.check_in || '—' }}</span>
                            </td>
                            <!-- Alight -->
                            <td class="px-4 py-3">
                                <!-- Locked -->
                                <div
                                    v-if="recordMap[record.attendable_id]?.check_out"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                                    title="Alight time is locked"
                                >
                                    <Lock class="h-3 w-3" />{{ recordMap[record.attendable_id].check_out }}
                                </div>
                                <!-- Alight button -->
                                <button
                                    v-else-if="canMarkAttendance"
                                    type="button"
                                    :disabled="!canAlightNow || record.status !== 'present' || !record.check_in"
                                    :title="!canAlightNow ? 'Trip must be in progress to alight' : !record.check_in ? 'Board first before alighting' : undefined"
                                    :class="[
                                        'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors',
                                        record.check_out
                                            ? 'border-green-300 bg-green-50 text-green-700 hover:bg-green-100 dark:border-green-700 dark:bg-green-900/30 dark:text-green-400'
                                            : (!canAlightNow || record.status !== 'present' || !record.check_in)
                                                ? 'border-border opacity-40 cursor-not-allowed text-muted-foreground'
                                                : 'border-orange-300 bg-orange-50 text-orange-700 hover:bg-orange-100 dark:border-orange-700 dark:bg-orange-900/30 dark:text-orange-400'
                                    ]"
                                    @click="doAlight(record)"
                                >
                                    <LogOut class="h-3 w-3" />
                                    {{ record.check_out || 'Alight' }}
                                </button>
                                <span v-else class="text-xs text-muted-foreground">{{ record.check_out || '—' }}</span>
                            </td>
                            <!-- Remarks + Excused -->
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <input
                                        v-if="canMarkAttendance"
                                        v-model="record.remarks"
                                        type="text"
                                        placeholder="Optional…"
                                        class="h-7 w-28 rounded border bg-background px-2 text-xs focus:outline-none focus:ring-1 focus:ring-ring"
                                    />
                                    <span v-else class="text-xs text-muted-foreground">{{ record.remarks || '—' }}</span>
                                    <label v-if="record.status === 'absent' && canMarkAttendance" class="flex cursor-pointer items-center gap-1 text-xs text-muted-foreground" title="Excused absence">
                                        <input v-model="record.is_excused" type="checkbox" class="h-3 w-3 accent-primary" />
                                        Excused
                                    </label>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            </template>
        </div>

    </SchoolLayout>

    <!-- ════════════════════════ EDIT DIALOG ═════════════════════════════════ -->
    <Dialog :open="editOpen" @update:open="editOpen = $event">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 ring-2 ring-primary/15">
                        <Pencil class="h-5 w-5 text-primary" />
                    </div>
                    <div>
                        <DialogTitle class="text-base">Edit Trip</DialogTitle>
                        <DialogDescription class="text-xs">{{ schedule.transport_route?.name }} · {{ trip.date }}</DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div class="space-y-4">
                <!-- Relief Driver -->
                <div class="space-y-1.5">
                    <Label class="text-xs">Relief Driver</Label>
                    <Select
                        :model-value="editForm.relief_driver_id?.toString() ?? ''"
                        @update:model-value="(v) => editForm.relief_driver_id = v ? parseInt(v as string) : null"
                    >
                        <SelectTrigger class="text-sm">
                            <SelectValue placeholder="None (use regular driver)" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">None</SelectItem>
                            <SelectItem v-for="d in drivers" :key="d.id" :value="d.id.toString()">
                                {{ d.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="editForm.errors.relief_driver_id" />
                </div>
                <!-- Relief Vehicle -->
                <div class="space-y-1.5">
                    <Label class="text-xs">Relief Vehicle</Label>
                    <Select
                        :model-value="editForm.relief_vehicle_id?.toString() ?? ''"
                        @update:model-value="(v) => editForm.relief_vehicle_id = v ? parseInt(v as string) : null"
                    >
                        <SelectTrigger class="text-sm">
                            <SelectValue placeholder="None (use regular vehicle)" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">None</SelectItem>
                            <SelectItem v-for="v in vehicles" :key="v.id" :value="v.id.toString()">
                                {{ v.name }} <span class="text-muted-foreground">· {{ v.plate_number }}</span>
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="editForm.errors.relief_vehicle_id" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" size="sm" @click="editOpen = false">Cancel</Button>
                <Button size="sm" class="gap-1.5" :disabled="editForm.processing" @click="submitEdit">
                    <Loader2 v-if="editForm.processing" class="h-3.5 w-3.5 animate-spin" />
                    <Check v-else class="h-3.5 w-3.5" />
                    {{ editForm.processing ? 'Saving…' : 'Save Changes' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { all as tripsAll, update as tripUpdate } from '@/routes/school/transport-management/trips';
import { changeStatus as tripChangeStatus } from '@/routes/school/transport-management/transport-schedules/trips';
import { store as attendanceStore } from '@/routes/school/transport-management/transport-schedules/trips/attendance';
import type { BreadcrumbItem } from '@/types';
import { router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle, Bus, CalendarDays, Check, CheckCircle, CircleCheck, CirclePlay,
    Clock, Loader2, Lock, LogIn, LogOut, MapPin, Pencil, Save, Search,
    Truck, UserCheck, UserRound, UserX, Users, XCircle,
} from 'lucide-vue-next';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { computed, ref } from 'vue';

// ─── Types ────────────────────────────────────────────────────────────────────
interface Option { value: string; label: string; variant?: string }

interface EnrollmentRow {
    id: number;
    uuid: string;
    name: string;
    email: string | null;
    avatar: string | null;
    schedule_type: string;
}

interface Trip {
    uuid: string;
    date: string;
    schedule_type: string;
    status: string;
    relief_driver: { id: number; name: string } | null;
    relief_vehicle: { id: number; uuid: string; name: string; plate_number: string } | null;
    estimated_departure_at: string | null;
    estimated_arrival_at: string | null;
    departed_at: string | null;
    arrived_at: string | null;
    total_boarded: number;
    total_absent: number;
    total_delivered: number;
    notes: string | null;
}

interface Schedule {
    uuid: string;
    term?: { id: number; uuid: string; name: string } | null;
    transport_route?: { name: string; code?: string | null } | null;
    vehicle?: { uuid: string; name: string } | null;
    driver?: { id: number; name: string } | null;
}

interface AttendanceRecord {
    status: string;
    is_excused: boolean;
    remarks: string | null;
    check_in: string | null;
    check_out: string | null;
}

interface Props {
    schedule: Schedule;
    trip: Trip;
    enrollments: EnrollmentRow[];
    recordMap: Record<number, AttendanceRecord>;
    isSaved: boolean;
    scheduleTypes: Option[];
    tripEditTypes: Option[];
    tripStatuses: Option[];
    drivers: { id: number; name: string }[];
    vehicles: { id: number; name: string; plate_number: string }[];
    canEdit: boolean;
    canMarkAttendance: boolean;
}

// ─── Setup ────────────────────────────────────────────────────────────────────
const props = defineProps<Props>();
const $page = usePage();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'All Trips', href: tripsAll.url() },
    { title: props.trip.date, href: '#' },
];

// ─── Derived state ────────────────────────────────────────────────────────────
const statusIndex = computed(() => {
    const map: Record<string, number> = { scheduled: 0, in_progress: 1, completed: 2 };
    return map[props.trip.status] ?? -1;
});

const typeVariant = computed(() =>
    (getTypeOption(props.trip.schedule_type)?.variant ?? 'secondary') as any
);

// ─── Status change ────────────────────────────────────────────────────────────
const doChangeStatus = (status: string) => {
    router.patch(
        tripChangeStatus.url({ transport_schedule: props.schedule, transport_trip: props.trip }),
        { status },
        { preserveScroll: true },
    );
};

// ─── Edit dialog ──────────────────────────────────────────────────────────────
const editOpen = ref(false);
const editForm = useForm({
    relief_driver_id:  props.trip.relief_driver?.id  ?? null as number | null,
    relief_vehicle_id: props.trip.relief_vehicle?.id ?? null as number | null,
});

const openEdit = () => {
    editForm.relief_driver_id  = props.trip.relief_driver?.id  ?? null;
    editForm.relief_vehicle_id = props.trip.relief_vehicle?.id ?? null;
    editForm.clearErrors();
    editOpen.value = true;
};

const submitEdit = () => {
    editForm.put(tripUpdate.url({ transport_schedule: props.schedule, transport_trip: props.trip }), {
        preserveScroll: true,
        onSuccess: () => { editOpen.value = false; },
    });
};

// ─── Delete ───────────────────────────────────────────────────────────────────
// Trips cannot be deleted once created — they are permanent operational records.

// ─── Attendance ───────────────────────────────────────────────────────────────
const attendanceForm = useForm({
    records: props.enrollments.map((e) => ({
        attendable_id: e.id,
        status:        props.recordMap[e.id]?.status    ?? 'present',
        is_excused:    props.recordMap[e.id]?.is_excused ?? false,
        check_in:      props.recordMap[e.id]?.check_in  ?? '',
        check_out:     props.recordMap[e.id]?.check_out ?? '',
        remarks:       props.recordMap[e.id]?.remarks   ?? '',
    })),
});

const markAll = (status: 'present' | 'alighted') => {
    attendanceForm.records.forEach((r) => {
        if (status === 'present') {
            if (props.recordMap[r.attendable_id]?.check_in) return; // skip locked
            doBoard(r);
        } else {
            if (props.recordMap[r.attendable_id]?.check_out) return; // skip locked
            if (!r.check_in) return; // only alight those who boarded
            doAlight(r);
        }
    });
};

const saveAttendance = () => {
    attendanceForm.post(
        attendanceStore.url({ transport_schedule: props.schedule, transport_trip: props.trip }),
        { preserveScroll: true },
    );
};

// Based on local form state so the UI reacts before a save round-trip.
const pendingCheckout = computed(() =>
    attendanceForm.records.filter(r => !!r.check_in && !r.check_out).length
);

const startDisabled = computed(() =>
    props.trip.schedule_type === 'dropoff' && !props.isSaved
);

const completeDisabled = computed(() => pendingCheckout.value > 0);

// Boarding is only allowed:
// - Pickup:  when the trip is in_progress (students board during the journey)
// - Dropoff: when the trip is scheduled   (attendance taken before departure)
const canBoardNow = computed(() =>
    (props.trip.schedule_type === 'pickup'  && props.trip.status === 'in_progress') ||
    (props.trip.schedule_type === 'dropoff' && props.trip.status === 'scheduled')
);

// Alighting is only allowed when the trip is actively in progress (both types)
const canAlightNow = computed(() => props.trip.status === 'in_progress');

// ─── Search ──────────────────────────────────────────────────────────────────
const searchQuery = ref('');

const filteredPairs = computed(() =>
    props.enrollments
        .map((enrollment, i) => ({ record: attendanceForm.records[i], enrollment }))
        .filter(({ enrollment }) =>
            !searchQuery.value.trim() ||
            enrollment.name.toLowerCase().includes(searchQuery.value.toLowerCase())
        )
);

// ─── Attendance actions ───────────────────────────────────────────────────────
const nowTime = () => new Date().toTimeString().slice(0, 5);

const doBoard = (record: (typeof attendanceForm.records)[number]) => {
    record.status = 'present';
    record.check_in = nowTime();
};

const doAlight = (record: (typeof attendanceForm.records)[number]) => {
    record.check_out = nowTime();
};

const doAbsent = (record: (typeof attendanceForm.records)[number]) => {
    record.status = 'absent';
    record.check_in = '';
    record.check_out = '';
};

// ─── Helpers ──────────────────────────────────────────────────────────────────
const getTypeOption = (v: string) => props.scheduleTypes.find((s) => s.value === v);

const initials = (name: string | undefined) =>
    (name ?? '?').split(' ').slice(0, 2).map((w) => w[0]).join('').toUpperCase();
</script>
