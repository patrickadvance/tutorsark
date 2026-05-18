<template>
    <SchoolLayout container title="New Announcement" :breadcrumbs="breadcrumbs" class="space-y-6">

        <!-- Header -->
        <div>
            <h2 class="text-2xl font-bold tracking-tight">New Announcement</h2>
            <p class="text-muted-foreground">Pick a template or start from scratch, then choose your audience.</p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- ── Left: Form (col-span-2) ──────────────────────────────────── -->
            <div class="lg:col-span-2">
                <form class="space-y-5" @submit.prevent="submit">
                    <Card>
                        <CardHeader class="pb-4">
                            <CardTitle class="text-base">Announcement Details</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-5">

                            <!-- Title -->
                            <div class="space-y-1.5">
                                <Label for="ann-title">Title <span class="text-destructive">*</span></Label>
                                <Input
                                    id="ann-title"
                                    v-model="form.title"
                                    placeholder="e.g. Mid-term holiday notice"
                                    :class="form.errors.title ? 'border-destructive' : ''"
                                />
                                <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                            </div>

                            <!-- Body -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <Label for="ann-body">Message <span class="text-destructive">*</span></Label>
                                    <span
                                        :class="[
                                            'text-xs tabular-nums',
                                            form.body.length > 10000 ? 'text-destructive font-medium' : 'text-muted-foreground',
                                        ]"
                                    >{{ form.body.length.toLocaleString() }} / 10,000</span>
                                </div>
                                <Textarea
                                    id="ann-body"
                                    v-model="form.body"
                                    class="h-56 max-h-screen"
                                    rows="6"
                                    placeholder="Write your announcement here..."
                                    :class="form.errors.body ? 'border-destructive' : ''"
                                />
                                <p v-if="form.errors.body" class="text-xs text-destructive">{{ form.errors.body }}</p>
                            </div>

                            <!-- Type -->
                            <div class="space-y-1.5">
                                <Label>Type</Label>
                                <div class="flex gap-2">
                                    <button
                                        v-for="opt in typeOptions"
                                        :key="opt.value"
                                        type="button"
                                        :class="[
                                            'flex-1 rounded-lg border px-3 py-2 text-sm font-medium transition-all',
                                            form.type === opt.value
                                                ? opt.activeClass
                                                : 'border-border text-muted-foreground hover:border-primary/40',
                                        ]"
                                        @click="form.type = opt.value as 'info' | 'warning' | 'urgent'"
                                    >
                                        {{ opt.label }}
                                    </button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="pb-4">
                            <CardTitle class="text-base">Audience &amp; Delivery</CardTitle>
                            <CardDescription>Choose who receives this announcement and how it is delivered.</CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-5">

                            <!-- Everyone switch -->
                            <div class="flex items-center justify-between rounded-lg border px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <UsersRound class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <div>
                                        <p class="text-sm font-medium">Send to Everyone</p>
                                        <p class="text-xs text-muted-foreground">All active users in the school</p>
                                    </div>
                                </div>
                                <Switch v-model:model-value="sendToAll" />
                            </div>

                            <!-- Group selectors (visible when Everyone is OFF) -->
                            <div v-if="!sendToAll" class="space-y-2">
                                <p class="text-xs font-medium text-muted-foreground">Or select specific groups:</p>
                                <div class="grid grid-cols-3 gap-2">
                                    <button
                                        v-for="opt in groupOptions"
                                        :key="opt.value"
                                        type="button"
                                        :class="[
                                            'flex items-center gap-2 rounded-lg border px-3 py-2.5 text-sm transition-all',
                                            form.target_audience.includes(opt.value)
                                                ? 'border-primary bg-primary/5 text-primary font-medium'
                                                : 'border-border text-muted-foreground hover:border-primary/40 hover:bg-muted/40',
                                        ]"
                                        @click="toggleGroup(opt.value)"
                                    >
                                        <component :is="opt.icon" class="h-4 w-4 shrink-0" />
                                        {{ opt.label }}
                                    </button>
                                </div>
                                <p v-if="form.errors.target_audience" class="text-xs text-destructive">
                                    {{ form.errors.target_audience }}
                                </p>
                            </div>

                            <!-- Email toggle -->
                            <div class="flex items-center justify-between rounded-lg border px-4 py-3">
                                <div>
                                    <p class="text-sm font-medium">Also send by email</p>
                                    <p class="text-xs text-muted-foreground">Recipients will receive an email in addition to the in-app notification.</p>
                                </div>
                                <Switch v-model:model-value="form.send_email" />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-3">
                        <Link :href="index.url()">
                            <Button type="button" variant="ghost">Cancel</Button>
                        </Link>
                        <Button
                            type="submit"
                            :disabled="form.processing || form.target_audience.length === 0"
                        >
                            <Send v-if="!form.processing" class="mr-2 h-4 w-4" />
                            <Loader2 v-else class="mr-2 h-4 w-4 animate-spin" />
                            {{ form.processing ? 'Sending…' : 'Send Announcement' }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- ── Right: Sidebar (col-span-1) ──────────────────────────────── -->
            <div>
                <Accordion type="multiple" :default-value="['templates', 'recent']" class="space-y-6">

                    <!-- Quick Templates -->
                    <AccordionItem value="templates" class="rounded-xl border-2 px-1">
                        <AccordionTrigger class="px-3 text-sm font-semibold border-b">
                            Quick Templates
                        </AccordionTrigger>
                        <AccordionContent class="space-y-2 px-1 py-3 h-96 max-h-screen overflow-y-auto">
                            <button
                                v-for="tpl in templates"
                                :key="tpl.id"
                                type="button"
                                :class="[
                                    'w-full text-left rounded-lg border px-3 py-3 transition-all duration-150',
                                    activeTemplate === tpl.id
                                        ? 'border-primary bg-primary/5 ring-1 ring-primary/30'
                                        : 'border-border hover:border-primary/40 hover:bg-muted/40',
                                ]"
                                @click="applyTemplate(tpl)"
                            >
                                <div class="flex items-start gap-3">
                                    <span
                                        :class="[
                                            'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg',
                                            tpl.type === 'urgent'  ? 'bg-destructive/10 text-destructive' :
                                            tpl.type === 'warning' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-950 dark:text-yellow-400' :
                                                                     'bg-primary/10 text-primary',
                                        ]"
                                    >
                                        <component :is="tpl.icon" class="h-3.5 w-3.5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold leading-tight">{{ tpl.label }}</p>
                                        <p class="mt-0.5 text-xs text-muted-foreground leading-snug">{{ tpl.hint }}</p>
                                    </div>
                                </div>
                            </button>
                        </AccordionContent>
                    </AccordionItem>

                    <!-- Previously Sent -->
                    <AccordionItem
                        v-if="props.recentAnnouncements.length > 0"
                        value="recent"
                        class="rounded-xl border-2 px-1"
                    >
                        <AccordionTrigger class="px-3 text-sm font-semibold border-b">
                            Previously Sent
                        </AccordionTrigger>
                        <AccordionContent class="space-y-2 px-1 py-3 h-96 max-h-screen overflow-y-auto">
                            <button
                                v-for="ann in props.recentAnnouncements"
                                :key="ann.uuid"
                                type="button"
                                :class="[
                                    'w-full text-left rounded-lg border px-3 py-2.5 transition-all duration-150',
                                    activeRecent === ann.uuid
                                        ? 'border-primary bg-primary/5 ring-1 ring-primary/30'
                                        : 'border-border hover:border-primary/40 hover:bg-muted/40',
                                ]"
                                @click="applyRecent(ann)"
                            >
                                <p class="truncate text-sm font-medium leading-tight">{{ ann.title || '(no title)' }}</p>
                                <p class="mt-0.5 line-clamp-2 text-xs text-muted-foreground">{{ ann.body }}</p>
                            </button>
                        </AccordionContent>
                    </AccordionItem>

                </Accordion>
            </div>
        </div>
    </SchoolLayout>
