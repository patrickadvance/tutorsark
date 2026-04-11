<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Bell, CalendarCheck, Globe, Settings } from 'lucide-vue-next';

import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    Select, SelectContent, SelectItem, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { type BreadcrumbItem } from '@/types';
import { store as configStore } from '@/routes/school/system-settings/configurations';

interface SchemaField {
    name: string;
    label: string;
    type: string;
    description: string | null;
    placeholder: string | null;
    default_value: unknown;
    is_required: boolean;
    max_length: number | null;
    options?: Record<string, string>;
    validation_rules: string[] | null;
    multiple: boolean;
    max_files: number | null;
    max_size: number | null;
    allowed_types: string[] | null;
    order: number;
}

interface SchemaSection {
    key: string;
    label: string;
    description: string | null;
    icon: string | null;
    fields: SchemaField[];
}

interface Props {
    config: Record<string, unknown>;
    schema: SchemaSection[];
}

const props = defineProps<Props>();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'System Settings', href: '/system-settings/configurations' },
    { title: 'Configurations', href: '/system-settings/configurations' },
];

const activeTab = ref(props.schema[0]?.key ?? 'general');

function opts(sectionKey: string, fieldName: string): Record<string, string> {
    return props.schema
        .find(s => s.key === sectionKey)
        ?.fields.find(f => f.name === fieldName)
        ?.options ?? {};
}

const form = useForm({ ...props.config } as any);

// When the server returns updated config (after a save), reset form defaults so
// isDirty correctly reflects whether the user has made further changes.
watch(
    () => props.config,
    (newConfig) => {
        form.defaults({ ...newConfig } as any);
        form.reset();
    },
    { deep: true },
);

function submit() {
    form.post(configStore().url, { preserveScroll: true });
}

const sectionIconMap: Record<string, unknown> = {
    general:       Settings,
    notifications: Bell,
    social_media:  Globe,
    attendance:    CalendarCheck,
};
</script>

