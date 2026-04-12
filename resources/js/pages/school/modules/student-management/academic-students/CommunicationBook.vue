<template>
    <Head :title="`Communication Book – ${enrollment.user?.name ?? 'Student'}`" />

    <SchoolLayout
        container
        :title="`Communication Book – ${enrollment.user?.name ?? 'Student'}`"
        class="space-y-5"
        :breadcrumbs="breadcrumbs"
    >
        <!-- Header card -->
        <div class="rounded-2xl border bg-card p-5 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <!-- Student info -->
                <div class="flex items-center gap-4">
                    <Avatar class="h-14 w-14 shrink-0 rounded-2xl">
                        <AvatarImage v-if="enrollment.user?.avatar" :src="enrollment.user.avatar" :alt="enrollment.user?.name" class="rounded-2xl" />
                        <AvatarFallback class="rounded-2xl bg-primary/10 text-xl font-bold text-primary ring-2 ring-primary/20">{{ initials }}</AvatarFallback>
                    </Avatar>
                    <div>
                        <h2 class="text-lg font-bold">{{ enrollment.user?.name ?? '—' }}</h2>
                        <p class="text-sm text-muted-foreground">
                            <span v-if="enrollment.academic_class">{{ enrollment.academic_class.name }}</span>
                            <span v-if="enrollment.academic_class?.session"> · {{ enrollment.academic_class.session.name }}</span>
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <span class="flex items-center gap-1 text-xs text-muted-foreground">
                                <BookOpen class="h-3.5 w-3.5" />
                                {{ entries.length }} {{ entries.length === 1 ? 'entry' : 'entries' }}
                            </span>
                            <span
                                v-if="pendingAckCount > 0"
                                class="flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-900/40 dark:text-amber-400"
                            >
                                <Clock class="h-3 w-3" />
                                {{ pendingAckCount }} awaiting acknowledgment
                            </span>
                        </div>
                    </div>
                </div>
                <!-- Actions -->
                <div class="flex shrink-0 items-center gap-2">
                    <Button v-if="canWrite || isGuardian" size="sm" @click="openAdd = true">
                        <Plus class="mr-1.5 h-4 w-4" /> Add Entry
                    </Button>
                </div>
            </div>
            <!-- Type filter pills -->
            <div v-if="entries.length > 0" class="mt-4 flex flex-wrap gap-2 border-t pt-4">
                <button
                    v-for="f in typeFilters"
                    :key="f.value"
                    type="button"
                    :class="[
                        'flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-all',
                        activeFilter === f.value
                            ? filterActiveClass(f.value)
                            : 'border-border bg-background text-muted-foreground hover:bg-accent hover:text-foreground',
                    ]"
                    @click="activeFilter = f.value"
                >
                    <component :is="f.icon" class="h-3 w-3" />
                    {{ f.label }}
                    <span
                        :class="[
                            'ml-0.5 rounded-full px-1.5 py-px text-[10px] font-semibold',
                            activeFilter === f.value ? 'bg-white/30' : 'bg-muted',
                        ]"
                    >
                        {{ f.count }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-if="entries.length === 0"
            class="flex flex-col items-center justify-center rounded-2xl border border-dashed bg-card py-20 text-center"
        >
            <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-muted">
                <BookOpen class="h-8 w-8 text-muted-foreground/40" />
            </div>
            <p class="font-semibold">No entries yet</p>
            <p class="mt-1 max-w-xs text-sm text-muted-foreground">
                Communication book entries between school staff and guardians will appear here.
            </p>
            <Button v-if="canWrite || isGuardian" class="mt-5" size="sm" @click="openAdd = true">
                <Plus class="mr-1.5 h-4 w-4" /> Write First Entry
            </Button>
        </div>

        <!-- No filter matches -->
        <div
            v-else-if="filteredEntries.length === 0"
            class="rounded-2xl border border-dashed py-10 text-center"
        >
            <p class="text-sm text-muted-foreground">No entries of this type.</p>
        </div>

        <!-- Timeline -->
        <div v-else class="relative">
            <!-- Vertical thread — centred behind the bubble column -->
            <div class="absolute left-5 top-0 h-full w-px bg-border" aria-hidden="true" />

            <div
                v-for="entry in filteredEntries"
                :key="entry.uuid"
                class="relative mb-8 flex items-start last:mb-0"
            >
                <!-- Type icon bubble -->
                <div
                    :class="[
                        'relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2 border-background shadow-md',
                        typeBubbleClass(entry.type),
                    ]"
                >
                    <component :is="typeIconMap[entry.type] ?? MessageSquare" class="h-4 w-4" />
                </div>

                <!-- Horizontal connector from bubble to card -->
                <div class="mt-4.5 h-px w-6 shrink-0 bg-border" aria-hidden="true" />

                <!-- Card area -->
                <div class="min-w-0 flex-1">
                    <!-- Card -->
                    <Card class="shadow-sm">
                        <!-- Header: meta + awaiting ack badge -->
                        <CardHeader class="flex flex-col gap-2 px-4 pb-2 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <!-- Meta: source badge + author + date -->
                            <div class="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                <Avatar class="h-5 w-5">
                                    <AvatarImage v-if="entry.author?.avatar" :src="entry.author.avatar" :alt="entry.author?.name" />
                                    <AvatarFallback class="text-[9px]">{{ (entry.author?.name ?? '?').split(' ').map(w => w[0]).slice(0,2).join('') }}</AvatarFallback>
                                </Avatar>
                                <span class="font-medium text-foreground">{{ entry.author?.name ?? '—' }}</span>
                                <span>·</span>
                                <span>{{ formatDate(entry.created_at) }}</span>
                                <Badge :variant="entry.from_guardian ? 'success' : 'info'" class="text-[10px]">
                                    <component :is="entry.from_guardian ? HomeIcon : SchoolIcon" class="h-2.5 w-2.5" />
                                    {{ entry.from_guardian ? 'Guardian' : 'School' }}
                                </Badge>                                
                            </div>
                            <!-- Awaiting ack badge + button -->
                            <div
                                v-if="entry.requires_acknowledgment && !entry.acknowledged_at"
                                class="flex items-center gap-2"
                            >
                                <TooltipProvider>
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Badge variant="warning" class="cursor-default px-1.5">
                                                <Clock class="h-3 w-3" />
                                            </Badge>
                                        </TooltipTrigger>
                                        <TooltipContent>Awaiting acknowledgment</TooltipContent>
                                    </Tooltip>
                                </TooltipProvider>
                                <Button
                                    v-if="canAcknowledge(entry)"
                                    variant="outline"
                                    size="sm"
                                    class="h-7 gap-1 px-2.5 text-xs"
                                    @click="openAcknowledgeDialog(entry)"
                                >
                                    <CheckCheck class="h-3.5 w-3.5" /> Acknowledge
                                </Button>
                            </div>
                        </CardHeader>

                        <!-- Body -->
                        <CardContent class="px-4 pb-4 pt-0">
                            <p class="whitespace-pre-wrap text-sm leading-relaxed">{{ entry.body }}</p>

                            <!-- Acknowledgment note (response text) -->
                            <div
                                v-if="entry.acknowledged_at && entry.acknowledgment_note"
                                class="mt-3 border-t pt-3"
                            >
                                <p class="text-xs font-medium text-muted-foreground">Response from {{ entry.acknowledged_by?.name ?? '—' }}</p>
                                <p class="mt-1 whitespace-pre-wrap text-sm italic text-foreground/80">{{ entry.acknowledgment_note }}</p>
                            </div>
                        </CardContent>

                        <!-- Acknowledged footer -->
                        <CardFooter
                            v-if="entry.acknowledged_at"
                            class="flex items-center justify-end gap-1.5 border-t px-4 py-2.5 text-xs text-muted-foreground"
                        >
                            <CheckCheck class="h-3.5 w-3.5 shrink-0" />
                            <Avatar class="h-5 w-5">
                                <AvatarImage v-if="entry.acknowledged_by?.avatar" :src="entry.acknowledged_by.avatar" :alt="entry.acknowledged_by?.name" />
                                <AvatarFallback class="text-[9px]">{{ (entry.acknowledged_by?.name ?? '?').split(' ').map(w => w[0]).slice(0,2).join('') }}</AvatarFallback>
                            </Avatar>
                            <span>Acknowledged by <span class="font-medium text-foreground">{{ entry.acknowledged_by?.name ?? '—' }}</span> · {{ formatDate(entry.acknowledged_at) }}</span>
                        </CardFooter>
                    </Card>
                </div>
            </div>
        </div>
    </SchoolLayout>

    <!-- Dialogs -->
    <AddEntryDialog
        v-model:open="openAdd"
        :enrollment-uuid="enrollment.uuid"
        :student-name="enrollment.user?.name ?? 'this student'"
        :type-options="typeOptions"
    />
    <AcknowledgeDialog
        v-model:open="openAcknowledge"
        :entry="acknowledgeTarget"
        :enrollment-uuid="enrollment.uuid"
    />
