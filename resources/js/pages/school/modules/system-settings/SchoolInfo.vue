<template>
    <SchoolLayout :title="'School Information'" :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-2xl space-y-6">

            <div>
                <h2 class="text-2xl font-bold tracking-tight">School Information</h2>
                <p class="text-muted-foreground text-sm">Update your school's name, contact details, and logo.</p>
            </div>

            <Card>
                <CardContent class="pt-6">
                    <form class="space-y-6" @submit.prevent="submit">

                        <!-- Logo upload -->
                        <div class="space-y-3">
                            <Label>School Logo</Label>
                            <div class="flex items-center gap-5">
                                <!-- Preview -->
                                <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                                    <img
                                        v-if="logoPreview || props.schoolInfo.logo"
                                        :src="logoPreview ?? props.schoolInfo.logo ?? ''"
                                        alt="School logo"
                                        class="h-full w-full object-contain"
                                    />
                                    <Building2 v-else class="h-8 w-8 text-muted-foreground/40" />
                                </div>

                                <div class="space-y-2">
                                    <div class="flex gap-2">
                                        <Button type="button" variant="outline" size="sm" @click="logoInput?.click()">
                                            <Upload />
                                            {{ props.schoolInfo.logo ? 'Change Logo' : 'Upload Logo' }}
                                        </Button>
                                        <Button
                                            v-if="logoPreview || props.schoolInfo.logo"
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            class="text-destructive hover:text-destructive"
                                            @click="clearLogo"
                                        >
                                            <X />
                                            Remove
                                        </Button>
                                    </div>
                                    <p class="text-muted-foreground text-xs">PNG, JPG, SVG or WebP. Max 2 MB. Recommended: square, at least 200×200px.</p>
                                    <p v-if="form.errors.logo" class="text-destructive text-xs">{{ form.errors.logo }}</p>
                                </div>
                            </div>
                            <input
                                ref="logoInput"
                                type="file"
                                accept="image/png,image/jpeg,image/svg+xml,image/webp"
                                class="hidden"
                                @change="onLogoChange"
                            />
                        </div>

                        <Separator />

                        <!-- Name -->
                        <div class="space-y-1.5">
                            <Label for="name">School Name <span class="text-destructive">*</span></Label>
                            <Input id="name" v-model="form.name" placeholder="e.g. Dayspring Academy" />
                            <p v-if="form.errors.name" class="text-destructive text-xs">{{ form.errors.name }}</p>
                        </div>

                        <!-- Phone + Email -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="phone">Phone</Label>
                                <Input id="phone" v-model="form.phone" placeholder="+234 800 000 0000" />
                                <p v-if="form.errors.phone" class="text-destructive text-xs">{{ form.errors.phone }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <Label for="email">Email</Label>
                                <Input id="email" v-model="form.email" type="email" placeholder="info@school.edu" />
                                <p v-if="form.errors.email" class="text-destructive text-xs">{{ form.errors.email }}</p>
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="space-y-1.5">
                            <Label for="address">Address</Label>
                            <Textarea id="address" v-model="form.address" rows="3" placeholder="123 School Road, City, State" />
                            <p v-if="form.errors.address" class="text-destructive text-xs">{{ form.errors.address }}</p>
                        </div>

                        <div class="flex justify-end">
                            <Button type="submit" :disabled="form.processing || (!form.isDirty && !logoFile)">
                                <Loader2 v-if="form.processing" class="animate-spin" />
                                <Save v-else />
                                Save Changes
                            </Button>
                        </div>

                    </form>
                </CardContent>
            </Card>

        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Building2, Loader2, Save, Upload, X } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { store as schoolInfoStore } from '@/routes/school/system-settings/school-info';

interface Props {
    schoolInfo: {
        name:    string;
        phone:   string | null;
        email:   string | null;
        address: string | null;
        logo:    string | null;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'System Settings', href: '/system-settings/configurations' },
    { title: 'School Information', href: '#' },
];

const form = useForm({
    name:    props.schoolInfo.name,
    phone:   props.schoolInfo.phone ?? '',
    email:   props.schoolInfo.email ?? '',
    address: props.schoolInfo.address ?? '',
    logo:    null as File | null,
});

// Logo file handling
const logoInput  = ref<HTMLInputElement | null>(null);
const logoPreview = ref<string | null>(null);
const logoFile    = ref<File | null>(null);

const onLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    logoFile.value     = file;
    logoPreview.value  = URL.createObjectURL(file);
    form.logo          = file;
};

const clearLogo = () => {
    logoFile.value    = null;
    logoPreview.value = null;
    form.logo         = null;
    if (logoInput.value) logoInput.value.value = '';
};

const submit = () => {
    form.post(schoolInfoStore.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            // Reset logo state after successful save
            logoFile.value    = null;
            logoPreview.value = null;
        },
    });
};
</script>
