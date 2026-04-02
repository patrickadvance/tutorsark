<template>
    <SchoolLayout container title="Card Reader" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Page header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">Card Reader</h2>
                <p class="mt-1 text-sm text-muted-foreground">Check in students and staff by scanning their ID card via QR camera or RFID reader.</p>
            </div>
            <!-- Session stats -->
            <div class="flex items-center gap-2">
                <div class="flex items-center gap-2 rounded-lg border px-3 py-2">
                    <Scan class="h-4 w-4 text-muted-foreground" />
                    <div>
                        <p class="text-xl font-bold leading-none tabular-nums">{{ log.length }}</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">Scanned</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50/60 px-3 py-2 dark:border-green-800 dark:bg-green-950/20">
                    <CheckCircle class="h-4 w-4 text-green-500 dark:text-green-400" />
                    <div>
                        <p class="text-xl font-bold leading-none tabular-nums text-green-600 dark:text-green-400">{{ newCheckins }}</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">New</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50/60 px-3 py-2 dark:border-blue-800 dark:bg-blue-950/20">
                    <RefreshCw class="h-4 w-4 text-blue-500 dark:text-blue-400" />
                    <div>
                        <p class="text-xl font-bold leading-none tabular-nums text-blue-600 dark:text-blue-400">{{ updated }}</p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">Updated</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            <!-- ── Camera / RFID panel ──────────────────────────────────── -->
            <Card>
                <CardHeader class="border-b px-4 py-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 text-sm font-medium">
                            <component :is="mode === 'qr' ? Scan : CreditCard" class="h-4 w-4 text-muted-foreground" />
                            {{ mode === 'qr' ? 'Camera' : 'RFID Reader' }}
                        </div>
                        <!-- Mode toggle -->
                        <div class="flex items-center gap-0.5 rounded-lg border bg-muted/50 p-0.5">
                            <button
                                type="button"
                                class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-all"
                                :class="mode === 'qr' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                                @click="setMode('qr')"
                            >
                                <QrCode class="h-3.5 w-3.5" /> QR Camera
                            </button>
                            <button
                                type="button"
                                class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-all"
                                :class="mode === 'rfid' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                                @click="setMode('rfid')"
                            >
                                <CreditCard class="h-3.5 w-3.5" /> RFID Reader
                            </button>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="p-4">
                    <!-- QR camera mode -->
                    <QrScanner v-if="mode === 'qr'" ref="scannerRef" @scanned="onScan" />

                    <!-- RFID reader mode -->
                    <div
                        v-else
                        class="flex cursor-pointer flex-col items-center gap-6 py-12"
                        @click="rfidInputRef?.focus()"
                    >
                        <div v-if="scanning" class="flex h-20 w-20 items-center justify-center rounded-full bg-primary/10">
                            <Loader2 class="h-9 w-9 animate-spin text-primary" />
                        </div>
                        <div v-else class="relative flex h-20 w-20 items-center justify-center rounded-full bg-primary/10">
                            <CreditCard class="h-9 w-9 text-primary" />
                            <span class="absolute -right-0.5 -top-0.5 flex h-3.5 w-3.5 items-center justify-center">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75" />
                                <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-green-500" />
                            </span>
                        </div>
                        <div class="text-center">
                            <p class="font-medium">{{ scanning ? 'Processing…' : 'Ready for RFID tap' }}</p>
                            <p class="mt-1 text-sm text-muted-foreground">{{ scanning ? 'Please wait a moment.' : 'Hold an ID card near the RFID reader.' }}</p>
                        </div>
                        <!-- Hidden input captures keyboard-wedge input and submits on Enter -->
                        <input
                            ref="rfidInputRef"
                            v-model="rfidInput"
                            type="text"
                            class="sr-only"
                            autocomplete="off"
                            @keydown.enter.prevent="onRfidScan"
                            @blur="() => { if (mode === 'rfid') nextTick(() => rfidInputRef?.focus()); }"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- ── Last result ──────────────────────────────────────────── -->
            <Card class="overflow-hidden">
                <CardHeader class="border-b px-4 py-3">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <CheckCircle class="h-4 w-4 text-muted-foreground" />
                        Last Check-in
                    </div>
                </CardHeader>
                <CardContent class="flex min-h-[240px] items-center justify-center p-6">
                    <Transition name="result" mode="out-in">
                        <!-- Idle -->
                        <div v-if="!lastResult" key="idle" class="flex flex-col items-center gap-3 text-center text-muted-foreground">
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-muted">
                                <CreditCard class="h-7 w-7 opacity-40" />
                            </div>
                            <p class="text-sm">No check-ins yet. Scan a QR code or tap an RFID card to get started.</p>
                        </div>
                        <!-- Error -->
                        <div v-else-if="lastResult.ok === false" key="error" class="flex flex-col items-center gap-3 text-center">
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                                <XCircle class="h-8 w-8 text-red-600 dark:text-red-400" />
                            </div>
                            <div>
                                <p class="font-semibold text-red-600 dark:text-red-400">Check-in Failed</p>
                                <p class="mt-1 text-sm text-muted-foreground">{{ lastResult.message }}</p>
                            </div>
                        </div>
                        <!-- Success -->
                        <div v-else key="success" class="flex w-full flex-col items-center gap-4 text-center">
                            <div
                                class="flex h-20 w-20 items-center justify-center rounded-full text-3xl font-extrabold uppercase text-white"
                                style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);"
                            >
                                {{ lastResult.student.charAt(0) }}
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-tight">{{ lastResult.student }}</p>
                                <p class="mt-1 text-sm font-medium text-muted-foreground">{{ lastResult.class_name }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">{{ lastResult.check_in }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <Badge :variant="lastResult.already_had ? 'secondary' : 'default'" class="text-xs">
                                    {{ lastResult.already_had ? 'Record updated' : '✓ Checked in' }}
                                </Badge>
                                <Badge variant="outline" class="text-xs capitalize">{{ lastResult.type }}</Badge>
                            </div>
                        </div>
                    </Transition>
                </CardContent>
            </Card>
        </div>

        <!-- ── Session log ─────────────────────────────────────────────────── -->
        <Card v-if="log.length > 0" class="overflow-hidden">
            <CardHeader class="border-b bg-muted/30 px-4 py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <ClipboardList class="h-4 w-4 text-muted-foreground" />
                        Session Log
                        <span class="rounded-full bg-muted px-1.5 py-0.5 text-[11px] tabular-nums text-muted-foreground">{{ log.length }}</span>
                    </div>
                    <button
                        type="button"
                        class="text-xs text-muted-foreground transition-colors hover:text-foreground"
                        @click="log = []; lastResult = null"
                    >
                        Clear
                    </button>
                </div>
            </CardHeader>
            <CardContent class="max-h-80 overflow-y-auto p-0">
                <div class="divide-y">
                    <div
                        v-for="(entry, i) in log"
                        :key="i"
                        class="flex items-center gap-3 px-4 py-3 transition-colors"
                        :class="entry.ok ? '' : 'bg-red-50/50 dark:bg-red-950/10'"
                    >
                        <!-- Avatar / error icon -->
                        <div v-if="entry.ok" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-bold uppercase text-primary">
                            {{ entry.student?.charAt(0) ?? '?' }}
                        </div>
                        <div v-else class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                            <XCircle class="h-4 w-4 text-red-500" />
                        </div>

                        <!-- Info -->
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium" :class="entry.ok ? '' : 'text-red-600 dark:text-red-400'">
                                {{ entry.ok ? entry.student : entry.message }}{{ entry.type === 'staff' ? ' (Staff)' : '' }}
                            </p>
                            <p v-if="entry.ok" class="mt-0.5 truncate text-xs text-muted-foreground">
                                {{ entry.class_name }} &middot; {{ entry.check_in }}
                                <span v-if="entry.type === 'staff'" class="ml-1 text-xs opacity-60">(dept)</span>
                            </p>
                        </div>

                        <!-- Badge -->
                        <Badge v-if="entry.ok" :variant="entry.already_had ? 'secondary' : 'default'" class="shrink-0 text-xs">
                            {{ entry.already_had ? 'Updated' : 'New' }}
                        </Badge>
                        <span v-else class="shrink-0 text-xs text-red-500">Error</span>

                        <!-- Timestamp -->
                        <span class="shrink-0 text-xs tabular-nums text-muted-foreground/60">{{ entry.scannedAt }}</span>
                    </div>
                </div>
            </CardContent>
        </Card>

    </SchoolLayout>
</template>

<script setup lang="ts">
import { index as dashboardIndex } from '@/routes/school/attendance-management/dashboard';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import QrScanner from '@/components/QrScanner.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import axios from '@/lib/axios';
import {
    CheckCircle,
    ClipboardList,
    CreditCard,
    Loader2,
    QrCode,
    RefreshCw,
    Scan,
    XCircle,
} from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Attendance', href: dashboardIndex.url() },
    { title: 'Card Reader', href: '#' },
];

