<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Label } from '@/components/ui/label';
import { Check, ChevronsUpDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export interface SchoolOption {
    id: number;
    name: string;
}

const props = withDefaults(defineProps<{
    /** The selected school ID (use with v-model) */
    modelValue?: number | null;
    /** List of schools to pick from */
    schools: SchoolOption[];
    label?: string;
    placeholder?: string;
    /** Show "All schools" option that emits null */
    allowAll?: boolean;
    allLabel?: string;
    id?: string;
    error?: string;
    required?: boolean;
    disabled?: boolean;
}>(), {
    modelValue: null,
    label: '',
    placeholder: 'Select a school…',
    allowAll: false,
    allLabel: 'All schools',
    id: 'school-select',
    required: false,
    disabled: false,
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void;
}>();

const open = ref(false);
const search = ref('');

const filteredSchools = computed(() => {
    const q = search.value.toLowerCase().trim();
    return q ? props.schools.filter(s => s.name.toLowerCase().includes(q)) : props.schools;
});

const selectedSchool = computed(() =>
    props.modelValue != null
        ? props.schools.find(s => s.id === props.modelValue) ?? null
        : null
);

function select(school: SchoolOption | null) {
    emit('update:modelValue', school?.id ?? null);
    search.value = '';
    open.value = false;
}
</script>

<template>
    <div class="space-y-2">
        <Label v-if="label" :for="id">
            {{ label }} <span v-if="required" class="text-destructive">*</span>
        </Label>

        <Popover v-model:open="open">
            <PopoverTrigger as-child>
                <Button
                    :id="id"
                    variant="outline"
                    role="combobox"
                    :disabled="disabled"
                    :aria-expanded="open"
                    :class="cn(
                        'w-full justify-between font-normal',
                        !selectedSchool && 'text-muted-foreground',
                        error && 'border-destructive',
                    )"
                >
                    <span class="truncate text-left">
                        {{ selectedSchool ? selectedSchool.name : (allowAll ? allLabel : placeholder) }}
                    </span>
                    <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>

            <PopoverContent class="w-[--reka-popover-trigger-width] p-0" align="start">
                <Command :filter-function="() => []">
                    <CommandInput
                        v-model="search"
                        placeholder="Search schools…"
                    />
                    <CommandList>
                        <CommandEmpty>No schools found.</CommandEmpty>
                        <CommandGroup>
                            <CommandItem
                                v-if="allowAll"
                                value="__all__"
                                @select="() => select(null)"
                            >
                                <Check :class="cn('mr-2 h-4 w-4', modelValue == null ? 'opacity-100' : 'opacity-0')" />
                                {{ allLabel }}
                            </CommandItem>
                            <CommandItem
                                v-for="school in filteredSchools"
                                :key="school.id"
                                :value="school.name"
                                @select="() => select(school)"
                            >
                                <Check :class="cn('mr-2 h-4 w-4', modelValue === school.id ? 'opacity-100' : 'opacity-0')" />
                                {{ school.name }}
                            </CommandItem>
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>

        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
    </div>
</template>