</template>

<script setup lang="ts">
import { index, store } from '@/routes/school/announcement-management/announcements';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BookOpen,
    CalendarDays,
    CreditCard,
    GraduationCap,
    Loader2,
    Megaphone,
    Send,
    Users,
    UsersRound,
} from 'lucide-vue-next';
import { ref, computed } from 'vue';

// ── Props ──────────────────────────────────────────────────────────────────────

interface RecentAnnouncement {
    uuid:            string;
    title:           string;
    body:            string;
    type:            'info' | 'warning' | 'urgent';
    target_audience: string[];
}

const props = defineProps<{
    recentAnnouncements: RecentAnnouncement[];
}>();

// ── Breadcrumbs ────────────────────────────────────────────────────────────────

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Announcements', href: index.url() },
    { title: 'New', href: '' },
];

// ── Form ───────────────────────────────────────────────────────────────────────

const form = useForm({
    title:           '',
    body:            '',
    type:            'info' as 'info' | 'warning' | 'urgent',
    target_audience: [] as string[],
    send_email:      false,
});

const submit = () => {
    form.post(store.url(), {
        onSuccess: () => form.reset(),
    });
};

// ── Audience ───────────────────────────────────────────────────────────────────

const groupOptions = [
    { value: 'staff',    label: 'Staff',    icon: Users },
    { value: 'students', label: 'Students', icon: GraduationCap },
    { value: 'parents',  label: 'Parents',  icon: Users },
];

