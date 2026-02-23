<script setup lang="ts">
defineProps<{
  icon: any
  label: string
  value: string | number
  sub?: string
}>()
</script>

<template>
  <div class="flex flex-col gap-1 bg-card px-4 py-3.5">
    <div class="flex items-center gap-1.5 text-muted-foreground">
      <component :is="icon" class="h-3.5 w-3.5 text-primary" />
      <span class="text-[10px] font-semibold uppercase tracking-wider">
        {{ label }}
      </span>
    </div>

    <p class="text-base font-bold tabular-nums">
      {{ value }}
    </p>

    <p v-if="sub" class="text-[11px] text-muted-foreground">
      {{ sub }}
    </p>
  </div>
</template>