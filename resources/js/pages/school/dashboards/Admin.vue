<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import AdmissionsWidget from '@/components/dashboard/widgets/AdmissionsWidget.vue';
import AttendanceTodayWidget from '@/components/dashboard/widgets/AttendanceTodayWidget.vue';
import AttendanceTrendWidget from '@/components/dashboard/widgets/AttendanceTrendWidget.vue';
import EnrollmentByClassWidget from '@/components/dashboard/widgets/EnrollmentByClassWidget.vue';
import FeeCollectionChartWidget from '@/components/dashboard/widgets/FeeCollectionChartWidget.vue';
import FeesWidget from '@/components/dashboard/widgets/FeesWidget.vue';
import OverviewWidget from '@/components/dashboard/widgets/OverviewWidget.vue';
import RecentApplicationsWidget from '@/components/dashboard/widgets/RecentApplicationsWidget.vue';
import SessionInfoWidget from '@/components/dashboard/widgets/SessionInfoWidget.vue';
import AccessLinksWidget from '@/components/dashboard/widgets/AccessLinksWidget.vue';
import { type BreadcrumbItem } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { LayoutDashboard } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    userName: string;
    widgets: string[];
}>();

const page  = usePage();
const school = computed(() => page.props.school as { name: string; logo: string | null; email: string | null; address: string | null } | null);

const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'Good morning';
    if (h < 17) return 'Good afternoon';
    return 'Good evening';
});

const today = computed(() =>
    new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
);

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface WidgetMeta { component: unknown; span: 'stat' | 'chart' | 'full'; props?: Record<string, unknown>; }

const spanClass: Record<string, string> = {
    full:  'md:col-span-2 lg:col-span-3 xl:col-span-4',
    chart: 'md:col-span-2 lg:col-span-3 xl:col-span-2',
    stat:  '',
};

const widgetRegistry: Record<string, WidgetMeta> = {
    overview:             { component: OverviewWidget,           span: 'full'  },
    access_links:         { component: AccessLinksWidget,        span: 'full'  },
    session_info:         { component: SessionInfoWidget,        span: 'stat'  },
    admissions:           { component: AdmissionsWidget,         span: 'stat'  },
    fees:                 { component: FeesWidget,               span: 'stat'  },
    attendance_today:     { component: AttendanceTodayWidget,    span: 'stat'  },
    fee_collection_chart: { component: FeeCollectionChartWidget, span: 'chart' },
    attendance_trend:     { component: AttendanceTrendWidget,    span: 'chart' },
    enrollment_by_class:  { component: EnrollmentByClassWidget,  span: 'chart' },
    recent_applications:  { component: RecentApplicationsWidget, span: 'chart' },
};
</script>

<template>
    <SchoolLayout container title="Dashboard" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Hero Banner -->
        <div class="relative overflow-hidden rounded-xl border bg-linear-to-br from-primary/20 via-primary/8 to-transparent">
            <!-- Decorative rings -->
            <div class="pointer-events-none absolute -right-12 -top-12 h-52 w-52 rounded-full border-24 border-primary/8 opacity-60" />
            <div class="pointer-events-none absolute -bottom-8 -right-4 h-28 w-28 rounded-full border-12 border-primary/5" />

            <div class="relative flex flex-col gap-6 px-6 py-6 sm:flex-row sm:items-center sm:justify-between">
                <!-- Left: school identity + greeting -->
                <div class="flex items-center gap-4">
                    <!-- Logo or fallback icon -->
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-primary/15 ring-1 ring-primary/20">
                        <img
                            v-if="school?.logo"
                            :src="school.logo"
                            :alt="school?.name"
                            class="h-full w-full object-cover"
                        />
                        <LayoutDashboard v-else class="h-7 w-7 text-primary" />
                    </div>

                    <div>
                        <p class="text-xs font-medium uppercase tracking-widest text-primary/80">Admin Portal</p>
                        <h2 class="text-xl font-bold leading-tight tracking-tight">
                            {{ school?.name ?? 'School Dashboard' }}
                        </h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            {{ greeting }}, <span class="font-semibold text-foreground">{{ props.userName }}</span> 👋
                        </p>
                    </div>
                </div>

                <!-- Right: date + meta -->
                <div class="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                    <span class="text-sm font-medium text-foreground">{{ today }}</span>
                    <span v-if="school?.address" class="text-xs text-muted-foreground">{{ school.address }}</span>
                    <span v-if="school?.email" class="text-xs text-muted-foreground">{{ school.email }}</span>
                </div>
            </div>
        </div>

        <!-- Widget Grid -->
        <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <template v-for="key in props.widgets" :key="key">
                <div :class="spanClass[widgetRegistry[key]?.span ?? 'stat']">
                    <component :is="widgetRegistry[key]?.component" v-if="widgetRegistry[key]" v-bind="widgetRegistry[key]?.props ?? {}" />
                </div>
            </template>
        </div>

    </SchoolLayout>
</template>
