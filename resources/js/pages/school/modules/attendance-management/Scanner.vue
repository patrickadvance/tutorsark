<template>
    <SchoolLayout container title="QR Scanner" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Page header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">QR Scanner</h2>
                <p class="mt-1 text-sm text-muted-foreground">Scan any student or staff ID card to check them in for today.</p>
            </div>
            <!-- Session stats -->
            <div class="flex items-center gap-3">
                <div class="rounded-lg border px-3 py-1.5 text-center">
                    <p class="text-xl font-bold leading-none">{{ log.length }}</p>
                    <p class="mt-0.5 text-[11px] text-muted-foreground">Scanned</p>
                </div>
                <div class="rounded-lg border border-green-200 bg-green-50/60 px-3 py-1.5 text-center dark:border-green-800 dark:bg-green-950/20">
                    <p class="text-xl font-bold leading-none text-green-600 dark:text-green-400">{{ newCheckins }}</p>
                    <p class="mt-0.5 text-[11px] text-muted-foreground">New</p>
                </div>
                <div class="rounded-lg border border-blue-200 bg-blue-50/60 px-3 py-1.5 text-center dark:border-blue-800 dark:bg-blue-950/20">
                    <p class="text-xl font-bold leading-none text-blue-600 dark:text-blue-400">{{ updated }}</p>
                    <p class="mt-0.5 text-[11px] text-muted-foreground">Updated</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            <!-- ── Camera panel ──────────────────────────────────────────── -->
            <Card>
                <CardHeader class="border-b px-4 py-3">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <Scan class="h-4 w-4 text-muted-foreground" />
                        Camera
                    </div>
                </CardHeader>
                <CardContent class="p-4">
                    <QrScanner ref="scannerRef" @scanned="onScan" />

                </CardContent>
            </Card>

            <!-- ── Last scan result ──────────────────────────────────────── -->
            <Card class="overflow-hidden">
                <CardHeader class="border-b px-4 py-3">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <CheckCircle class="h-4 w-4 text-muted-foreground" />
                        Last Check-in
                    </div>
                </CardHeader>
                <CardContent class="flex min-h-[200px] items-center justify-center p-6">
                    <!-- Idle -->
                    <div v-if="!lastResult" class="flex flex-col items-center gap-3 text-center text-muted-foreground">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-muted">
                            <QrCode class="h-7 w-7 opacity-40" />
                        </div>
                        <p class="text-sm">No scans yet. Start the camera and point it at a student or staff ID card.</p>
                    </div>
                    <!-- Error -->
                    <div v-else-if="lastResult.ok === false" class="flex flex-col items-center gap-3 text-center">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                            <XCircle class="h-8 w-8 text-red-600 dark:text-red-400" />
                        </div>
                        <p class="font-semibold text-red-600 dark:text-red-400">{{ lastResult.message }}</p>
                    </div>
                    <!-- Success -->
                    <div v-else class="flex w-full flex-col items-center gap-4 text-center">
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
                        <Badge :variant="lastResult.already_had ? 'secondary' : 'default'" class="text-xs">
                            {{ lastResult.already_had ? 'Record updated' : '✓ Checked in' }}
                        </Badge>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ── Scan log ──────────────────────────────────────────────────── -->
        <Card v-if="log.length > 0" class="overflow-hidden">
            <CardHeader class="border-b bg-muted/30 px-4 py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <ClipboardList class="h-4 w-4 text-muted-foreground" />
                        Session Log
                    </div>
                    <button
                        type="button"
                        class="text-xs text-muted-foreground hover:text-foreground transition-colors"
                        @click="log = []"
                    >
                        Clear
                    </button>
                </div>
            </CardHeader>
            <CardContent class="p-0">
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
    QrCode,
    Scan,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Attendance', href: dashboardIndex.url() },
    { title: 'QR Scanner', href: '#' },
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

const log        = ref<LogEntry[]>([]);
const lastResult = ref<LogEntry | null>(null);
const scanning   = ref(false);

// ── Computed stats ────────────────────────────────────────────────────────────

const newCheckins = computed(() => log.value.filter(e => e.ok && !e.already_had).length);
const updated     = computed(() => log.value.filter(e => e.ok && e.already_had).length);

// ── Scan handler ──────────────────────────────────────────────────────────────

const onScan = async (data: string) => {
    if (scanning.value) return;
    scanning.value = true;

    try {
        const res = await axios.post('/attendance-management/scanner/id-card-checkin', {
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