const sendToAll = computed({
    get: () => form.target_audience.includes('all'),
    set: (val: boolean) => {
        form.target_audience = val ? ['all'] : [];
    },
});

const toggleGroup = (value: string) => {
    const idx = form.target_audience.indexOf(value);
    if (idx === -1) {
        form.target_audience = [...form.target_audience, value];
    } else {
        form.target_audience = form.target_audience.filter(v => v !== value);
    }
};

// ── Type options ───────────────────────────────────────────────────────────────

const typeOptions = [
    { value: 'info',    label: 'Info',    activeClass: 'border-primary bg-primary/5 text-primary' },
    { value: 'warning', label: 'Warning', activeClass: 'border-yellow-500 bg-yellow-50 text-yellow-700 dark:bg-yellow-950/40 dark:text-yellow-400' },
    { value: 'urgent',  label: 'Urgent',  activeClass: 'border-destructive bg-destructive/5 text-destructive' },
];

// ── Templates ──────────────────────────────────────────────────────────────────

interface Template {
    id: string;
    label: string;
    hint: string;
    icon: any;
    type: 'info' | 'warning' | 'urgent';
    title: string;
    body: string;
    audience: string[];
}

const templates: Template[] = [
    {
        id: 'blank',
        label: 'General Announcement',
        hint: 'Start from scratch',
        icon: Megaphone,
        type: 'info',
        title: '',
        body: '',
        audience: ['all'],
    },
    {
        id: 'holiday',
        label: 'Holiday Notice',
        hint: 'School closure or public holiday',
        icon: CalendarDays,
        type: 'info',
        title: 'School Holiday Notice',
        body: 'Dear Parents, Staff, and Students,\n\nPlease be informed that school will be closed on [Date] in observance of [Holiday Name].\n\nNormal activities will resume on [Resumption Date].\n\nThank you.',
        audience: ['all'],
    },
    {
        id: 'exam',
        label: 'Exam Notice',
        hint: 'Upcoming exam dates and preparation tips',
        icon: BookOpen,
        type: 'warning',
        title: 'End-of-Term Examination Notice',
        body: 'Dear Students and Parents,\n\nThis is to inform you that end-of-term examinations will commence on [Start Date] and conclude on [End Date].\n\nStudents are advised to:\n- Review all course materials\n- Arrive at school 15 minutes before each exam\n- Bring all required stationery\n\nAll the best in your preparations.',
        audience: ['students', 'parents'],
    },
    {
        id: 'fee',
        label: 'Fee Payment Reminder',
        hint: 'Outstanding fees or payment deadline',
        icon: CreditCard,
        type: 'warning',
        title: 'Fee Payment Reminder',
        body: 'Dear Parents and Guardians,\n\nThis is a friendly reminder that the deadline for payment of school fees for the current term is [Deadline Date].\n\nKindly ensure all outstanding fees are settled to avoid any disruption to your child\'s academic activities.\n\nFor payment enquiries, please contact the school bursar.\n\nThank you for your prompt attention.',
        audience: ['parents'],
    },
    {
        id: 'pta',
        label: 'PTA / Parents Meeting',
        hint: 'Invite parents to a scheduled meeting',
        icon: UsersRound,
        type: 'info',
        title: 'Parents-Teacher Association Meeting',
        body: 'Dear Parents and Guardians,\n\nYou are cordially invited to the PTA meeting scheduled for:\n\n📅 Date: [Date]\n🕐 Time: [Time]\n📍 Venue: [Venue]\n\nAgenda items include [briefly describe topics].\n\nYour presence and active participation are highly encouraged.\n\nWarm regards,\nSchool Administration',
        audience: ['parents'],
    },
    {
        id: 'urgent',
        label: 'Urgent Notice',
        hint: 'Time-sensitive or emergency information',
        icon: AlertTriangle,
        type: 'urgent',
        title: 'URGENT: [Subject]',
        body: 'URGENT NOTICE\n\nDear [Audience],\n\nThis is an urgent notification regarding [brief description of the matter].\n\n[Provide all relevant details here.]\n\nPlease take immediate action as required.\n\nThank you.',
        audience: ['all'],
    },
];

const activeTemplate = ref<string | null>(null);

const applyTemplate = (tpl: Template) => {
    activeTemplate.value = tpl.id;
    activeRecent.value   = null;
    form.title           = tpl.title;
    form.body            = tpl.body;
    form.type            = tpl.type;
    form.target_audience = [...tpl.audience];
};

// ── Recent announcements ───────────────────────────────────────────────────────

const activeRecent = ref<string | null>(null);

const applyRecent = (ann: RecentAnnouncement) => {
    activeRecent.value   = ann.uuid;
    activeTemplate.value = null;
    form.title           = ann.title;
    form.body            = ann.body;
    form.type            = ann.type;
    form.target_audience = [...ann.target_audience];
};
</script>
