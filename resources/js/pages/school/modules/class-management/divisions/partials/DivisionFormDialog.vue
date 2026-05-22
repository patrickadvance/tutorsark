<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ division ? 'Edit Division' : 'New Division' }}</DialogTitle>
                <DialogDescription>
                    {{ division ? 'Update division details.' : 'Create a new school division (e.g. Primary, Secondary).' }}
                </DialogDescription>
            </DialogHeader>

            <form id="division-dialog-form" class="space-y-4" @submit.prevent="submit">

                <!-- Name -->
                <div class="space-y-2">
                    <Label for="div-name">Name <span class="text-destructive">*</span></Label>
                    <Input
                        id="div-name"
                        v-model="form.name"
                        placeholder="e.g. Primary School"
                        :class="{ 'border-destructive': form.errors.name }"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                </div>

                <!-- Code -->
                <div class="space-y-2">
                    <Label for="div-code">
                        Code
                        <span v-if="!division" class="text-destructive">*</span>
                        <span v-else class="text-xs font-normal text-muted-foreground">(cannot be changed)</span>
                    </Label>
                    <div v-if="division" class="flex h-9 items-center rounded-md border bg-muted/50 px-3 font-mono text-sm font-semibold tracking-widest">
                        {{ form.code }}
                    </div>
                    <template v-else>
                        <div class="flex gap-2">
                            <Input
                                id="div-code"
                                v-model="form.code"
                                placeholder="e.g. PRI"
                                minlength="3"
                                maxlength="3"
                                class="uppercase"
                                :class="{ 'border-destructive': form.errors.code }"
                                required
                                @input="codeAutoSync = false"
                            />
                            <Button type="button" variant="outline" size="icon" title="Re-generate from name" @click="form.code = genCode(form.name); codeAutoSync = false">
                                <RefreshCw class="h-4 w-4" />
                            </Button>
                        </div>
                        <p class="text-xs text-muted-foreground">Exactly 3 uppercase letters, auto-generated from the name.</p>
                    </template>
                    <p v-if="form.errors.code" class="text-sm text-destructive">{{ form.errors.code }}</p>
                </div>

                <!-- Head Title -->
                <div class="space-y-2">
                    <Label for="div-head-title">Head Title</Label>
                    <Input
                        id="div-head-title"
                        v-model="form.head_title"
                        placeholder="e.g. Head Teacher"
                        :class="{ 'border-destructive': form.errors.head_title }"
                    />
                    <p class="text-xs text-muted-foreground">The role title for the person who heads this division.</p>
                    <p v-if="form.errors.head_title" class="text-sm text-destructive">{{ form.errors.head_title }}</p>
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <Label for="div-description">Description</Label>
                    <Textarea
                        id="div-description"
                        v-model="form.description"
                        placeholder="Optional notes about this division..."
                        rows="2"
                        :class="{ 'border-destructive': form.errors.description }"
                    />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>

                <!-- Order -->
                <div class="space-y-2">
                    <Label for="div-order">Display Order <span class="text-destructive">*</span></Label>
                    <Input
                        id="div-order"
                        v-model.number="form.order"
                        type="number"
                        min="1"
                        :class="{ 'border-destructive': form.errors.order }"
                        required
                    />
                    <p class="text-xs text-muted-foreground">Must be unique. Lower numbers appear first.</p>
                    <p v-if="form.errors.order" class="text-sm text-destructive">{{ form.errors.order }}</p>
                </div>

            </form>

            <DialogFooter>
                <Button type="button" variant="outline" :disabled="form.processing" @click="$emit('update:open', false)">
                    Cancel
                </Button>
                <Button type="submit" form="division-dialog-form" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ division ? 'Update Division' : 'Create Division' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { store, update } from '@/routes/school/class-management/divisions';
import { Button } from '@/components/ui/button';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useForm } from '@inertiajs/vue3';
import { Loader2, RefreshCw } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Division {
    uuid: string;
    name: string;
    code: string;
    head_title: string;
    description?: string;
    order: number;
}

const props = defineProps<{
    open: boolean;
    division?: Division | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const genCode = (name: string): string => {
    if (!name.trim()) return '';
    const words = name.trim().split(/\s+/).filter(Boolean);
    let code = words.map(w => w[0]).join('');
    if (code.length < 3) code = name.replace(/\s+/g, '').slice(0, 3);
    while (code.length < 3) code += code[code.length - 1];
    return code.toUpperCase().slice(0, 3);
};

const form = useForm({
    name:        props.division?.name        ?? '',
    code:        props.division?.code        ?? '',
    head_title:  props.division?.head_title  ?? 'Head Teacher',
    description: props.division?.description ?? '',
    order:       props.division?.order       ?? 1,
});

const codeAutoSync = ref(!props.division);

watch(() => form.name, (name) => {
    if (codeAutoSync.value) form.code = genCode(name);
});

watch(
    () => [props.open, props.division],
    () => {
        if (props.open) {
            form.reset();
            form.clearErrors();
            form.name        = props.division?.name        ?? '';
            form.code        = props.division?.code        ?? '';
            form.head_title  = props.division?.head_title  ?? 'Head Teacher';
            form.description = props.division?.description ?? '';
            form.order       = props.division?.order       ?? 1;
            codeAutoSync.value = !props.division;
        }
    },
    { deep: true },
);

const submit = () => {
    if (props.division) {
        form.put(update.url({ division: props.division.uuid }), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    } else {
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => emit('update:open', false),
        });
    }
};
</script>
