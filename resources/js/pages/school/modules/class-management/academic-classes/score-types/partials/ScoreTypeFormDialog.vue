<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>{{ scoreType ? 'Edit Score Type' : 'Add Score Type' }}</DialogTitle>
                <DialogDescription>
                    {{ scoreType ? 'Update the score type for' : 'Add a new score type to' }}
                    <span class="font-medium text-foreground">{{ academicClass.name }}</span>
                </DialogDescription>
            </DialogHeader>

            <form id="score-type-dialog-form" class="space-y-4" @submit.prevent="submit">
                <!-- Name -->
                <div class="space-y-2">
                    <Label>Name <span class="text-destructive">*</span></Label>
                    <Input
                        v-model="form.name"
                        placeholder="e.g. 1st Continuous Assessment"
                        :class="{ 'border-destructive': form.errors.name }"
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Code -->
                <div class="space-y-2">
                    <Label>Code <span class="text-destructive">*</span></Label>
                    <Input
                        v-model="form.code"
                        placeholder="e.g. CA1, EXAM"
                        maxlength="20"
                        class="uppercase"
                        :class="{ 'border-destructive': form.errors.code }"
                    />
                    <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                </div>

                <!-- Max Score -->
                <div class="space-y-2">
                    <Label>Max Score <span class="text-destructive">*</span></Label>
                    <Input
                        v-model="form.max_score"
                        type="number"
                        min="1"
                        :max="maxAllowedScore"
                        step="0.01"
                        placeholder="100"
                        :class="{ 'border-destructive': form.errors.max_score }"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ remainingScore.toFixed(2) }} marks remaining of 100
                    </p>
                    <p v-if="form.errors.max_score" class="text-sm text-destructive">{{ form.errors.max_score }}</p>
                </div>

                <!-- Position -->
                <div class="space-y-2">
                    <Label>Position</Label>
                    <Input
                        v-model="form.position"
                        type="number"
                        min="0"
                        placeholder="0"
                        :class="{ 'border-destructive': form.errors.position }"
                    />
                    <p v-if="form.errors.position" class="text-sm text-destructive">{{ form.errors.position }}</p>
                </div>

                <!-- Active toggle -->
                <div class="flex items-center gap-3">
                    <Switch :id="'is-active'" v-model:model-value="form.is_active" />
                    <Label for="is-active">Active</Label>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button type="submit" form="score-type-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ scoreType ? 'Save Changes' : 'Add Score Type' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/class-management/academic-classes/score-types';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface ScoreTypeItem {
    uuid: string;
    name: string;
    code: string;
    max_score: string;
    position: number;
    is_active: boolean;
}

interface AcademicClass {
    uuid: string;
    name: string;
}

interface Props {
    open: boolean;
    academicClass: AcademicClass;
    scoreType?: ScoreTypeItem;
    usedScore: number;
}

const props = defineProps<Props>();
const emit  = defineEmits<{ 'update:open': [value: boolean] }>();

// When editing, exclude the current scoreType's own max_score from the used total
const ownScore       = computed(() => (props.scoreType ? parseFloat(props.scoreType.max_score) : 0));
const remainingScore = computed(() => Math.max(0, 100 - props.usedScore + ownScore.value));
const maxAllowedScore = computed(() => remainingScore.value);

const form = useForm({
    name:      '',
    code:      '',
    max_score: '100',
    position:  0,
    is_active: true,
});

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        form.clearErrors();
        if (props.scoreType) {
            form.name      = props.scoreType.name;
            form.code      = props.scoreType.code;
            form.max_score = props.scoreType.max_score;
            form.position  = props.scoreType.position;
            form.is_active = props.scoreType.is_active;
        } else {
            form.name      = '';
            form.code      = '';
            form.max_score = String(remainingScore.value);
            form.position  = 0;
            form.is_active = true;
        }
    },
);

const submit = () => {
    if (props.scoreType) {
        form.put(update.url({ academic_class: props.academicClass.uuid, score_type: props.scoreType.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url({ academic_class: props.academicClass.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>
