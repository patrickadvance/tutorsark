<template>
    <Dialog :open="!!student" @update:open="val => { if (!val) emit('close') }">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <component
                        :is="categoryIcon[currentCategory] ?? ListChecks"
                        class="h-4 w-4"
                        :class="categoryIconColor[currentCategory] ?? 'text-primary'"
                    />
                    {{ student?.name }}
                </DialogTitle>
                <DialogDescription>
                    {{ isClassTeacher
                        ? 'Rate all traits in each category before saving.'
                        : 'Trait ratings for this student.' }}
                </DialogDescription>
            </DialogHeader>

            <!-- Stepper indicator (only when more than one category) -->
            <div v-if="categoryOrder.length > 1" class="flex items-start px-1 pt-1">
                <template v-for="(cat, idx) in categoryOrder" :key="cat">
                    <div class="flex flex-col items-center gap-1.5">
                        <div :class="stepCircleClasses(idx)">
                            <Check v-if="isStepComplete(idx)" class="h-3 w-3" />
                            <span v-else class="text-xs font-bold leading-none">{{ idx + 1 }}</span>
                        </div>
                        <span
                            class="text-[11px] capitalize"
                            :class="idx === currentStepIndex
                                ? 'font-semibold text-foreground'
                                : 'text-muted-foreground'"
                        >{{ cat }}</span>
                    </div>
                    <!-- connector line -->
                    <div
                        v-if="idx < categoryOrder.length - 1"
                        class="mt-3.5 mx-2 h-0.5 flex-1 transition-colors duration-300"
                        :class="idx < currentStepIndex ? 'bg-primary' : 'bg-border'"
                    />
                </template>
            </div>

            <!-- Traits for the active step -->
            <div class="min-h-40 space-y-0.5 rounded-lg border bg-muted/30 p-3">
                <div
                    v-for="trait in currentTraits"
                    :key="trait.uuid"
                    class="flex items-center justify-between gap-4 rounded-md px-2 py-1.5 transition-colors hover:bg-background"
                >
                    <span class="flex-1 text-sm font-medium">{{ trait.name }}</span>

                    <Select v-if="isClassTeacher" v-model="draft[trait.uuid]">
                        <SelectTrigger
                            class="h-8 w-44 text-xs"
                            :class="(!draft[trait.uuid] || draft[trait.uuid] === '__none__') ? 'border-destructive/60' : ''"
                        >
                            <SelectValue placeholder="— Required —" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__none__">— Clear —</SelectItem>
                            <SelectItem
                                v-for="(label, val) in RATING_LABELS"
                                :key="val"
                                :value="String(val)"
                            >
                                <span class="font-semibold tabular-nums">{{ val }}</span>
                                <span class="ml-1 text-muted-foreground">– {{ label }}</span>
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <span v-else class="text-sm text-muted-foreground">
                        {{ ratingLabel(trait.uuid) }}
                    </span>
                </div>

                <p v-if="currentTraits.length === 0" class="px-2 py-1 text-sm italic text-muted-foreground">
                    No traits configured in this category.
                </p>
            </div>

            <!-- Incomplete hint -->
            <p
                v-if="isClassTeacher && currentTraits.length > 0 && !canProceed"
                class="text-xs text-destructive"
            >
                Rate all traits above before continuing.
            </p>

            <DialogFooter class="border-t pt-4">
                <!-- Cancel is always available -->
                <Button variant="ghost" size="sm" class="mr-auto" @click="emit('close')">
                    Cancel
                </Button>

                <Button
                    v-if="currentStepIndex > 0"
                    variant="outline"
                    size="sm"
                    @click="currentStepIndex--"
                >
                    <ChevronLeft class="mr-1 h-3.5 w-3.5" />
                    Back
                </Button>

                <Button
                    v-if="!isLastStep"
                    size="sm"
                    :disabled="isClassTeacher && !canProceed"
                    @click="nextStep"
                >
                    Next
                    <ChevronRight class="ml-1 h-3.5 w-3.5" />
                </Button>

                <Button
                    v-else-if="isClassTeacher"
                    size="sm"
                    :disabled="saving || !allStepsComplete"
                    @click="save"
                >
                    <Loader2 v-if="saving" class="mr-2 h-4 w-4 animate-spin" />
                    Save Ratings
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { router } from '@inertiajs/vue3';
import { Brain, Check, ChevronLeft, ChevronRight, Heart, ListChecks, Loader2, Zap } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';

interface TraitProp {
    uuid:     string;
    name:     string;
    category: string;
    position: number;
}