// ── Log entry type ────────────────────────────────────────────────────────────

interface LogEntry {
    ok:          boolean;
    student:     string;
    class_name:  string;
    check_in:    string;
    already_had: boolean;
    message:     string;
    scannedAt:   string;
    type:        'student' | 'staff';
}

// ── State ─────────────────────────────────────────────────────────────────────

const log          = ref<LogEntry[]>([]);
const lastResult   = ref<LogEntry | null>(null);
const scanning     = ref(false);
const mode         = ref<'qr' | 'rfid'>('qr');
const rfidInput    = ref('');
const rfidInputRef = ref<HTMLInputElement | null>(null);

// ── Computed stats ────────────────────────────────────────────────────────────

const newCheckins = computed(() => log.value.filter(e => e.ok && !e.already_had).length);
const updated     = computed(() => log.value.filter(e => e.ok && e.already_had).length);

// ── Scan handler ──────────────────────────────────────────────────────────────

const onScan = async (data: string) => {
    if (scanning.value) return;
    scanning.value = true;

    try {
        const res = await axios.post('/attendance-management/scanner/checkin', {
            qr_code: data,
        });

        const entry: LogEntry = {
            ok:          true,
            student:     res.data.student ?? '—',
            class_name:  res.data.class_name ?? '—',
            check_in:    res.data.check_in ?? '',
            already_had: !!res.data.already_had,
            message:     res.data.message,
            scannedAt:   now(),
            type:        res.data.type ?? 'student',
        };

        log.value.unshift(entry);
        lastResult.value = entry;
    } catch (e: any) {
        const entry: LogEntry = {
            ok:          false,
            student:     '',
            class_name:  '',
            check_in:    '',
            already_had: false,
            message:     e?.response?.data?.message ?? 'Check-in failed.',
            scannedAt:   now(),
            type:        'student',
        };

        log.value.unshift(entry);
        lastResult.value = entry;
    } finally {
        scanning.value = false;
    }
};

