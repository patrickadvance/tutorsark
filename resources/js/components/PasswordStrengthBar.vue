<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    password: string;
}>();

/**
 * Scoring rules (0–4):
 *  +1  at least 8 characters
 *  +1  at least 12 characters
 *  +1  mixed case (upper + lower)
 *  +1  contains a digit
 *  +1  contains a special character
 */
const score = computed(() => {
    const p = props.password;
    if (!p) return 0;
    let s = 0;
    if (p.length >= 8) s++;
    if (p.length >= 12) s++;
    if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++;
    if (/\d/.test(p)) s++;
    if (/[^A-Za-z0-9]/.test(p)) s++;
    return Math.min(s, 4);
});

const label = computed(() => ['', 'Weak', 'Fair', 'Good', 'Strong'][score.value]);

const segmentColor = computed(() =>
    ['', 'bg-red-500', 'bg-orange-400', 'bg-yellow-400', 'bg-green-500'][score.value],
);

const labelColor = computed(() => ({
    'text-red-500':                          score.value === 1,
    'text-orange-500':                       score.value === 2,
    'text-yellow-600 dark:text-yellow-400':  score.value === 3,
    'text-green-600 dark:text-green-400':    score.value >= 4,
}));
</script>

<template>
    <div v-if="password" class="space-y-1">
        <!-- 4-segment bar -->
        <div class="flex gap-1">
            <div
                v-for="i in 4"
                :key="i"
                class="h-1 flex-1 rounded-full transition-all duration-300"
                :class="i <= score ? segmentColor : 'bg-muted'"
            />
        </div>
        <!-- Label -->
        <p class="text-xs" :class="labelColor">{{ label }}</p>
    </div>
    <p v-else class="text-xs text-muted-foreground">At least 8 characters</p>
</template>