interface Props {
    /** The student being rated — pass `null` to close the dialog. */
    student:        { uuid: string; name: string } | null;
    traits:         TraitProp[];
    /** Saved ratings for this student: traitUuid → 1–5 */
    traitRatings:   Record<string, number>;
    isClassTeacher: boolean;
    /** POST endpoint — typically built from a wayfinder helper in the parent. */
    syncUrl:        string;
}

const props = defineProps<Props>();
const emit  = defineEmits<{ close: [] }>();

// ── Constants ────────────────────────────────────────────────────────────────
const RATING_LABELS: Record<number, string> = {
    5: 'Excellent',
    4: 'Very Good',
    3: 'Good',
    2: 'Fair',
    1: 'Poor',
};

const categoryIcon: Record<string, unknown> = {
    affective:   Heart,
    cognitive:   Brain,
    psychomotor: Zap,
};
const categoryIconColor: Record<string, string> = {
    affective:   'text-rose-500',
    cognitive:   'text-blue-500',
    psychomotor: 'text-amber-500',
};

const CATEGORY_ORDER = ['affective', 'cognitive', 'psychomotor'];

// ── Derived ──────────────────────────────────────────────────────────────────
const categoryOrder = computed(() => {
    const present = new Set(props.traits.map(t => t.category));
    const ordered = CATEGORY_ORDER.filter(c => present.has(c));
    for (const c of [...present].sort()) {
        if (!ordered.includes(c)) ordered.push(c);
    }
    return ordered;
});

const traitsByCategory = computed<Record<string, TraitProp[]>>(() => {
    const map: Record<string, TraitProp[]> = {};
    for (const t of props.traits) {
        if (!map[t.category]) map[t.category] = [];
        map[t.category].push(t);
    }
    return map;
});

// ── Stepper state ────────────────────────────────────────────────────────────
const currentStepIndex = ref(0);

const currentCategory = computed(() => categoryOrder.value[currentStepIndex.value] ?? '');
const currentTraits   = computed(() => traitsByCategory.value[currentCategory.value] ?? []);
const isLastStep      = computed(() => currentStepIndex.value === categoryOrder.value.length - 1);

const isStepComplete = (idx: number): boolean => {
    const cat    = categoryOrder.value[idx];
    const traits = traitsByCategory.value[cat] ?? [];
    if (traits.length === 0) return true;
    return traits.every(t => draft[t.uuid] && draft[t.uuid] !== '__none__');
};

const canProceed      = computed(() => isStepComplete(currentStepIndex.value));
const allStepsComplete = computed(() => categoryOrder.value.every((_, idx) => isStepComplete(idx)));

const nextStep = () => { if (!isLastStep.value) currentStepIndex.value++; };

// ── Step circle styling ───────────────────────────────────────────────────────
const stepCircleClasses = (idx: number): string => {
    const base = 'flex h-7 w-7 items-center justify-center rounded-full transition-colors duration-300 ';
    if (isStepComplete(idx))           return base + 'bg-primary text-primary-foreground';
    if (idx === currentStepIndex.value) return base + 'ring-2 ring-primary bg-background text-primary';
    return base + 'bg-muted text-muted-foreground';
};

// ── Draft ────────────────────────────────────────────────────────────────────
const draft  = reactive<Record<string, string>>({});
const saving = ref(false);

watch(() => props.student, (student) => {
    if (!student) return;
    currentStepIndex.value = 0;
    for (const trait of props.traits) {
        draft[trait.uuid] = props.traitRatings[trait.uuid]
            ? String(props.traitRatings[trait.uuid])
            : '__none__';
    }
});

// ── Helpers ──────────────────────────────────────────────────────────────────
const ratingLabel = (traitUuid: string): string => {
    const v = draft[traitUuid];
    if (!v || v === '__none__') return '—';
    return `${v} – ${RATING_LABELS[Number(v)]}`;
};

// ── Save ─────────────────────────────────────────────────────────────────────
const save = () => {
    if (!props.student) return;
    saving.value = true;
    const studentUuid = props.student.uuid;
    const payload: Record<string, Record<string, number | null>> = {
        [studentUuid]: Object.fromEntries(
            props.traits.map(t => [
                t.uuid,
                draft[t.uuid] && draft[t.uuid] !== '__none__' ? parseInt(draft[t.uuid]) : null,
            ])
        ),
    };
    router.post(
        props.syncUrl,
        { ratings: payload },
        {
            preserveScroll: true,
            onSuccess: () => { emit('close'); },
            onFinish:  () => { saving.value = false; },
        }
    );
};
</script>
