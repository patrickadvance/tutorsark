<template>
    <div class="space-y-2">
        <Popover v-model:open="open">
            <!-- Trigger -->
            <PopoverTrigger as-child>
                <Button
                    type="button"
                    variant="outline"
                    role="combobox"
                    :aria-expanded="open"
                    :class="cn('w-full justify-between font-normal', !modelValue.length && 'text-muted-foreground')"
                >
                    <span v-if="modelValue.length === 0">{{ placeholder }}</span>
                    <span v-else class="flex items-center gap-2">
                        <span>{{ modelValue.length }} type{{ modelValue.length === 1 ? '' : 's' }} selected</span>
                        <span class="inline-flex items-center rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                            {{ modelValue.length }}
                        </span>
                    </span>
                    <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>

            <!-- Dropdown -->
            <PopoverContent class="w-[--reka-popover-trigger-width] p-0" align="start">
                <Command :filter-function="filterCommand">
                    <CommandInput placeholder="Search file types…" />
                    <CommandList class="max-h-60">
                        <CommandEmpty>No file types found.</CommandEmpty>
                        <template v-for="group in props.options" :key="group.group">
                            <CommandGroup :heading="group.group">
                                <CommandItem
                                    v-for="opt in group.options"
                                    :key="opt.value"
                                    :value="opt.label + ' ' + opt.value"
                                    @select="toggle(opt.value)"
                                >
                                    <div
                                        :class="cn(
                                            'mr-2 flex h-4 w-4 shrink-0 items-center justify-center rounded-sm border border-primary',
                                            modelValue.includes(opt.value)
                                                ? 'bg-primary text-primary-foreground'
                                                : 'opacity-50'
                                        )"
                                    >
                                        <Check v-if="modelValue.includes(opt.value)" class="h-3 w-3" />
                                    </div>
                                    <span class="truncate">{{ opt.label }}</span>
                                </CommandItem>
                            </CommandGroup>
                        </template>
                    </CommandList>

                    <!-- Footer -->
                    <div class="flex items-center justify-between border-t px-3 py-2">
                        <span class="text-xs text-muted-foreground">
                            {{ modelValue.length }} of {{ totalCount }} selected
                        </span>
                        <button
                            v-if="modelValue.length > 0"
                            type="button"
                            class="text-xs text-muted-foreground underline-offset-2 hover:text-foreground hover:underline"
                            @click.prevent="clearAll"
                        >
                            Clear all
                        </button>
                    </div>
                </Command>
            </PopoverContent>
        </Popover>

        <!-- Selected chips -->
        <div v-if="modelValue.length > 0" class="flex flex-wrap gap-1.5">
            <span
                v-for="val in modelValue"
                :key="val"
                class="inline-flex items-center gap-1 rounded-md border bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground"
            >
                {{ labelFor(val) }}
                <button
                    type="button"
                    class="ml-0.5 rounded-sm opacity-60 transition-opacity hover:opacity-100 focus:outline-none"
                    @click="remove(val)"
                >
                    <X class="h-3 w-3" />
                    <span class="sr-only">Remove {{ labelFor(val) }}</span>
                </button>
            </span>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Check, ChevronsUpDown, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';

interface FileTypeOption {
    value: string;
    label: string;
}

interface FileTypeGroup {
    group: string;
    options: FileTypeOption[];
}

const props = withDefaults(defineProps<{
    modelValue: string[];
    options: FileTypeGroup[];
    placeholder?: string;
}>(), {
    placeholder: 'Select file types…',
});

const emit = defineEmits<{
    'update:modelValue': [value: string[]];
}>();

const open = ref(false);

const flatOptions = computed<FileTypeOption[]>(() =>
    props.options.flatMap(g => g.options)
);

const totalCount = computed(() => flatOptions.value.length);

const labelFor = (value: string): string =>
    flatOptions.value.find(o => o.value === value)?.label ?? value;

// Let Command handle text filtering on the "label + value" string we pass as :value
const filterCommand = (list: string[], query: string) => {
    if (!query.trim()) return list;
    const q = query.toLowerCase();
    return list.filter(item => item.toLowerCase().includes(q));
};

const toggle = (value: string) => {
    const current = [...props.modelValue];
    const idx = current.indexOf(value);
    if (idx === -1) current.push(value);
    else current.splice(idx, 1);
    emit('update:modelValue', current);
};

const remove = (value: string) => {
    emit('update:modelValue', props.modelValue.filter(v => v !== value));
};

const clearAll = () => {
    emit('update:modelValue', []);
};
</script>
