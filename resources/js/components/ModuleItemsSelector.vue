<template>
    <div class="space-y-3">
        <!-- Header bar -->
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div v-if="title || description" class="space-y-0.5">
                <Label v-if="title" class="text-base font-semibold">{{ title }}</Label>
                <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-sm text-muted-foreground">
                    {{ selectedItems.length }} / {{ totalItems }} selected
                </span>
                <Button type="button" variant="outline" size="sm" @click="selectAll">
                    Select All
                </Button>
                <Button type="button" variant="outline" size="sm" @click="deselectAll">
                    Deselect All
                </Button>
            </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center p-12">
            <div class="h-7 w-7 animate-spin rounded-full border-b-2 border-primary"></div>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="p-4 text-center text-sm text-destructive">
            {{ error }}
        </div>

        <!-- Tab strip + items panel -->
        <div v-else class="overflow-hidden rounded-lg border border-border">
            <!-- Search + scope actions -->
            <div class="flex items-center gap-2 border-b border-border px-3 py-2">
                <div class="relative min-w-0 flex-1">
                    <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="searchTerm"
                        type="text"
                        placeholder="Search across all modules..."
                        class="h-8 pl-8 pr-7 text-sm"
                    />
                    <button
                        v-if="searchTerm"
                        type="button"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                        @click="searchTerm = ''"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>
                <span v-if="searchTerm.trim()" class="shrink-0 text-xs text-muted-foreground">
                    {{ filteredModules.length }} module{{ filteredModules.length !== 1 ? 's' : '' }}
                </span>
                <template v-else-if="activeModule">
                    <Button type="button" variant="ghost" size="sm" class="h-8 shrink-0 px-2 text-xs" @click="selectModule(activeModule)">
                        Select All
                    </Button>
                    <Button type="button" variant="ghost" size="sm" class="h-8 shrink-0 px-2 text-xs" @click="deselectModule(activeModule)">
                        None
                    </Button>
                </template>
            </div>

            <!-- Horizontal scrollable tab strip (filtered) -->
            <Carousel
                :opts="{ align: 'start', dragFree: true, containScroll: 'trimSnaps' }"
                class="border-b border-border bg-muted/30"
            >
                <CarouselContent class="ml-0 px-8">
                    <CarouselItem
                        v-for="module in filteredModules"
                        :key="module.id"
                        class="basis-auto pl-0"
                    >
                        <button
                            type="button"
                            class="flex shrink-0 items-center gap-1.5 whitespace-nowrap px-4 py-2.5 text-sm transition-colors"
                            :class="
                                activeModuleId === module.id
                                    ? 'border-b-2 border-primary font-medium text-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="activeModuleId = module.id"
                        >
                            {{ module.name }}
                            <span
                                v-if="moduleSelectedCount(module) > 0"
                                class="rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-semibold leading-none text-primary-foreground"
                            >
                                {{ moduleSelectedCount(module) }}
                            </span>
                        </button>
                    </CarouselItem>
                </CarouselContent>
                <CarouselPrevious
                    type="button"
                    class="left-0 top-0 bottom-0 h-auto w-8 translate-y-0 rounded-none border-y-0 border-l-0 bg-muted/50 shadow-none hover:bg-muted disabled:opacity-0"
                />
                <CarouselNext
                    type="button"
                    class="right-0 top-0 bottom-0 h-auto w-8 translate-y-0 rounded-none border-y-0 border-r-0 bg-muted/50 shadow-none hover:bg-muted disabled:opacity-0"
                />
            </Carousel>

            <!-- Items grid -->
            <ScrollArea v-if="filteredModules.length > 0 && activeModule" class="h-80">
                <div
                    v-if="visibleItems.length > 0"
                    class="grid grid-cols-1 gap-2 p-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <label
                        v-for="item in visibleItems"
                        :key="item.id"
                        :for="`${relationship}-${item.id}`"
                        class="flex cursor-pointer items-start gap-2.5 rounded-md border border-border bg-card p-2.5 transition-colors hover:bg-accent/50"
                        :class="{ 'border-primary/40 bg-primary/5': selectedItems.includes(item.id) }"
                    >
                        <Checkbox
                            :id="`${relationship}-${item.id}`"
                            :model-value="selectedItems.includes(item.id)"
                            class="mt-0.5 shrink-0"
                            @update:model-value="toggleItem(item.id)"
                        />
                        <div class="min-w-0">
                            <p class="text-sm font-medium leading-snug">{{ item.name }}</p>
                            <p v-if="item.description" class="mt-0.5 text-xs text-muted-foreground">
                                {{ item.description }}
                            </p>
                        </div>
                    </label>
                </div>
                <div v-else class="flex h-32 items-center justify-center text-sm text-muted-foreground">
                    No items found
                </div>
            </ScrollArea>

            <!-- Empty state -->
            <div v-else class="flex h-32 items-center justify-center text-sm text-muted-foreground">
                <span v-if="searchTerm.trim()">No results for "{{ searchTerm }}"</span>
                <span v-else>No items available</span>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '@/components/ui/carousel';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ScrollArea } from '@/components/ui/scroll-area';
