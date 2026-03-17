<template>
    <SchoolLayout container :title="form.title" class="space-y-6" :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold tracking-tight sm:text-3xl">{{ form.title }}</h2>
                    <Badge :variant="statusVariant(form.status)">{{ capitalize(form.status) }}</Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    <span class="font-mono">{{ form.reference_code }}</span>
                    <span v-if="form.description"> &mdash; {{ form.description }}</span>
                </p>
            </div>
            <div class="flex items-center md:justify-end w-full gap-2 overflow-x-auto py-2">
                <Link :href="formsEdit.url({ form: form.uuid })">
                    <Button variant="outline"><Edit class="mr-2 h-4 w-4" />Edit</Button>
                </Link>
                <Link :href="fieldsIndex.url({ form: form.uuid })">
                    <Button variant="outline"><LayoutList class="mr-2 h-4 w-4" />Manage Fields</Button>
                </Link>
                <Button variant="outline" @click="statusDialogOpen = true">
                    <RefreshCw class="mr-2 h-4 w-4" />Change Status
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button><MoreHorizontal class="mr-2 h-4 w-4" />Actions</Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem @click="duplicateFormAction">
                            <Copy class="mr-2 h-4 w-4" />Duplicate
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem @click="confirmDeleteForm" class="text-red-600" :disabled="form.submissions_count > 0">
                            <Trash2 class="mr-2 h-4 w-4" />Delete Form
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
            <Card class="border-l-4 border-l-blue-500">
                <CardHeader class="pb-2"><CardDescription>Total Fields</CardDescription></CardHeader>
                <CardContent><p class="text-2xl font-semibold">{{ form.fields_count }}</p></CardContent>
            </Card>
            <Card class="border-l-4 border-l-purple-500">
                <CardHeader class="pb-2"><CardDescription>Total Submissions</CardDescription></CardHeader>
                <CardContent><p class="text-2xl font-semibold">{{ submissionStats.total }}</p></CardContent>
            </Card>
            <Card class="border-l-4 border-l-orange-500">
                <CardHeader class="pb-2"><CardDescription>Today</CardDescription></CardHeader>
                <CardContent><p class="text-2xl font-semibold">{{ submissionStats.today }}</p></CardContent>
            </Card>
            <Card class="border-l-4 border-l-green-500">
                <CardHeader class="pb-2"><CardDescription>This Week</CardDescription></CardHeader>
                <CardContent><p class="text-2xl font-semibold">{{ submissionStats.this_week }}</p></CardContent>
            </Card>
            <Card class="border-l-4 border-l-cyan-500">
                <CardHeader class="pb-2"><CardDescription>This Month</CardDescription></CardHeader>
                <CardContent><p class="text-2xl font-semibold">{{ submissionStats.this_month }}</p></CardContent>
            </Card>
        </div>

        <!-- Form Details + Settings -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left column -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Submission Stats by Status -->
                <Card v-if="Object.keys(submissionStats.by_status).length > 0">
                    <CardHeader>
                        <CardTitle>Submissions by Status</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                            <div v-for="(count, status) in submissionStats.by_status" :key="status" class="rounded-lg bg-muted/50 p-3 text-center">
                                <div class="text-lg font-semibold">{{ count }}</div>
                                <div class="text-xs text-muted-foreground">{{ capitalize(status as string) }}</div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Info -->
                <Card>
                    <CardHeader><CardTitle class="text-base">Form Info</CardTitle></CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Reference</span>
                            <Badge variant="outline" class="font-mono text-xs">{{ form.reference_code }}</Badge>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Created by</span>
                            <span>{{ form.creator?.name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Created</span>
                            <DateTime :date="form.created_at" format="table" />
                        </div>
                        <div v-if="form.opens_at" class="flex justify-between">
                            <span class="text-muted-foreground">Opens</span>
                            <DateTime :date="form.opens_at" format="datetime" />
                        </div>
                        <div v-if="form.closes_at" class="flex justify-between">
                            <span class="text-muted-foreground">Closes</span>
                            <DateTime :date="form.closes_at" format="datetime" />
                        </div>
                        <!-- Submission Progress -->
                        <div v-if="form.max_submissions" class="space-y-1 pt-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-muted-foreground">Submission Progress</span>
                                <span class="font-medium">{{ submissionStats.total }}/{{ form.max_submissions }}</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-muted">
                                <div
                                    class="h-2 rounded-full bg-primary transition-all duration-300"
                                    :style="{ width: Math.min(100, (submissionStats.total / form.max_submissions) * 100) + '%' }"
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Settings -->
                <Card>
                    <CardHeader><CardTitle class="text-base">Settings</CardTitle></CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Authentication required</span>
                            <Badge :variant="form.requires_authentication ? 'default' : 'outline'">
                                {{ form.requires_authentication ? 'Yes' : 'No' }}
                            </Badge>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Multiple submissions</span>
                            <Badge :variant="form.allow_multiple_submissions ? 'default' : 'outline'">
                                {{ form.allow_multiple_submissions ? 'Yes' : 'No' }}
                            </Badge>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Email notifications</span>
                            <Badge :variant="form.send_email_notification ? 'default' : 'outline'">
                                {{ form.send_email_notification ? 'Yes' : 'No' }}
                            </Badge>
                        </div>
                        <div v-if="form.max_submissions" class="flex items-center justify-between">
                            <span class="text-muted-foreground">Max submissions</span>
                            <span>{{ form.max_submissions }}</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Quick Actions -->
                <Card>
                    <CardHeader><CardTitle class="text-base">Quick Actions</CardTitle></CardHeader>
                    <CardContent class="space-y-2">
                        <Link :href="submissionsIndex.url({ form: form.uuid })" class="block">
                            <Button variant="outline" class="w-full justify-start">
                                <FileText class="mr-2 h-4 w-4" />View Submissions
                                <Badge v-if="submissionStats.total > 0" variant="secondary" class="ml-auto">{{ submissionStats.total }}</Badge>
                            </Button>
                        </Link>
                        <div class="flex items-center gap-2">
                            <a :href="publicFormUrl" target="_blank" rel="noopener noreferrer" class="flex-1 min-w-0">
                                <Button variant="outline" class="w-full justify-start truncate">
                                    <ExternalLink class="mr-2 h-4 w-4 shrink-0" />Public Form
                                </Button>
                            </a>
                            <Button variant="outline" size="icon" class="shrink-0" :title="copied ? 'Copied!' : 'Copy URL'" @click="copyPublicUrl">
                                <Check v-if="copied" class="h-4 w-4 text-green-600" />
                                <Clipboard v-else class="h-4 w-4" />
                            </Button>
                        </div>
                        <Button variant="outline" class="w-full justify-start" @click="statusDialogOpen = true">
                            <RefreshCw class="mr-2 h-4 w-4" />Change Status
                        </Button>
                        <Separator />
                        <Button variant="outline" class="w-full justify-start" @click="duplicateFormAction">
                            <Copy class="mr-2 h-4 w-4" />Duplicate Form
                        </Button>
                        <Button
                            variant="outline"
                            class="w-full justify-start text-red-600 hover:text-red-600"
                            @click="confirmDeleteForm"
                            :disabled="form.submissions_count > 0"
                        >
                            <Trash2 class="mr-2 h-4 w-4" />Delete Form
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Delete Form dialog -->
        <AlertDialog v-model:open="deleteFormDialogOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete Form</AlertDialogTitle>
                    <AlertDialogDescription>
                        Are you sure you want to delete this form? This action cannot be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction variant="destructive" @click="deleteFormConfirmed">Delete</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </SchoolLayout>

    <ChangeStatusDialog
        v-model:open="statusDialogOpen"
        :submit-url="formsChangeStatus.url({ form: form.uuid })"
        :current-status="form.status"
        :statuses="statuses"
        title="Change Form Status"
        :description="`Update the status for <strong>${form.title}</strong>.`"
    />
</template>

<script setup lang="ts">
import {
    edit as formsEdit,
    destroy as formsDestroy,
    duplicate as formsDuplicate,
    changeStatus as formsChangeStatus,
} from '@/routes/school/form-management/forms';
import { index as fieldsIndex } from '@/routes/school/form-management/forms/fields';
import { index as submissionsIndex } from '@/routes/school/form-management/forms/submissions';
import { show as publicFormShow } from '@/routes/school/form-management/forms/public';
import ChangeStatusDialog from '@/components/ChangeStatusDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Separator } from '@/components/ui/separator';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import DateTime from '@/components/DateTime.vue';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import {Check, Clipboard, Copy, Edit, ExternalLink, FileText, LayoutList, MoreHorizontal, RefreshCw, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

interface FormData {
    uuid: string;
    slug: string;
    title: string;
    description?: string;
    status: string;
    reference_code: string;
    requires_authentication: boolean;
    allow_multiple_submissions: boolean;
    send_email_notification: boolean;
    max_submissions?: number;
    opens_at?: string;
    closes_at?: string;
    fields_count: number;
    submissions_count: number;
    created_at: string;
    creator?: { id: number; name: string };
}

interface SubmissionStats {
    total: number;
    today: number;
    this_week: number;
    this_month: number;
    by_status: Record<string, number>;
}

interface Props {
    form: FormData;
    submissionStats: SubmissionStats;
    statuses: { value: string; label: string; variant?: 'default' | 'secondary' | 'destructive' | 'outline'; destructive?: boolean }[];
}

const props = defineProps<Props>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Forms', href: '/form-management/forms' },
    { title: props.form.title, href: '#' },
]);

const publicFormUrl = window.location.origin + publicFormShow.url({ uuid: props.form.uuid });

const copied = ref(false);
const copyPublicUrl = async () => {
    await navigator.clipboard.writeText(publicFormUrl);
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2000);
};

const capitalize = (s: string) => s.charAt(0).toUpperCase() + s.slice(1).replace(/_/g, ' ');

const statusVariant = (status: string) => {
    const map: Record<string, string> = {
        draft: 'secondary', published: 'default', active: 'default',
        closed: 'destructive', archived: 'outline',
    };
    return (map[status] ?? 'secondary') as 'default' | 'secondary' | 'destructive' | 'outline';
};

// Form actions
const statusDialogOpen = ref(false);
const deleteFormDialogOpen = ref(false);

const duplicateFormAction = () => {
    router.post(formsDuplicate.url({ form: props.form.uuid }));
};

const confirmDeleteForm = () => {
    deleteFormDialogOpen.value = true;
};

const deleteFormConfirmed = () => {
    router.delete(formsDestroy.url({ form: props.form.uuid }));
    deleteFormDialogOpen.value = false;
};
</script>
