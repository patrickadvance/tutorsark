<template>
    <div class="space-y-4">
        <div
            class="sticky top-0 z-10 flex flex-col gap-4 border-b border-border bg-background/95 py-4 backdrop-blur supports-backdrop-filter:bg-background/60"
        >
            <div
                class="flex flex-col items-center justify-between gap-2 md:flex-row"
            >
                <div v-if="title || description" class="space-y-1">
                    <Label v-if="title" class="text-base font-semibold">
                        {{ title }}
                        <span
                            v-if="
                                searchTerm.trim() ||
                                (selectedModule && selectedModule !== 'all')
                            "
                            class="text-xs text-muted-foreground"
                        >
                            (filtered)
                        </span>
                    </Label>
                    <p v-if="description" class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
                <div class="flex justify-end space-x-2">
                    <Button
                        v-if="
                            searchTerm.trim() ||
                            (selectedModule && selectedModule !== 'all')
                        "
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="clearFilters"
                    >
                        Clear Filters
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="selectAll"
                    >
                        Select All
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="deselectAll"
                    >
                        Deselect All
                    </Button>
                </div>
            </div>

            <div class="flex w-full gap-3">
                <div class="relative min-w-40 flex-1">
                    <Input
                        v-model="searchTerm"
                        type="text"
                        placeholder="Search items..."
                        class="pl-10"
                    />
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                    >
                        <Search class="h-4 w-4 text-muted-foreground" />
                    </div>
                </div>
                <Select v-model="selectedModule">
                    <SelectTrigger class="max-w-48 md:w-48">
                        <SelectValue placeholder="All Modules" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All Modules</SelectItem>
                        <SelectItem
                            v-for="module in modules"
                            :key="module.id"
                            :value="module.id.toString()"
                        >
                            {{ module.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div v-if="loading" class="flex items-center justify-center p-8">
            <div
                class="h-8 w-8 animate-spin rounded-full border-b-2 border-primary"
            ></div>
        </div>

        <div v-else-if="error" class="p-4 text-center text-destructive">
            {{ error }}
        </div>

        <div v-else class="space-y-6">
            <div
                v-for="module in filteredModules"
                :key="module.id"
                class="space-y-3"
            >
                <div
                    class="flex flex-col items-center justify-between gap-2 md:flex-row"
                >
                    <h4 class="text-sm font-semibold text-foreground">
                        {{ module.name }}
                    </h4>
                    <div class="flex justify-end gap-x-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="selectModule(module)"
                            class="text-xs"
                        >
                            Select All
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="deselectModule(module)"
                            class="text-xs"
                        >
                            Deselect All
                        </Button>
                    </div>
                </div>

                <div
                    class="grid grid-cols-1 gap-3 border-l-2 border-border pl-4 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
                >
                    <div
                        v-for="item in module[relationship]"
                        :key="item.id"
                        class="flex items-start space-x-3 rounded-lg border border-border bg-card p-3 transition-colors hover:bg-accent/50 dark:hover:bg-accent"
                    >
                        <Checkbox
                            :id="`${relationship}-${item.id}`"
                            :model-value="selectedItems.includes(item.id)"
                            @update:model-value="toggleItem(item.id)"
                        />
                        <div class="min-w-0 flex-1">
                            <Label
                                :for="`${relationship}-${item.id}`"
                                class="cursor-pointer text-sm font-medium"
                            >
                                {{ item.name }}
                            </Label>
                            <p
                                v-if="item.description"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                {{ item.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="selectedItems.length > 0"
            class="text-sm text-muted-foreground"
        >
            Selected {{ selectedItems.length }} of {{ totalItems }}
            {{ (title || 'items').toLowerCase() }}
            <span
                v-if="
                    (searchTerm.trim() ||
                        (selectedModule && selectedModule !== 'all')) &&
                    filteredItems < totalItems
                "
                class="ml-1"
            >
                ({{ filteredItems }} shown)
            </span>
        </div>

        <div
            v-else-if="
                (searchTerm.trim() ||
                    (selectedModule && selectedModule !== 'all')) &&
                filteredModules.length === 0
            "
            class="py-8 text-center text-sm text-muted-foreground"
        >
            No {{ (title || 'items').toLowerCase() }} found
            <span v-if="searchTerm.trim()">matching "{{ searchTerm }}"</span>
            <span
                v-if="
                    selectedModule &&
                    selectedModule !== 'all' &&
                    searchTerm.trim()
                "
            >
                in selected module</span
            >
            <span v-else-if="selectedModule && selectedModule !== 'all'">
                in selected module</span
            >
        </div>
    </div>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAxios } from '@/composables/useAxios';
import { Search } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

interface ModuleItem {
    id: number;
    name: string;
    description?: string | null;
}

interface Module {
    id: number;
    name: string;
    slug: string;
    [key: string]: any; // For dynamic relationship property
}

interface Props {
    modelValue: number[];
    relationship: string;
    title?: string;
    description?: string;
}

interface Emits {
    (e: 'update:modelValue', value: number[]): void;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Items',
});

const emit = defineEmits<Emits>();

const { get } = useAxios();

const modules = ref<Module[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);
const searchTerm = ref('');
const selectedModule = ref('all');

const selectedItems = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const filteredModules = computed(() => {
    let result = modules.value;

    // Filter by selected module
    if (selectedModule.value && selectedModule.value !== 'all') {
        result = result.filter(
            (module) => module.id.toString() === selectedModule.value,
        );
    }

    // Filter by search term
    if (searchTerm.value.trim()) {
        const searchLower = searchTerm.value.toLowerCase();

        result = result
            .map((module) => {
                const filteredItems =
                    module[props.relationship]?.filter(
                        (item: ModuleItem) =>
                            item.name.toLowerCase().includes(searchLower) ||
                            item.description
                                ?.toLowerCase()
                                .includes(searchLower),
                    ) || [];

                return {
                    ...module,
                    [props.relationship]: filteredItems,
                };
            })
            .filter((module) => module[props.relationship].length > 0);
    }

    return result;
});

const totalItems = computed(() => {
    return modules.value.reduce((total, module) => {
        return total + (module[props.relationship]?.length || 0);
    }, 0);
});

const filteredItems = computed(() => {
    return filteredModules.value.reduce((total, module) => {
        return total + (module[props.relationship]?.length || 0);
    }, 0);
});

const fetchModules = async () => {
    loading.value = true;
    error.value = null;

    try {
        const params = new URLSearchParams({
            relationship: props.relationship,
        });

        const data = await get(`/api/modules?${params}`);
        modules.value = data || [];
    } catch (err) {
        error.value =
            err instanceof Error ? err.message : 'Failed to fetch modules';
    } finally {
        loading.value = false;
    }
};

const getAllItems = (): ModuleItem[] => {
    const items: ModuleItem[] = [];
    modules.value.forEach((module) => {
        if (module[props.relationship]) {
            items.push(...module[props.relationship]);
        }
    });
    return items;
};

const toggleItem = (itemId: number) => {
    const current = [...selectedItems.value];
    const index = current.indexOf(itemId);

    if (index > -1) {
        current.splice(index, 1);
    } else {
        current.push(itemId);
    }

    selectedItems.value = current;
};

const selectAll = () => {
    selectedItems.value = getAllItems().map((item) => item.id);
};

const deselectAll = () => {
    selectedItems.value = [];
};

const clearFilters = () => {
    searchTerm.value = '';
    selectedModule.value = 'all';
};

const selectModule = (module: Module) => {
    const moduleItems = module[props.relationship] || [];
    const moduleIds = moduleItems.map((item: ModuleItem) => item.id);
    const current = [...selectedItems.value];

    moduleIds.forEach((id: number) => {
        if (!current.includes(id)) {
            current.push(id);
        }
    });

    selectedItems.value = current;
};

const deselectModule = (module: Module) => {
    const moduleItems = module[props.relationship] || [];
    const moduleIds = moduleItems.map((item: ModuleItem) => item.id);
    const current = selectedItems.value.filter((id) => !moduleIds.includes(id));

    selectedItems.value = current;
};

onMounted(() => {
    fetchModules();
});
</script>
