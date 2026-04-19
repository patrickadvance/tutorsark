<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { BookOpen, GraduationCap, Users } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

interface ClassItem {
    uuid: string;
    name: string;
    student_count: number;
    subject_count: number;
    is_class_teacher: boolean;
}

const loading = ref(true);
const error   = ref<string | null>(null);
const classes = ref<ClassItem[]>([]);

onMounted(async () => {
    try {
        const { data } = await axios.get<ClassItem[]>('/api/teacher/dashboard/my-classes');
        classes.value = data;
    } catch {
        error.value = 'Failed to load classes.';
    } finally {
        loading.value = false;
    }
});

const totalStudents = computed(() => classes.value.reduce((s, c) => s + c.student_count, 0));
</script>

<template>
    <WidgetCard title="My Classes" :loading="loading" :error="error">
        <template v-if="classes.length > 0">
            <!-- Summary row -->
            <div class="mb-3 flex items-center gap-4 rounded-lg bg-primary/10 px-3 py-2">
                <div class="flex items-center gap-1.5">
                    <GraduationCap class="h-4 w-4 text-primary" />
                    <span class="text-sm font-bold text-foreground">{{ classes.length }}</span>
                    <span class="text-xs text-muted-foreground">classes</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <Users class="h-4 w-4 text-primary" />
                    <span class="text-sm font-bold text-foreground">{{ totalStudents }}</span>
                    <span class="text-xs text-muted-foreground">students</span>
                </div>
            </div>

            <!-- Class list -->
            <div class="space-y-2">
                <Link
                    v-for="cls in classes"
                    :key="cls.uuid"
                    :href="`/class-management/academic-classes`"
                    class="group flex items-center justify-between rounded-lg border p-2.5 transition-all hover:border-primary/40 hover:bg-primary/5"
                >
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                            <GraduationCap class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <p class="text-sm font-medium leading-none">{{ cls.name }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ cls.is_class_teacher ? 'Class Teacher' : 'Assistant Teacher' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-muted-foreground">
                        <span class="flex items-center gap-1">
                            <Users class="h-3 w-3" /> {{ cls.student_count }}
                        </span>
                        <span class="flex items-center gap-1">
                            <BookOpen class="h-3 w-3" /> {{ cls.subject_count }}
                        </span>
                    </div>
                </Link>
            </div>
        </template>

        <template v-else-if="!loading && !error">
            <p class="text-sm text-muted-foreground">No classes assigned yet.</p>
        </template>
    </WidgetCard>
</template>
