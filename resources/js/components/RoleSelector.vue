<template>
  <div class="flex flex-col gap-y-4 pt-4">
    <div v-if="title || description" class="space-y-1">
      <Label v-if="title" class="text-base font-semibold">{{ title }}</Label>
      <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
    </div>
    
    <!-- Search Input -->
    <div class="relative">
      <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
      <Input
        v-model="searchQuery"
        placeholder="Search roles..."
        class="pl-10 pr-10"
        :disabled="loading"
        @keydown.escape="searchQuery = ''"
      />
      <button
        v-if="searchQuery && !loading"
        @click="searchQuery = ''"
        class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors"
        type="button"
        title="Clear search"
      >
        <X class="h-4 w-4" />
      </button>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex items-center justify-center py-8">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
      <span class="ml-2 text-muted-foreground">Loading roles...</span>
    </div>

    <!-- Error State -->
    <div v-else-if="fetchError" class="text-center py-8">
      <p class="text-destructive mb-2">{{ fetchError }}</p>
      <button 
        @click="fetchRoles" 
        class="text-primary hover:underline text-sm"
      >
        Try again
      </button>
    </div>

    <!-- Roles Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
      <div 
        v-for="role in filteredRoles" 
        :key="role.id" 
        class="flex items-start space-x-3 rounded-lg border border-border bg-card p-3 transition-colors hover:bg-accent/50 dark:hover:bg-accent"
      >
        <Checkbox 
          :id="`role-${role.id}`"
          :model-value="selectedRoles.includes(role.id)"
          @update:model-value="(checked: boolean | 'indeterminate') => toggleRole(role.id, checked)"
        />
         <div class="min-w-0 flex-1">
            <Label :for="`role-${role.id}`" class="cursor-pointer text-sm font-medium">
                <span v-html="highlightMatch(role.name)"></span>
            </Label>
            <p v-if="role.description"  class="mt-1 text-xs text-muted-foreground">
                <span v-html="highlightMatch(role.description)"></span>
            </p>
         </div>
      </div>
    </div>

    <!-- No Results Message -->
    <div v-if="filteredRoles.length === 0 && searchQuery" class="text-center py-4 text-muted-foreground">
      No roles found matching "{{ searchQuery }}"
    </div>

    <!-- Search Results Count -->
    <div v-if="searchQuery && filteredRoles.length > 0" class="text-sm text-muted-foreground">
      {{ filteredRoles.length }} role{{ filteredRoles.length === 1 ? '' : 's' }} found
    </div>

    <!-- Selection Summary -->
    <div v-if="selectedRoles.length > 0" class="text-sm text-muted-foreground">
      {{ selectedRoles.length }} role{{ selectedRoles.length === 1 ? '' : 's' }} selected
    </div>

    <!-- Error Message -->
    <p v-if="error" class="text-sm text-destructive">
      {{ error }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted } from 'vue'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Search, X } from 'lucide-vue-next'
import { useAxios } from '@/composables/useAxios'

interface Role {
  id: number
  name: string
  description?: string
}

interface Props {
  modelValue: number[]
  title?: string
  description?: string
  error?: string
}

interface Emits {
  (e: 'update:modelValue', value: number[]): void
}

const props = withDefaults(defineProps<Props>(), {
  title: 'Roles',
})

const emit = defineEmits<Emits>()

// API composable
const { get } = useAxios()

// State
const searchQuery = ref('')
const roles = ref<Role[]>([])
const loading = ref(true)
const fetchError = ref<string | null>(null)

// Fetch roles from server
const fetchRoles = async (): Promise<void> => {
  try {
    loading.value = true
    fetchError.value = null
    
    roles.value = await get<Role[]>('/api/authorization-management/roles')
  } catch (error) {
    console.error('Error fetching roles:', error)
    fetchError.value = 'Failed to load roles'
    roles.value = []
  } finally {
    loading.value = false
  }
}

// Initialize component
onMounted(() => {
  fetchRoles()
})

// Search functionality
const filteredRoles = computed(() => {
  if (!searchQuery.value.trim()) {
    return roles.value
  }
  
  const query = searchQuery.value.toLowerCase().trim()
  return roles.value.filter(role => 
    role.name.toLowerCase().includes(query) ||
    (role.description && role.description.toLowerCase().includes(query))
  )
})

const selectedRoles = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const toggleRole = (roleId: number, checked: boolean | 'indeterminate') => {
  const current = [...selectedRoles.value]
  const index = current.indexOf(roleId)
  
  if (checked === true && index === -1) {
    current.push(roleId)
  } else if (checked !== true && index > -1) {
    current.splice(index, 1)
  }
  
  selectedRoles.value = current
}

const highlightMatch = (text: string): string => {
  if (!searchQuery.value.trim()) {
    return text
  }
  
  const query = searchQuery.value.trim()
  const regex = new RegExp(`(${query})`, 'gi')
  return text.replace(regex, '<mark class="bg-yellow-200 dark:bg-yellow-500/30 text-yellow-900 dark:text-yellow-300 px-1 rounded">$1</mark>')
}
</script>
