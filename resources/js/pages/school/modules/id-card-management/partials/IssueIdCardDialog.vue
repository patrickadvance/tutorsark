<template>
    <Dialog :open="open" @update:open="$emit('update:open', $event)">
        <DialogScrollContent class="max-w-md">
            <DialogHeader>
                <DialogTitle>Issue Staff ID Card</DialogTitle>
                <DialogDescription>
                    Search for a staff member to issue an ID card. Student cards are issued automatically on enrollment.
                </DialogDescription>
            </DialogHeader>

            <form id="issue-id-card-form" class="space-y-4" @submit.prevent="submit">
                <!-- Staff search -->
                <div class="space-y-2">
                    <Label>Staff Member</Label>
                    <Popover v-model:open="searchOpen">
                        <PopoverTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                role="combobox"
                                :aria-expanded="searchOpen"
                                :class="cn('w-full justify-between font-normal', !selected && 'text-muted-foreground')"
                            >
                                <span v-if="selected" class="truncate">{{ selected.name }} ({{ selected.number }})</span>
                                <span v-else>Search staff…</span>
                                <ChevronsUpDown class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent class="w-[--reka-popover-trigger-width] p-0" align="start">
                            <Command :filter-function="passthroughFilter">
                                <CommandInput
                                    :model-value="searchQuery"
                                    placeholder="Search by name or number…"
                                    @update:model-value="onSearchInput"
                                />
                                <CommandList>
                                    <CommandEmpty>
                                        <span v-if="loading" class="flex items-center justify-center gap-2 py-2">
                                            <Loader2 class="h-4 w-4 animate-spin" />
                                            Searching…
                                        </span>
                                        <span v-else>No results found.</span>
                                    </CommandEmpty>
                                    <CommandGroup>
                                        <CommandItem
                                            v-for="result in searchResults"
                                            :key="result.uuid"
                                            :value="result.uuid"
                                            @select="() => selectPerson(result)"
                                        >
                                            <div class="flex min-w-0 flex-1 flex-col">
                                                <span class="truncate text-sm">{{ result.name }}</span>
                                                <span class="truncate text-xs text-muted-foreground">{{ result.number }}</span>
                                            </div>
                                            <Check
                                                :class="cn('ml-2 h-4 w-4 shrink-0', selected?.uuid === result.uuid ? 'opacity-100' : 'opacity-0')"
                                            />
                                        </CommandItem>
                                    </CommandGroup>
                                </CommandList>
                            </Command>
                        </PopoverContent>
                    </Popover>
                </div>

                <!-- RFID UID -->
                <div class="space-y-2">
                    <Label for="rfid-uid">RFID UID <span class="text-muted-foreground text-xs">(optional)</span></Label>
                    <Input id="rfid-uid" v-model="form.rfid_uid" placeholder="e.g. A1B2C3D4" />
                    <p v-if="form.errors.rfid_uid" class="text-sm text-destructive">{{ form.errors.rfid_uid }}</p>
                </div>

                <!-- Issued At -->
                <div class="space-y-2">
                    <Label for="issued-at">Issued At</Label>
                    <Input id="issued-at" type="date" v-model="form.issued_at" />
                    <p v-if="form.errors.issued_at" class="text-sm text-destructive">{{ form.errors.issued_at }}</p>
                </div>

                <!-- Expires At -->
                <div class="space-y-2">
                    <Label for="expires-at">Expires At <span class="text-muted-foreground text-xs">(optional)</span></Label>
                    <Input id="expires-at" type="date" v-model="form.expires_at" />
                    <p v-if="form.errors.expires_at" class="text-sm text-destructive">{{ form.errors.expires_at }}</p>
                </div>
            </form>

            <DialogFooter>
                <Button type="button" variant="outline" @click="$emit('update:open', false)">Cancel</Button>
                <Button
                    type="submit"
                    form="issue-id-card-form"
                    :disabled="!selected || form.processing"
                >
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    Issue Card
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Dialog, DialogScrollContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { useAxios } from '@/composables/useAxios';
import { issue as issueForStaff } from '@/routes/school/id-card-management/staff';
import { useForm } from '@inertiajs/vue3';
import { Check, ChevronsUpDown, Loader2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface SearchResult {
    uuid: string;
    name: string;
    number: string;
}

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', v: boolean): void;
}>();

const { get } = useAxios();

const searchOpen = ref(false);
const searchQuery = ref('');
const searchResults = ref<SearchResult[]>([]);
const loading = ref(false);
const selected = ref<SearchResult | null>(null);

const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    rfid_uid:   '',
    issued_at:  today,
    expires_at: '',
});

// Bypass client-side filtering — search is done server-side
const passthroughFilter = (list: string[]) => list;

function clearSelection() {
    selected.value = null;
    searchQuery.value = '';
    searchResults.value = [];
}

function selectPerson(result: SearchResult) {
    selected.value = result;
    searchOpen.value = false;
}

const onSearchInput = (val: string | number) => {
    searchQuery.value = String(val);
};

let debounceTimer: ReturnType<typeof setTimeout>;

watch(searchQuery, (val) => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => fetchResults(val), 300);
});

watch(searchOpen, (isOpen) => {
    if (isOpen && searchResults.value.length === 0) {
        fetchResults('');
    }
});

async function fetchResults(search: string) {
    try {
        loading.value = true;
        const qs = search ? `?search=${encodeURIComponent(search)}` : '';
        searchResults.value = await get<SearchResult[]>(`/api/id-card-management/staff${qs}`);
    } catch {
        searchResults.value = [];
    } finally {
        loading.value = false;
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            clearSelection();
            form.reset();
            form.clearErrors();
            form.issued_at = today;
        }
    },
);

function submit() {
    if (!selected.value) return;
    form.post(issueForStaff.url(selected.value.uuid), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
}
</script>