<template>
    <Head title="Configurations" />

    <SchoolLayout container :breadcrumbs="breadcrumbItems" title="Configurations">
        <div class="space-y-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Configurations</h1>
                    <p class="text-muted-foreground text-sm mt-1">
                        Manage your school settings and preferences.
                    </p>
                </div>
            </div>

            <Tabs v-model="activeTab" class="space-y-0">
                <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
                    <div class="border-b px-1">
                        <TabsList class="h-11 gap-0 bg-transparent p-0">
                            <TabsTrigger
                                v-for="section in schema"
                                :key="section.key"
                                :value="section.key"
                                class="h-11 rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none"
                            >
                                <component :is="sectionIconMap[section.key]" class="mr-1.5 h-3.5 w-3.5 inline" />
                                {{ section.label }}
                            </TabsTrigger>
                        </TabsList>
                    </div>

                <TabsContent value="general" class="m-0 p-5">
                    <div class="space-y-6">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label for="default_theme">Default Theme</Label>
                                    <Select v-model="form.school.default_theme as string">
                                        <SelectTrigger id="default_theme">
                                            <SelectValue placeholder="Select theme" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="(label, value) in opts('general', 'school.default_theme')"
                                                :key="value"
                                                :value="value"
                                            >
                                                {{ label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p v-if="form.errors['school.default_theme']" class="text-destructive text-xs">{{ form.errors['school.default_theme'] }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="max_students_per_class">Max Students per Class</Label>
                                    <Input
                                        id="max_students_per_class"
                                        type="number"
                                        min="1"
                                        max="30"
                                        v-model="form.school.max_students_per_class as string"
                                        placeholder="e.g. 30"
                                    />
                                    <p v-if="form.errors['school.max_students_per_class']" class="text-destructive text-xs">{{ form.errors['school.max_students_per_class'] }}</p>
                                </div>
                            </div>

                            <Separator />

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-medium text-sm">Multiple Academic Sessions per Year</p>
                                    <p class="text-muted-foreground text-xs">
                                        When enabled, multiple sessions can run in the same year using batch letters
                                        (e.g. <span class="font-mono">2026/A</span>, <span class="font-mono">2026/B</span>).
                                        When disabled, each year has one session coded as
                                        <span class="font-mono">2026/2027</span>.
                                    </p>
                                </div>
                                <Switch v-model:model-value="form.school.multiple_academic_sessions as boolean" />
                            </div>
                            <p v-if="form.errors['school.multiple_academic_sessions']" class="text-destructive text-xs">{{ form.errors['school.multiple_academic_sessions'] }}</p>
                    </div>
                </TabsContent>

                <TabsContent value="notifications" class="m-0 p-5">
                    <div class="space-y-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-medium text-sm">Enable Notifications</p>
                                    <p class="text-muted-foreground text-xs">Turn all school notifications on or off.</p>
                                </div>
                                <Switch v-model:model-value="form.school.enable_notifications as boolean" />
                            </div>

                            <Separator />

                            <div class="space-y-2">
                                <Label>Notification Channels</Label>
                                <p class="text-muted-foreground text-xs">Select which channels to use for sending notifications.</p>
                                <div class="flex flex-wrap gap-4 pt-1">
                                    <label
                                        v-for="(label, value) in opts('notifications', 'school.notification_channels')"
                                        :key="value"
                                        class="flex items-center gap-2 cursor-pointer"
                                    >
                                        <Checkbox
                                            :id="`channel_${value}`"
                                            :model-value="(form.school.notification_channels as string[] ?? []).includes(value)"
                                            @update:model-value="(checked: boolean | 'indeterminate') => {
                                                const current = (form.school.notification_channels as string[] ?? []);
                                                form.school.notification_channels = checked === true
                                                    ? [...current, value]
                                                    : current.filter((v: string) => v !== value);
                                            }"
                                        />
                                        <span class="text-sm">{{ label }}</span>
                                    </label>
                                </div>
                                <p v-if="form.errors['school.notification_channels']" class="text-destructive text-xs">{{ form.errors['school.notification_channels'] }}</p>
                            </div>
                    </div>
                </TabsContent>

                <TabsContent value="social_media" class="m-0 p-5">
                    <div class="space-y-4">
                            <div class="space-y-1.5">
                                <Label for="sm_facebook">Facebook</Label>
                                <Input id="sm_facebook" type="url" v-model="form.school.social_media_links.facebook as string" placeholder="https://facebook.com/yourschool" class="max-w-lg" />
                                <p v-if="form.errors['school.social_media_links.facebook']" class="text-destructive text-xs">{{ form.errors['school.social_media_links.facebook'] }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="sm_twitter">Twitter / X</Label>
                                <Input id="sm_twitter" type="url" v-model="form.school.social_media_links.twitter as string" placeholder="https://twitter.com/yourschool" class="max-w-lg" />
                                <p v-if="form.errors['school.social_media_links.twitter']" class="text-destructive text-xs">{{ form.errors['school.social_media_links.twitter'] }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="sm_instagram">Instagram</Label>
                                <Input id="sm_instagram" type="url" v-model="form.school.social_media_links.instagram as string" placeholder="https://instagram.com/yourschool" class="max-w-lg" />
                                <p v-if="form.errors['school.social_media_links.instagram']" class="text-destructive text-xs">{{ form.errors['school.social_media_links.instagram'] }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="sm_linkedin">LinkedIn</Label>
                                <Input id="sm_linkedin" type="url" v-model="form.school.social_media_links.linkedin as string" placeholder="https://linkedin.com/company/yourschool" class="max-w-lg" />
                                <p v-if="form.errors['school.social_media_links.linkedin']" class="text-destructive text-xs">{{ form.errors['school.social_media_links.linkedin'] }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="sm_youtube">YouTube</Label>
                                <Input id="sm_youtube" type="url" v-model="form.school.social_media_links.youtube as string" placeholder="https://youtube.com/@yourschool" class="max-w-lg" />
                                <p v-if="form.errors['school.social_media_links.youtube']" class="text-destructive text-xs">{{ form.errors['school.social_media_links.youtube'] }}</p>
                            </div>
                    </div>
                </TabsContent>

                <TabsContent value="attendance" class="m-0 p-5">
                    <div class="space-y-6">
                        <div class="space-y-2">
                            <Label>Working Days</Label>
                            <p class="text-muted-foreground text-xs">Days of the week when school is in session.</p>
                            <div class="flex flex-wrap gap-4 pt-1">
                                <label
                                    v-for="(label, value) in opts('attendance', 'school.attendance.working_days')"
                                    :key="value"
                                    class="flex items-center gap-2 cursor-pointer"
                                >
                                    <Checkbox
                                        :id="`wd_${value}`"
                                        :model-value="(form.school.attendance.working_days as (string|number)[] ?? []).map(String).includes(value)"
                                        @update:model-value="(checked: boolean | 'indeterminate') => {
                                            const current = (form.school.attendance.working_days as (string|number)[] ?? []).map(String);
                                            form.school.attendance.working_days = checked === true
                                                ? [...current, value].map(Number)
                                                : current.filter((v: string) => v !== value).map(Number);
                                        }"
                                    />
                                    <span class="text-sm">{{ label }}</span>
                                </label>
                            </div>
                            <p v-if="form.errors['school.attendance.working_days']" class="text-destructive text-xs">{{ form.errors['school.attendance.working_days'] }}</p>
                        </div>

                        <Separator />

                        <!-- Students -->
                        <div class="space-y-3">
                            <div>
                                <h4 class="text-sm font-semibold">Students</h4>
                                <p class="text-muted-foreground text-xs">Resumption time and late threshold for students.</p>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label for="student_start_time">Resumption Time</Label>
                                    <Input
                                        id="student_start_time"
                                        type="time"
                                        v-model="form.school.attendance.student_start_time as string"
                                        class="max-w-xs"
                                    />
                                    <p v-if="form.errors['school.attendance.student_start_time']" class="text-destructive text-xs">{{ form.errors['school.attendance.student_start_time'] }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="student_late_threshold">Late Threshold (minutes)</Label>
                                    <p class="text-muted-foreground text-xs">Grace period after resumption before check-in is flagged as Late.</p>
                                    <Input
                                        id="student_late_threshold"
                                        type="number"
                                        min="0"
                                        max="120"
                                        v-model="form.school.attendance.student_late_threshold_mins as string"
                                        placeholder="e.g. 15"
                                        class="max-w-xs"
                                    />
                                    <p v-if="form.errors['school.attendance.student_late_threshold_mins']" class="text-destructive text-xs">{{ form.errors['school.attendance.student_late_threshold_mins'] }}</p>
                                </div>
                            </div>
                        </div>

                        <Separator />

                        <!-- Staff -->
                        <div class="space-y-3">
                            <div>
                                <h4 class="text-sm font-semibold">Staff</h4>
                                <p class="text-muted-foreground text-xs">Resumption time and late threshold for staff members.</p>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label for="staff_start_time">Resumption Time</Label>
                                    <Input
                                        id="staff_start_time"
                                        type="time"
                                        v-model="form.school.attendance.staff_start_time as string"
                                        class="max-w-xs"
                                    />
                                    <p v-if="form.errors['school.attendance.staff_start_time']" class="text-destructive text-xs">{{ form.errors['school.attendance.staff_start_time'] }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="staff_late_threshold">Late Threshold (minutes)</Label>
                                    <p class="text-muted-foreground text-xs">Grace period after resumption before check-in is flagged as Late.</p>
                                    <Input
                                        id="staff_late_threshold"
                                        type="number"
                                        min="0"
                                        max="120"
                                        v-model="form.school.attendance.staff_late_threshold_mins as string"
                                        placeholder="e.g. 15"
                                        class="max-w-xs"
                                    />
                                    <p v-if="form.errors['school.attendance.staff_late_threshold_mins']" class="text-destructive text-xs">{{ form.errors['school.attendance.staff_late_threshold_mins'] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </TabsContent>
                </div>
            </Tabs>

            <div v-if="form.isDirty" class="sticky bottom-4 flex justify-end">
                <div class="flex items-center gap-3 rounded-lg border bg-background/95 px-4 py-3 shadow-lg backdrop-blur">
                    <span class="text-sm text-muted-foreground">You have unsaved changes.</span>
                    <Button variant="outline" size="sm" @click="form.reset()">Discard</Button>
                    <Button size="sm" :disabled="form.processing" @click="submit">
                        {{ form.processing ? 'Saving...' : 'Save Changes' }}
                    </Button>
                </div>
            </div>
        </div>
    </SchoolLayout>
</template>
