<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { CheckCircle2, XCircle } from 'lucide-vue-next';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';

const loading = ref(true);
const error   = ref<string | null>(null);
const data    = ref({ present: 0, absent: 0, late: 0, excused: 0, today_status: null as string | null });

onMounted(async () => {
    try {
        const { data: res } = await axios.get('/api/student/dashboard/attendance-summary');
        data.value = res;
    } catch {
        error.value = 'Failed to load attendance.';
    } finally {
        loading.value = false;
    }
});

const totalPresent = computed(() => data.value.present);
const totalAbsent  = computed(() => data.value.absent);
const total = computed(() => totalPresent.value + totalAbsent.value);

const rate = computed(() =>
    total.value > 0 ? Math.round((totalPresent.value / total.value) * 100) : 0,
);

const todayBadge = computed(() => {
    const status = data.value.today_status;
    if (!status) return null;
    const map: Record<string, { label: string; cls: string }> = {
        present: { label: 'Present today', cls: 'bg-green-500/15 text-green-700 dark:text-green-400'  },
        late:    { label: 'Present today (late)', cls: 'bg-amber-500/15 text-amber-700 dark:text-amber-400' },
        absent:  { label: 'Absent today',  cls: 'bg-red-500/15 text-red-700 dark:text-red-400'        },
    };
    return map[status] ?? null;
});
</script>

<template>
    <WidgetCard title="My Attendance" :loading="loading" :error="error">
        <!-- Overall rate + today badge -->
        <div class="mb-4 flex items-end justify-between">
            <div>
                <span class="text-3xl font-bold">{{ rate }}%</span>
                <span class="ml-1 text-xs text-muted-foreground">attendance rate</span>
            </div>
            <span
                v-if="todayBadge"
                :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', todayBadge.cls]"
            >
                {{ todayBadge.label }}
            </span>
        </div>

        <!-- 2-card stat row -->
        <div class="grid grid-cols-2 gap-2">
            <!-- Present -->
            <div class="flex flex-col gap-1 rounded-lg bg-green-500/10 p-2.5">
                <div class="flex items-center gap-2">
                    <CheckCircle2 class="h-4 w-4 shrink-0 text-green-600 dark:text-green-400" />
                    <p class="text-sm font-bold leading-none">{{ totalPresent }}</p>
                </div>
                <p class="text-xs text-muted-foreground">Present</p>
                <span
                    v-if="data.late > 0"
                    class="inline-flex w-fit items-center rounded-sm bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 dark:bg-amber-900/40 dark:text-amber-400"
                >
                    {{ data.late }} late
                </span>
            </div>
            <!-- Absent -->
            <div class="flex flex-col gap-1 rounded-lg bg-red-500/10 p-2.5">
                <div class="flex items-center gap-2">
                    <XCircle class="h-4 w-4 shrink-0 text-red-600 dark:text-red-400" />
                    <p class="text-sm font-bold leading-none">{{ totalAbsent }}</p>
                </div>
                <p class="text-xs text-muted-foreground">Absent</p>
                <span
                    v-if="data.excused > 0"
                    class="inline-flex w-fit items-center rounded-sm bg-blue-100 px-1.5 py-0.5 text-[10px] font-medium text-blue-700 dark:bg-blue-900/40 dark:text-blue-400"
                >
                    {{ data.excused }} excused
                </span>
            </div>
        </div>
    </WidgetCard>
</template>
