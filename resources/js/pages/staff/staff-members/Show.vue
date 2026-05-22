<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import * as staffMembersRoute from '@/routes/staff/staff-members';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    Dialog,
    DialogScrollContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import {
    CalendarCheck,
    CheckCircle2,
    Clock,
    KeyRound,
    Link2,
    Loader2,
    Mail,
    Monitor,
    Pencil,
    ShieldCheck,
    Trash2,
    User,
    XCircle,
} from 'lucide-vue-next';

interface SocialAccount {
    id: number;
    provider: string;
    name: string | null;
    email: string;
    avatar: string | null;
    linked_at: string;
}

interface Session {
    ip_address: string | null;
    user_agent: string | null;
    last_activity: string;
}

interface MemberData {
    id: number;
    name: string;
    email: string;
    verified: boolean;
    verified_at: string | null;
    two_factor: boolean;
    schools_count: number;
    roles: string[];
    created_at: string;
    updated_at: string;
    social_accounts: SocialAccount[];
    sessions: Session[];
}

interface RoleOption {
    id: number;
    name: string;
}

const props = defineProps<{
    member: MemberData;
    availableRoles: RoleOption[];
}>();

const activeTab = ref('overview');

const rolesDialogOpen = ref(false);
const savingRoles = ref(false);
const dialogRoles = ref<string[]>([...props.member.roles]);

const dialogRolesChanged = computed(() => {
    const a = dialogRoles.value;
    const b = props.member.roles;
    return a.length !== b.length || b.some(r => !a.includes(r));
});

function openRolesDialog() {
    dialogRoles.value = [...props.member.roles];
    rolesDialogOpen.value = true;
}

function toggleDialogRole(name: string, checked: boolean) {
    if (checked) {
        if (!dialogRoles.value.includes(name)) dialogRoles.value.push(name);
    } else {
        dialogRoles.value = dialogRoles.value.filter(r => r !== name);
    }
}

function saveRoles() {
    savingRoles.value = true;
    router.patch(
        staffMembersRoute.update.url({ staffMember: props.member.id }),
        { roles: dialogRoles.value },
        {
            preserveScroll: true,
            onSuccess: () => { rolesDialogOpen.value = false; },
            onFinish: () => { savingRoles.value = false; },
        },
    );
}

function revokeAccess() {
    router.delete(staffMembersRoute.destroy.url({ staffMember: props.member.id }));
}

function formatDate(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('en-NG', { dateStyle: 'medium' });
}

function formatDateTime(iso: string | null) {
    if (!iso) return '—';
    return new Date(iso).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' });
}

function parseUserAgent(ua: string | null): string {
    if (!ua) return 'Unknown browser';
    if (/chrome/i.test(ua) && !/edge/i.test(ua) && !/opr/i.test(ua)) return 'Chrome';
    if (/firefox/i.test(ua)) return 'Firefox';
    if (/safari/i.test(ua) && !/chrome/i.test(ua)) return 'Safari';
    if (/edg/i.test(ua)) return 'Edge';
    if (/opr|opera/i.test(ua)) return 'Opera';
    return 'Unknown browser';
}

function parseOS(ua: string | null): string {
    if (!ua) return '';
    if (/windows/i.test(ua)) return 'Windows';
    if (/mac os/i.test(ua)) return 'macOS';
    if (/linux/i.test(ua)) return 'Linux';
    if (/android/i.test(ua)) return 'Android';
    if (/iphone|ipad/i.test(ua)) return 'iOS';
    return '';
}

const initials = computed(() =>
    props.member.name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase(),
);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Staff Members', href: staffMembersRoute.index.url() },
    { title: props.member.name, href: '#' },
];

const triggerClass = 'h-11 flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none';
</script>

