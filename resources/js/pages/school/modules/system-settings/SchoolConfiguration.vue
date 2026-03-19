<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Bell, Globe, Settings } from 'lucide-vue-next';

import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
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

function submit() {
    form.post(configStore().url, { preserveScroll: true });
}

const sectionIconMap: Record<string, unknown> = {
    general:       Settings,
    notifications: Bell,
    social_media:  Globe,
};
</script>

<template>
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

            <Tabs v-model="activeTab" class="space-y-4">
                <TabsList class="flex h-auto gap-2 overflow-x-auto">
                    <TabsTrigger
                        v-for="section in schema"
                        :key="section.key"
                        :value="section.key"
                        class="flex items-center gap-4"
                    >
                        <component :is="sectionIconMap[section.key]" class="h-4 w-4 inline" />
                        {{ section.label }}
                    </TabsTrigger>
                </TabsList>

                <TabsContent value="general">
                    <Card>
                        <CardHeader>
                            <CardTitle>General</CardTitle>
                            <CardDescription>Basic school settings.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-6">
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
                                        max="500"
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
                        </CardContent>
                    </Card>
                </TabsContent>

                <TabsContent value="notifications">
                    <Card>
                        <CardHeader>
                            <CardTitle>Notifications</CardTitle>
                            <CardDescription>Control how and when the school sends notifications.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-6">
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
                        </CardContent>
                    </Card>
                </TabsContent>

                <TabsContent value="social_media">
                    <Card>
                        <CardHeader>
                            <CardTitle>Social Media</CardTitle>
                            <CardDescription>Link your school social media profiles.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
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
                        </CardContent>
                    </Card>
                </TabsContent>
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
