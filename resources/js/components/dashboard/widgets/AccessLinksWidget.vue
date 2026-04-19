<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import {
    BookOpenCheck, Building2, CalendarCheck, CalendarRange,
    ClipboardCheck, ClipboardList, FileCheck2, GraduationCap,
    MailPlus, Palette, Receipt, Settings, UserCircle, Users,
} from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

interface LinkItem {
    title: string;
    href: string;
    icon: string;
}

const iconMap: Record<string, unknown> = {
    UserCircle, Palette, Users, MailPlus, GraduationCap, ClipboardList,
    Settings, Building2, FileCheck2, Receipt, BookOpenCheck, CalendarRange,
    CalendarCheck, ClipboardCheck,
};

const loading = ref(true);
const error   = ref<string | null>(null);
const links   = ref<LinkItem[]>([]);

onMounted(async () => {
    try {
        const { data } = await axios.get<LinkItem[]>('/api/admin/dashboard/access-links');
        links.value = data;
    } catch {
        error.value = 'Failed to load links.';
    } finally {
        loading.value = false;
    }
});

</script>

<template>
    <WidgetCard title="Quick Access" :loading="loading" :error="error">
        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
            <Link
                v-for="link in links"
                :key="link.href"
                :href="link.href"
                class="group"
            >
                <div class="flex flex-col items-center gap-2 rounded-xl border bg-muted/30 px-2 py-3 text-center transition-all group-hover:border-primary/40 group-hover:bg-primary/5 group-hover:shadow-sm">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 transition-colors group-hover:bg-primary/20">
                        <component
                            :is="iconMap[link.icon]"
                            class="h-4 w-4 text-primary"
                        />
                    </div>
                    <span class="w-full text-xs font-medium leading-tight">{{ link.title }}</span>
                </div>
            </Link>
        </div>
    </WidgetCard>
</template>

