<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { CheckCircle2, Clock, FileCheck, XCircle } from 'lucide-vue-next';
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

const total = computed(() =>
    data.value.present + data.value.absent + data.value.late + data.value.excused,
);

const rate = computed(() =>
    total.value > 0 ? Math.round((data.value.present / total.value) * 100) : 0,
);

const stats = computed(() => [
    { label: 'Present', value: data.value.present, icon: CheckCircle2, color: 'text-green-600 dark:text-green-400',    bg: 'bg-green-500/10'  },
    { label: 'Absent',  value: data.value.absent,  icon: XCircle,      color: 'text-red-600 dark:text-red-400',       bg: 'bg-red-500/10'    },
    { label: 'Late',    value: data.value.late,     icon: Clock,        color: 'text-yellow-600 dark:text-yellow-400', bg: 'bg-yellow-500/10' },
    { label: 'Excused', value: data.value.excused,  icon: FileCheck,    color: 'text-blue-600 dark:text-blue-400',     bg: 'bg-blue-500/10'   },
]);

const todayBadge = computed(() => {
    const status = data.value.today_status;
    if (!status) return null;
    const map: Record<string, { label: string; cls: string }> = {
        present: { label: 'Present today',  cls: 'bg-green-500/15 text-green-700 dark:text-green-400'  },
        absent:  { label: 'Absent today',   cls: 'bg-red-500/15 text-red-700 dark:text-red-400'        },
        late:    { label: 'Late today',     cls: 'bg-yellow-500/15 text-yellow-700 dark:text-yellow-400' },
        excused: { label: 'Excused today',  cls: 'bg-blue-500/15 text-blue-700 dark:text-blue-400'     },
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

        <!-- 2×2 stat grid -->
        <div class="grid grid-cols-2 gap-2">
            <div
                v-for="stat in stats"
                :key="stat.label"
                :class="['flex items-center gap-2.5 rounded-lg p-2.5', stat.bg]"
            >
                <component :is="stat.icon" :class="['h-4 w-4 shrink-0', stat.color]" />
                <div>
                    <p class="text-sm font-bold leading-none">{{ stat.value }}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">{{ stat.label }}</p>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
