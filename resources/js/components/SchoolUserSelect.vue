<template>
    <div class="space-y-2">
        <Label :for="id">{{ label }} <span v-if="required" class="text-destructive">*</span></Label>
        <Popover v-model:open="open">
            <PopoverTrigger as-child>
                <Button
                    :id="id"
                    variant="outline"
                    role="combobox"
                    :aria-expanded="open"
                    :class="cn('w-full font-normal', !selectedUser && 'text-muted-foreground', error && 'border-destructive')"
                >
                    <span class="grid w-full grid-cols-[1fr_auto] items-center gap-2">
                        <span v-if="selectedUser" class="truncate text-left">{{ selectedUser.name }} ({{ selectedUser.email }})</span>
                        <span v-else class="text-left">{{ placeholder }}</span>
                        <ChevronsUpDown class="h-4 w-4 shrink-0 opacity-50" />
                    </span>
                </Button>
            </PopoverTrigger>
            <PopoverContent class="w-[--reka-popover-trigger-width] p-0" align="start">
                <Command :filter-function="filterCommand">
                    <CommandInput
                        :model-value="searchQuery"
                        placeholder="Search users..."
                        @update:model-value="onSearchInput"
                    />
                    <CommandList>
                        <CommandEmpty>
                            <span v-if="loading" class="flex items-center justify-center gap-2">
                                <Loader2 class="h-4 w-4 animate-spin" />
                                Searching...
                            </span>
                            <span v-else>No users found.</span>
                        </CommandEmpty>
                        <CommandGroup>
                            <CommandItem
                                v-for="user in availableUsers"
                                :key="user.id"
                                :value="user.name + ' ' + user.email"
                                @select="() => selectUser(user)"
                            >
                                <div class="flex min-w-0 flex-1 flex-col">
                                    <span class="truncate text-sm">{{ user.name }}</span>
                                    <span class="truncate text-xs text-muted-foreground">{{ user.email }}</span>
                                </div>
                                <Check :class="cn('ml-2 h-4 w-4 shrink-0', modelValue === user.id ? 'opacity-100' : 'opacity-0')" />
                            </CommandItem>
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
    </div>
</template>

<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Check, ChevronsUpDown, Loader2 } from 'lucide-vue-next';
import { useAxios } from '@/composables/useAxios';
import Api from '@/actions/App/Modules/School/UserManagement/Http/Controllers/Api';
import { computed, onMounted, ref, watch } from 'vue';

export interface UserOption {
    id: number;
    name: string;
    email: string;
}

const props = withDefaults(defineProps<{
    modelValue?: number;
    users?: UserOption[];
    label?: string;
    placeholder?: string;
    id?: string;
    error?: string;
    required?: boolean;
    excludeStaff?: boolean;
    excludeStudents?: boolean;
    excludeEnrolledInSession?: number;
    excludeIds?: number[];
    /** Custom API URL to fetch users from. Defaults to /api/users. A ?search= param will be appended. */
    fetchUrl?: string;
    /** Restrict results to users that have a specific relation, e.g. 'staffProfile'. Sent to the
     * API as ?has_relation=<value>. The backend allowlists accepted values. */
    hasRelation?: string;
}>(), {
    label: 'User',
    placeholder: 'Select a user...',
    id: 'school-user-select',
    required: false,
    excludeStaff: false,
    excludeStudents: false,
    excludeEnrolledInSession: undefined,
    excludeIds: undefined,
    hasRelation: undefined,
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: number): void;
}>();

const { get } = useAxios();

const open = ref(false);
const fetchedUsers = ref<UserOption[]>([]);
const loading = ref(false);
const searchQuery = ref('');

// Use provided users or fetched users
const availableUsers = computed(() => {
    if (props.users?.length) return props.users;
    return fetchedUsers.value;
});

// Find the currently selected user object
const selectedUser = computed(() => {
    if (!props.modelValue) return undefined;
    return availableUsers.value.find(u => u.id === props.modelValue);
});

// Pass-through filter — let Command handle text matching on the value string
const filterCommand = (list: string[], query: string) => {
    if (!query.trim()) return list;
    const q = query.toLowerCase();
    return list.filter(item => item.toLowerCase().includes(q));
};

const selectUser = (user: UserOption) => {
    emit('update:modelValue', user.id);
    open.value = false;
};

const onSearchInput = (val: string | number) => {
    searchQuery.value = String(val);
};

const fetchUsers = async (search?: string) => {
    try {
        loading.value = true;
        const params = new URLSearchParams();
        if (search) params.set('search', search);
        if (!props.fetchUrl && props.excludeStaff) params.set('exclude_staff', '1');
        if (!props.fetchUrl && props.excludeStudents) params.set('exclude_students', '1');
        if (!props.fetchUrl && props.excludeEnrolledInSession) params.set('exclude_enrolled_in_session', String(props.excludeEnrolledInSession));
        if (!props.fetchUrl && props.excludeIds?.length) {
            props.excludeIds.forEach(id => params.append('exclude_ids[]', String(id)));
        }
        if (!props.fetchUrl && props.hasRelation) params.set('has_relation', props.hasRelation);
        const qs = params.toString();

        const baseUrl = props.fetchUrl ?? Api.UserController.url();
        fetchedUsers.value = await get<UserOption[]>(`${baseUrl}${qs ? `?${qs}` : ''}`);
    } catch (error) {
        console.error('Error fetching users:', error);
        fetchedUsers.value = [];
    } finally {
        loading.value = false;
    }
};

// Debounced server-side search when no users prop is provided
let debounceTimer: ReturnType<typeof setTimeout>;
watch(searchQuery, (val) => {
    if (props.users?.length) return; // client-side filtering only
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        fetchUsers(val);
    }, 300);
});

onMounted(() => {
    if (!props.users?.length) {
        fetchUsers();
    }
});
</script>
