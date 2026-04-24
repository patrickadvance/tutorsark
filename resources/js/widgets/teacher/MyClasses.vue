<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/my-classes';
import { BookOpen, GraduationCap } from 'lucide-vue-next';

interface ClassItem {
    uuid:    string | null;
    class:   string | null;
    subject: string | null;
}

interface MyClasses {
    classes: ClassItem[];
}

const { data, loading, error } = useWidget<MyClasses>(() => index.url());
</script>

<template>
    <WidgetCard title="My Classes" :loading="loading" :error="error">
        <div v-if="data?.classes.length === 0" class="py-4 text-center text-sm text-muted-foreground">
            No classes assigned yet.
        </div>

        <div v-else class="divide-y">
            <div
                v-for="cls in data?.classes"
                :key="cls.uuid ?? cls.class ?? ''"
                class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0"
            >
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-primary/10">
                    <GraduationCap class="h-4 w-4 text-primary" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ cls.class }}</p>
                    <p class="flex items-center gap-1 text-xs text-muted-foreground">
                        <BookOpen class="h-3 w-3" />
                        {{ cls.subject }}
                    </p>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