<template>
    <StaffLayout :title="member.name" :breadcrumbs="breadcrumbs">
        <Head :title="member.name" />

        <div class="space-y-5">
            <!-- ── Hero ─────────────────────────────────────────────────── -->
            <div class="relative overflow-hidden rounded-xl border bg-linear-to-br from-card via-card to-muted/40 shadow-sm">
                <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.04]">
                    <div class="absolute -right-16 -top-16 h-72 w-72 rounded-full bg-primary" />
                    <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-primary" />
                </div>

                <div class="relative px-6 py-6">
                    <div class="flex flex-wrap items-start gap-5">
                        <!-- Avatar -->
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border-2 border-border bg-background text-2xl font-bold uppercase text-muted-foreground shadow-md">
                            {{ initials }}
                        </div>

                        <!-- Identity -->
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="truncate text-2xl font-bold tracking-tight">{{ member.name }}</h1>
                                <Badge v-if="member.verified" variant="success" class="gap-1 shrink-0">
                                    <CheckCircle2 class="h-3 w-3" /> Verified
                                </Badge>
                                <Badge v-else variant="warning" class="gap-1 shrink-0">
                                    <XCircle class="h-3 w-3" /> Unverified
                                </Badge>
                                <Badge variant="outline" class="gap-1 shrink-0 text-violet-600 dark:text-violet-400 border-violet-200 dark:border-violet-800">
                                    <ShieldCheck class="h-3 w-3" /> Platform Staff
                                </Badge>
                            </div>

                            <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-muted-foreground">
                                <span class="flex items-center gap-1.5">
                                    <Mail class="h-3.5 w-3.5 shrink-0" /> {{ member.email }}
                                </span>
                                <span v-if="member.two_factor" class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                    <ShieldCheck class="h-3.5 w-3.5 shrink-0" /> 2FA enabled
                                </span>
                            </div>

                            <div v-if="member.roles.length" class="flex flex-wrap gap-1.5">
                                <Badge v-for="role in member.roles" :key="role" variant="secondary">{{ role }}</Badge>
                            </div>
                        </div>

                        <!-- Actions + timestamps -->
                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <div class="flex gap-2">
                                <AlertDialog>
                                    <AlertDialogTrigger as-child>
                                        <Button size="sm" variant="destructive" class="gap-1.5">
                                            <Trash2 class="h-3.5 w-3.5" /> Revoke Access
                                        </Button>
                                    </AlertDialogTrigger>
                                    <AlertDialogContent>
                                        <AlertDialogHeader>
                                            <AlertDialogTitle>Revoke staff access?</AlertDialogTitle>
                                            <AlertDialogDescription>
                                                This will remove all platform roles from <strong>{{ member.name }}</strong>
                                                and revoke their staff access. Their account will remain but they will
                                                no longer be able to access the staff portal.
                                            </AlertDialogDescription>
                                        </AlertDialogHeader>
                                        <AlertDialogFooter>
                                            <AlertDialogCancel>Cancel</AlertDialogCancel>
                                            <AlertDialogAction
                                                class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                                @click="revokeAccess"
                                            >
                                                Revoke Access
                                            </AlertDialogAction>
                                        </AlertDialogFooter>
                                    </AlertDialogContent>
                                </AlertDialog>
                            </div>
                            <div class="text-right text-xs text-muted-foreground space-y-0.5">
                                <p class="flex items-center gap-1 justify-end">
                                    <CalendarCheck class="h-3 w-3" /> Joined {{ formatDate(member.created_at) }}
                                </p>
                                <p class="flex items-center gap-1 justify-end">
                                    <Clock class="h-3 w-3" /> Updated {{ formatDate(member.updated_at) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- KPI row -->
                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-500/10">
                                <KeyRound class="h-4 w-4 text-violet-600 dark:text-violet-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ member.roles.length }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Roles</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10">
                                <Link2 class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ member.social_accounts.length }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Linked Accounts</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/10">
                                <Monitor class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ member.sessions.length }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Active Sessions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Detail card ───────────────────────────────────────────── -->
            <Card class="overflow-hidden">
                <Tabs v-model="activeTab" class="space-y-0">
                    <div class="border-b px-1">
                        <TabsList class="h-11 gap-0 bg-transparent p-0">
                            <TabsTrigger value="overview" :class="triggerClass">
                                <User class="inline mr-1.5 h-3.5 w-3.5" /> Overview
                            </TabsTrigger>
                            <TabsTrigger value="security" :class="triggerClass">
                                <ShieldCheck class="inline mr-1.5 h-3.5 w-3.5" /> Security
                            </TabsTrigger>
                            <TabsTrigger value="sessions" :class="triggerClass">
                                <Monitor class="inline mr-1.5 h-3.5 w-3.5" /> Sessions
                                <span v-if="member.sessions.length"
                                    class="ml-1.5 rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-semibold tabular-nums">
                                    {{ member.sessions.length }}
                                </span>
                            </TabsTrigger>
                        </TabsList>
                    </div>

                    <!-- ── Overview ────────────────────────────────────── -->
                    <TabsContent value="overview" class="m-0 p-5">
                        <div class="grid gap-5 md:grid-cols-2">
                            <!-- Account info -->
                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Account Details</p>
                                <div class="divide-y rounded-lg border text-sm">
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">ID</span>
                                        <span class="font-mono font-medium">{{ member.id }}</span>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Name</span>
                                        <span class="font-medium">{{ member.name }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                                        <span class="shrink-0 text-muted-foreground">Email</span>
                                        <a :href="`mailto:${member.email}`" class="truncate font-medium text-primary hover:underline">{{ member.email }}</a>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Email Verified</span>
                                        <div class="flex items-center gap-1.5">
                                            <CheckCircle2 v-if="member.verified" class="h-3.5 w-3.5 text-emerald-500" />
                                            <XCircle v-else class="h-3.5 w-3.5 text-muted-foreground" />
                                            <span class="text-xs">{{ member.verified ? formatDate(member.verified_at) : 'Not verified' }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Joined</span>
                                        <span class="font-medium">{{ formatDate(member.created_at) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Last Updated</span>
                                        <span class="font-medium">{{ formatDate(member.updated_at) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Platform roles summary -->
                            <div>
                                <div class="mb-3 flex items-center justify-between">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Platform Roles</p>
                                    <Dialog v-model:open="rolesDialogOpen">
                                        <DialogTrigger as-child>
                                            <Button size="sm" variant="outline" class="h-7 gap-1 px-2.5 text-xs" @click="openRolesDialog">
                                                <Pencil class="h-3 w-3" /> Manage Roles
                                            </Button>
                                        </DialogTrigger>
                                        <DialogScrollContent class="max-w-sm">
                                            <DialogHeader>
                                                <DialogTitle>Manage Roles</DialogTitle>
                                                <DialogDescription>
                                                    Select the platform roles for {{ member.name }}.
                                                </DialogDescription>
                                            </DialogHeader>
                                            <div class="divide-y rounded-lg border">
                                                <label
                                                    v-for="role in availableRoles"
                                                    :key="role.id"
                                                    class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 hover:bg-muted/40 transition-colors"
                                                >
                                                    <span class="text-sm font-medium">{{ role.name }}</span>
                                                    <Switch
                                                        :model-value="dialogRoles.includes(role.name)"
                                                        @update:model-value="(v: boolean) => toggleDialogRole(role.name, v)"
                                                    />
                                                </label>
                                            </div>
                                            <DialogFooter class="gap-2">
                                                <Button
                                                    variant="outline"
                                                    @click="rolesDialogOpen = false"
                                                >
                                                    Cancel
                                                </Button>
                                                <Button
                                                    :disabled="!dialogRolesChanged || dialogRoles.length === 0 || savingRoles"
                                                    @click="saveRoles"
                                                >
                                                    <Loader2 v-if="savingRoles" class="mr-1.5 h-4 w-4 animate-spin" />
                                                    Save Roles
                                                </Button>
                                            </DialogFooter>
                                        </DialogScrollContent>
                                    </Dialog>
                                </div>
                                <div v-if="member.roles.length" class="flex flex-wrap gap-2">
                                    <Badge v-for="role in member.roles" :key="role" variant="secondary" class="gap-1">
                                        <KeyRound class="h-3 w-3" /> {{ role }}
                                    </Badge>
                                </div>
                                <p v-else class="text-sm text-muted-foreground">No platform roles assigned.</p>
                            </div>
                        </div>
                    </TabsContent>

                    <!-- ── Security ───────────────────────────────────── -->
                    <TabsContent value="security" class="m-0 p-5">
                        <div class="max-w-md space-y-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Two-Factor Authentication</p>
                            <div class="flex items-center gap-3 rounded-lg border p-4">
                                <div :class="member.two_factor ? 'bg-emerald-500/10' : 'bg-muted'" class="flex h-10 w-10 items-center justify-center rounded-lg">
                                    <ShieldCheck :class="member.two_factor ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'" class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="font-medium text-sm">{{ member.two_factor ? '2FA Enabled' : '2FA Not Enabled' }}</p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ member.two_factor
                                            ? 'This account is protected with two-factor authentication.'
                                            : 'This account has not enabled two-factor authentication.' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Social accounts -->
                            <div v-if="member.social_accounts.length">
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Linked Social Accounts</p>
                                <div class="divide-y rounded-lg border text-sm">
                                    <div v-for="sa in member.social_accounts" :key="sa.id" class="flex items-center justify-between px-4 py-2.5">
                                        <div class="flex items-center gap-2">
                                            <Link2 class="h-3.5 w-3.5 text-muted-foreground" />
                                            <span class="capitalize font-medium">{{ sa.provider }}</span>
                                            <span class="text-muted-foreground">{{ sa.email }}</span>
                                        </div>
                                        <span class="text-xs text-muted-foreground">{{ formatDate(sa.linked_at) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </TabsContent>

                    <!-- ── Sessions ───────────────────────────────────── -->
                    <TabsContent value="sessions" class="m-0 p-5">
                        <div v-if="member.sessions.length" class="divide-y rounded-lg border text-sm">
                            <div v-for="(session, idx) in member.sessions" :key="idx" class="flex items-center justify-between gap-4 px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <Monitor class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <div>
                                        <p class="font-medium leading-none">{{ parseUserAgent(session.user_agent) }} <span class="text-muted-foreground font-normal">on {{ parseOS(session.user_agent) }}</span></p>
                                        <p class="mt-0.5 text-xs text-muted-foreground">{{ session.ip_address ?? 'Unknown IP' }}</p>
                                    </div>
                                </div>
                                <p class="shrink-0 text-xs text-muted-foreground">{{ formatDateTime(session.last_activity) }}</p>
                            </div>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">No recent sessions found.</p>
                    </TabsContent>
                </Tabs>
            </Card>
        </div>
    </StaffLayout>
</template>