</template>

<script setup lang="ts">
import { show as academicStudentShow } from '@/routes/school/student-management/academic-students';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader } from '@/components/ui/card';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    BookOpen,
    CheckCheck,
    Clock,
    Flag,
    GraduationCap as SchoolIcon,
    Home as HomeIcon,
    Lightbulb,
    MessageSquare,
    Plus,
    Star,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AddEntryDialog from './partials/AddEntryDialog.vue';
import AcknowledgeDialog from './partials/AcknowledgeDialog.vue';

// ── Types ─────────────────────────────────────────────────────────────────────

interface User {
    id: number;
    name: string;
    avatar?: string | null;
}

interface Entry {
    uuid: string;
    type: string;
    body: string;
    created_by: number;
    from_guardian: boolean;
    requires_acknowledgment: boolean;
    acknowledged_at: string | null;
    acknowledgment_note: string | null;
    author: User | null;
    acknowledged_by: User | null;
    created_at: string;
}

interface AcademicClass {
    uuid: string;
    name: string;
    session: { uuid: string; name: string } | null;
}

interface Enrollment {
    uuid: string;
    user: User | null;
    academic_class: AcademicClass | null;
}

interface TypeOption {
    value: string;
    label: string;
}

interface Props {
    enrollment: Enrollment;
    entries: Entry[];
    typeOptions: TypeOption[];
    canWrite: boolean;
    isGuardian: boolean;
}

