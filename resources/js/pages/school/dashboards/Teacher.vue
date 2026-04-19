<script setup lang="ts">
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import TeacherAccessLinksWidget from '@/components/dashboard/widgets/teacher/TeacherAccessLinksWidget.vue';
import TeacherAttendanceTodayWidget from '@/components/dashboard/widgets/teacher/TeacherAttendanceTodayWidget.vue';
import TeacherAttendanceTrendWidget from '@/components/dashboard/widgets/teacher/TeacherAttendanceTrendWidget.vue';
import TeacherMyClassesWidget from '@/components/dashboard/widgets/teacher/TeacherMyClassesWidget.vue';
import SessionInfoWidget from '@/components/dashboard/widgets/SessionInfoWidget.vue';
import { type BreadcrumbItem } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { GraduationCap } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ userName: string; widgets: string[] }>();

const page   = usePage();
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
    access_links:      { component: TeacherAccessLinksWidget,     span: 'full'  },
    session_info:      { component: SessionInfoWidget,            span: 'stat',  props: { endpoint: '/api/teacher/dashboard/session-info' } },
    my_classes:        { component: TeacherMyClassesWidget,       span: 'stat'  },
    attendance_today:  { component: TeacherAttendanceTodayWidget, span: 'stat'  },
    attendance_trend:  { component: TeacherAttendanceTrendWidget, span: 'chart' },
};
</script>

<template>
    <SchoolLayout container title="Dashboard" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Hero Banner -->
        <div class="relative overflow-hidden rounded-xl border bg-linear-to-br from-primary/20 via-primary/8 to-transparent">
            <div class="pointer-events-none absolute -right-12 -top-12 h-52 w-52 rounded-full border-24 border-primary/8 opacity-60" />
            <div class="pointer-events-none absolute -bottom-8 -right-4 h-28 w-28 rounded-full border-12 border-primary/5" />

            <div class="relative flex flex-col gap-6 px-6 py-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-primary/15 ring-1 ring-primary/20">
                        <img v-if="school?.logo" :src="school.logo" :alt="school?.name" class="h-full w-full object-cover" />
                        <GraduationCap v-else class="h-7 w-7 text-primary" />
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-widest text-primary/80">Teacher Portal</p>
                        <h2 class="text-xl font-bold leading-tight tracking-tight">{{ school?.name ?? 'School Dashboard' }}</h2>
                        <p class="mt-0.5 text-sm text-muted-foreground">
                            {{ greeting }}, <span class="font-semibold text-foreground">{{ props.userName }}</span> 👋
                        </p>
                    </div>
                </div>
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