import { useAxios } from '@/composables/useAxios';
import { Search, X } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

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
const activeModuleId = ref<number | null>(null);
const selectedItems = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const activeModule = computed(() =>
    modules.value.find((m) => m.id === activeModuleId.value) ?? null,
);

const filteredModules = computed(() => {
    const q = searchTerm.value.trim().toLowerCase();
    if (!q) return modules.value;
    return modules.value.filter((module) =>
        (module[props.relationship] || []).some(
            (item: ModuleItem) =>
                item.name.toLowerCase().includes(q) ||
                item.description?.toLowerCase().includes(q),
        ),
    );
});

// When search changes, ensure active tab is still in filtered results
watch(filteredModules, (filtered) => {
    if (!filtered.find((m) => m.id === activeModuleId.value)) {
        activeModuleId.value = filtered[0]?.id ?? null;
    }
});

const visibleItems = computed(() => {
    if (!activeModule.value) return [];
    const items: ModuleItem[] = activeModule.value[props.relationship] || [];
    const q = searchTerm.value.trim().toLowerCase();
    if (!q) return items;
    return items.filter(
        (item) =>
            item.name.toLowerCase().includes(q) ||
            item.description?.toLowerCase().includes(q),
    );
});

const allItems = computed<ModuleItem[]>(() =>
    modules.value.flatMap((module) => module[props.relationship] || []),
);

const totalItems = computed(() => allItems.value.length);

const moduleSelectedCount = (module: Module): number => {
    const ids = (module[props.relationship] || []).map((i: ModuleItem) => i.id);
    return selectedItems.value.filter((id) => ids.includes(id)).length;
};

const fetchModules = async () => {
    loading.value = true;
    error.value = null;
    try {
        const data = await get(`/api/modules?relationship=${props.relationship}`);
        modules.value = data || [];
        activeModuleId.value = modules.value[0]?.id ?? null;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'Failed to fetch modules';
    } finally {
        loading.value = false;
    }
};

const toggleItem = (itemId: number) => {
    const current = new Set(selectedItems.value);
    if (current.has(itemId)) {
        current.delete(itemId);
    } else {
        current.add(itemId);
    }
    selectedItems.value = [...current];
};

const selectAll = () => {
    selectedItems.value = allItems.value.map((item) => item.id);
};

const deselectAll = () => {
    selectedItems.value = [];
};

const selectModule = (module: Module) => {
    const ids = new Set<number>((module[props.relationship] || []).map((item: ModuleItem) => item.id));
    selectedItems.value = [...new Set<number>([...selectedItems.value, ...ids])];
};

const deselectModule = (module: Module) => {
    const ids = new Set((module[props.relationship] || []).map((item: ModuleItem) => item.id));
    selectedItems.value = selectedItems.value.filter((id) => !ids.has(id));
};

onMounted(() => {
    fetchModules();
});
</script>