const props = defineProps<Props>();

const currentUserId = computed(() => (usePage().props.auth as any)?.user?.id as number | undefined);

// ── Computed helpers ──────────────────────────────────────────────────────────

const initials = computed(() => {
    const name = props.enrollment.user?.name ?? '';
    return name
        .split(' ')
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');
});

const pendingAckCount = computed(
    () => props.entries.filter((e) => e.requires_acknowledgment && !e.acknowledged_at).length,
);

// ── Breadcrumbs ───────────────────────────────────────────────────────────────

const showUrl = computed(() =>
    academicStudentShow.url({ academic_student: props.enrollment.uuid }),
);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: props.enrollment.user?.name ?? 'Student', href: showUrl.value },
    { title: 'Communication Book', href: '#' },
]);

// ── Filtering ─────────────────────────────────────────────────────────────────

const activeFilter = ref('all');

const typeFilters = computed(() => {
    const counts: Record<string, number> = {};
    for (const e of props.entries) {
        counts[e.type] = (counts[e.type] ?? 0) + 1;
    }
    return [
        { value: 'all', label: 'All', icon: BookOpen, count: props.entries.length },
        ...props.typeOptions
            .map((t) => ({
                value: t.value,
                label: t.label,
                icon: typeIconMap[t.value] ?? MessageSquare,
                count: counts[t.value] ?? 0,
            }))
            .filter((t) => t.count > 0),
    ];
});

const filteredEntries = computed(() =>
    activeFilter.value === 'all'
        ? props.entries
        : props.entries.filter((e) => e.type === activeFilter.value),
);

// ── Add entry ─────────────────────────────────────────────────────────────────

const openAdd = ref(false);

// ── Acknowledge ───────────────────────────────────────────────────────────────

const openAcknowledge = ref(false);
const acknowledgeTarget = ref<Entry | null>(null);

function openAcknowledgeDialog(entry: Entry) {
    acknowledgeTarget.value = entry;
    openAcknowledge.value = true;
}

// ── Permission helpers ────────────────────────────────────────────────────────

function canAcknowledge(entry: Entry): boolean {
    if (!entry.requires_acknowledgment) return false;
    if (entry.acknowledged_at) return false;
    if (!props.canWrite && !props.isGuardian) return false;
    return Number(entry.created_by) !== Number(currentUserId.value);
}

// ── Display helpers ───────────────────────────────────────────────────────────

function formatDate(iso: string | null): string {
    if (!iso) return '—';
    return new Date(iso).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}

const typeIconMap: Record<string, any> = {
    note: MessageSquare,
    achievement: Star,
    concern: AlertCircle,
    incident: Flag,
    reminder: Lightbulb,
};

const typeBubbleClassMap: Record<string, string> = {
    note: 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
    achievement: 'bg-amber-200 text-amber-700 dark:bg-amber-800 dark:text-amber-300',
    concern: 'bg-orange-200 text-orange-700 dark:bg-orange-800 dark:text-orange-300',
    incident: 'bg-red-200 text-red-700 dark:bg-red-800 dark:text-red-300',
    reminder: 'bg-blue-200 text-blue-700 dark:bg-blue-800 dark:text-blue-300',
};

function typeBubbleClass(type: string): string {
    return typeBubbleClassMap[type] ?? typeBubbleClassMap.note;
}

const filterActiveClassMap: Record<string, string> = {
    all: 'border-primary bg-primary text-primary-foreground',
    note: 'border-slate-500 bg-slate-600 text-white dark:bg-slate-700',
    achievement: 'border-amber-500 bg-amber-500 text-white',
    concern: 'border-orange-500 bg-orange-500 text-white',
    incident: 'border-red-500 bg-red-500 text-white',
    reminder: 'border-blue-500 bg-blue-500 text-white',
};

function filterActiveClass(type: string): string {
    return filterActiveClassMap[type] ?? filterActiveClassMap.all;
}
</script>