// ── Mode toggle ──────────────────────────────────────────────────────────────

const setMode = (m: 'qr' | 'rfid') => {
    mode.value = m;
};

watch(mode, async (m) => {
    if (m === 'rfid') {
        await nextTick();
        rfidInputRef.value?.focus();
    }
});

// ── RFID scan handler ─────────────────────────────────────────────────────────

const onRfidScan = async () => {
    const uid = rfidInput.value.trim();
    rfidInput.value = '';
    nextTick(() => rfidInputRef.value?.focus());

    if (!uid || scanning.value) return;
    scanning.value = true;

    try {
        const res = await axios.post('/attendance-management/scanner/checkin', {
            rfid_uid: uid,
        });

        const entry: LogEntry = {
            ok:          true,
            student:     res.data.student ?? '—',
            class_name:  res.data.class_name ?? '—',
            check_in:    res.data.check_in ?? '',
            already_had: !!res.data.already_had,
            message:     res.data.message,
            scannedAt:   now(),
            type:        res.data.type ?? 'student',
        };

        log.value.unshift(entry);
        lastResult.value = entry;
    } catch (e: any) {
        const entry: LogEntry = {
            ok:          false,
            student:     '',
            class_name:  '',
            check_in:    '',
            already_had: false,
            message:     e?.response?.data?.message ?? 'RFID check-in failed.',
            scannedAt:   now(),
            type:        'student',
        };

        log.value.unshift(entry);
        lastResult.value = entry;
    } finally {
        scanning.value = false;
    }
};

// ── Helpers ───────────────────────────────────────────────────────────────────

const now = (): string =>
    new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
</script>

<style scoped>
.result-enter-active,
.result-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.result-enter-from {
    opacity: 0;
    transform: translateY(8px) scale(0.97);
}
.result-leave-to {
    opacity: 0;
    transform: translateY(-6px) scale(0.97);
}
</style>
