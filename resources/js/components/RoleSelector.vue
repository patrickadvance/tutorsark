<template>
  <div class="flex flex-col gap-y-4">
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
        class="absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground transition-colors hover:text-foreground"
        type="button"
        title="Clear search"
      >
        <X class="h-4 w-4" />
      </button>
    </div>

    <!-- Status line: search result count + selection count -->
    <div v-if="!loading && !fetchError" class="flex items-center justify-between text-xs text-muted-foreground">
      <span v-if="searchQuery">
        {{ filteredRoles.length }} result{{ filteredRoles.length === 1 ? '' : 's' }}
      </span>
      <span v-else />
      <span v-if="selectedRoles.length > 0" class="font-medium text-foreground">
        {{ selectedRoles.length }} selected
      </span>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex items-center justify-center gap-2 py-10 text-muted-foreground">
      <Loader2 class="h-5 w-5 animate-spin" />
      <span class="text-sm">Loading roles…</span>
    </div>

    <!-- Error State -->
    <div v-else-if="fetchError" class="flex flex-col items-center gap-2 py-10 text-center">
      <p class="text-sm text-destructive">{{ fetchError }}</p>
      <button @click="fetchRoles" class="text-sm text-primary hover:underline" type="button">Try again</button>
    </div>

    <!-- Roles Grid -->
    <div v-else class="grid grid-cols-1 gap-2 sm:grid-cols-2">
      <button
        v-for="role in filteredRoles"
        :key="role.id"
        type="button"
        @click="toggleRole(role.id, !selectedRoles.includes(role.id))"
        :class="[
          'flex items-start gap-3 rounded-lg border p-3 text-left transition-colors',
          selectedRoles.includes(role.id)
            ? 'border-primary/40 bg-primary/5 dark:bg-primary/10'
            : 'border-border bg-card hover:bg-accent/50 dark:hover:bg-accent',
        ]"
      >
        <Checkbox
          :id="`role-${role.id}`"
          :model-value="selectedRoles.includes(role.id)"
          class="pointer-events-none mt-0.5 shrink-0"
          tabindex="-1"
        />
        <div class="min-w-0 flex-1">
          <span class="block text-sm font-medium capitalize leading-tight" v-html="highlightMatch(formatName(role.name))" />
        </div>
      </button>
    </div>

    <!-- No Results -->
    <p v-if="!loading && !fetchError && filteredRoles.length === 0 && searchQuery" class="py-4 text-center text-sm text-muted-foreground">
      No roles found matching "{{ searchQuery }}"
    </p>

    <!-- Validation Error -->
    <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted } from 'vue'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Loader2, Search, X } from 'lucide-vue-next'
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

const props = withDefaults(defineProps<Props>(), {})

const emit = defineEmits<Emits>()

const { get } = useAxios()

const searchQuery = ref('')
const roles = ref<Role[]>([])
const loading = ref(true)
const fetchError = ref<string | null>(null)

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

onMounted(() => {
  fetchRoles()
})

const filteredRoles = computed(() => {
  if (!searchQuery.value.trim()) return roles.value
  const query = searchQuery.value.toLowerCase().trim()
  return roles.value.filter(
    (role) =>
      role.name.toLowerCase().includes(query) ||
      (role.description && role.description.toLowerCase().includes(query)),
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

const formatName = (name: string): string => name.replace(/-/g, ' ')

const highlightMatch = (text: string): string => {
  if (!searchQuery.value.trim()) return text
  const query = searchQuery.value.trim()
  const regex = new RegExp(`(${query})`, 'gi')
  return text.replace(
    regex,
    '<mark class="bg-yellow-200 dark:bg-yellow-500/30 text-yellow-900 dark:text-yellow-300 rounded px-0.5">$1</mark>',
  )
}
</script>
