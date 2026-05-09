<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import * as usersRoute from '@/routes/staff/staff/users';
import * as schoolsRoute from '@/routes/staff/staff/schools';
import StaffLayout from '@/layouts/StaffLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';
import {
    Building2,
    CalendarCheck,
    CheckCircle2,
    Clock,
    ExternalLink,
    KeyRound,
    Link2,
    Mail,
    Monitor,
    ShieldCheck,
    User,
    Users,
    XCircle,
} from 'lucide-vue-next';

interface SchoolEntry {
    id: number;
    uuid: string;
    name: string;
    email: string | null;
    logo: string | null;
    status: string;
    is_active: boolean;
}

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

interface UserData {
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
    schools: SchoolEntry[];
    social_accounts: SocialAccount[];
    sessions: Session[];
}

const props = defineProps<{ user: UserData }>();

const activeTab = ref('overview');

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
    props.user.name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase(),
);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '//staff.tutorsark.test/dashboard' },
    { title: 'Users', href: usersRoute.index.url() },
    { title: props.user.name, href: '#' },
];

const triggerClass = 'h-11 flex-row items-center rounded-none border-b-2 border-transparent bg-transparent px-4 text-sm data-[state=active]:border-primary data-[state=active]:shadow-none';
</script>

<template>
    <StaffLayout :title="user.name" :breadcrumbs="breadcrumbs">
        <Head :title="user.name" />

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
                                <h1 class="truncate text-2xl font-bold tracking-tight">{{ user.name }}</h1>
                                <Badge v-if="user.verified" variant="success" class="gap-1 shrink-0">
                                    <CheckCircle2 class="h-3 w-3" /> Verified
                                </Badge>
                                <Badge v-else variant="warning" class="gap-1 shrink-0">
                                    <XCircle class="h-3 w-3" /> Unverified
                                </Badge>
                            </div>

                            <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-muted-foreground">
                                <span class="flex items-center gap-1.5">
                                    <Mail class="h-3.5 w-3.5 shrink-0" /> {{ user.email }}
                                </span>
                                <span v-if="user.two_factor" class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                                    <ShieldCheck class="h-3.5 w-3.5 shrink-0" /> 2FA enabled
                                </span>
                            </div>

                            <div v-if="user.roles.length" class="flex flex-wrap gap-1.5">
                                <Badge v-for="role in user.roles" :key="role" variant="secondary">{{ role }}</Badge>
                            </div>
                        </div>

                        <!-- Actions + timestamps -->
                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <Button as-child size="sm" variant="outline">
                                <Link :href="usersRoute.index.url()">
                                    <Users class="mr-1.5 h-3.5 w-3.5" /> All Users
                                </Link>
                            </Button>
                            <div class="text-right text-xs text-muted-foreground space-y-0.5">
                                <p class="flex items-center gap-1 justify-end">
                                    <CalendarCheck class="h-3 w-3" /> Joined {{ formatDate(user.created_at) }}
                                </p>
                                <p class="flex items-center gap-1 justify-end">
                                    <Clock class="h-3 w-3" /> Updated {{ formatDate(user.updated_at) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- KPI row -->
                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-500/10">
                                <Building2 class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ user.schools_count }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Schools</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-500/10">
                                <KeyRound class="h-4 w-4 text-violet-600 dark:text-violet-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ user.roles.length }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Roles</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10">
                                <Link2 class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ user.social_accounts.length }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">Linked Accounts</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-lg border bg-background/60 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/10">
                                <Monitor class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                            </div>
                            <div>
                                <p class="text-xl font-bold leading-none">{{ user.sessions.length }}</p>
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
                            <TabsTrigger value="schools" :class="triggerClass">
                                <Building2 class="inline mr-1.5 h-3.5 w-3.5" /> Schools
                                <span v-if="user.schools_count"
                                    class="ml-1.5 rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-semibold tabular-nums">
                                    {{ user.schools_count }}
                                </span>
                            </TabsTrigger>
                            <TabsTrigger value="security" :class="triggerClass">
                                <ShieldCheck class="inline mr-1.5 h-3.5 w-3.5" /> Security
                            </TabsTrigger>
                            <TabsTrigger value="sessions" :class="triggerClass">
                                <Monitor class="inline mr-1.5 h-3.5 w-3.5" /> Sessions
                                <span v-if="user.sessions.length"
                                    class="ml-1.5 rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-semibold tabular-nums">
                                    {{ user.sessions.length }}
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
                                        <span class="font-mono font-medium">{{ user.id }}</span>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Name</span>
                                        <span class="font-medium">{{ user.name }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                                        <span class="shrink-0 text-muted-foreground">Email</span>
                                        <a :href="`mailto:${user.email}`" class="truncate font-medium text-primary hover:underline">{{ user.email }}</a>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Email Verified</span>
                                        <div class="flex items-center gap-1.5">
                                            <CheckCircle2 v-if="user.verified" class="h-3.5 w-3.5 text-emerald-500" />
                                            <XCircle v-else class="h-3.5 w-3.5 text-muted-foreground" />
                                            <span class="text-xs">{{ user.verified ? formatDate(user.verified_at) : 'Not verified' }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Joined</span>
                                        <span class="font-medium">{{ formatDate(user.created_at) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between px-4 py-2.5">
                                        <span class="text-muted-foreground">Last Updated</span>
                                        <span class="font-medium">{{ formatDate(user.updated_at) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-5">
                                <!-- Roles -->
                                <div>
                                    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Roles</p>
                                    <div v-if="user.roles.length" class="flex flex-wrap gap-2">
                                        <Badge v-for="role in user.roles" :key="role" variant="secondary" class="gap-1">
                                            <KeyRound class="h-3 w-3" /> {{ role }}
                                        </Badge>
                                    </div>
                                    <p v-else class="text-sm text-muted-foreground">No roles assigned</p>
                                </div>

                                <Separator />

                                <!-- Linked accounts -->
                                <div>
                                    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Linked Social Accounts</p>
                                    <div v-if="user.social_accounts.length" class="space-y-2">
                                        <div v-for="sa in user.social_accounts" :key="sa.id"
                                            class="flex items-center gap-3 rounded-lg border px-3 py-2.5">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-bold uppercase">
                                                {{ sa.provider.charAt(0) }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-medium capitalize">{{ sa.provider }}</p>
                                                <p class="truncate text-xs text-muted-foreground">{{ sa.email }}</p>
                                            </div>
                                            <span class="shrink-0 text-xs text-muted-foreground">{{ formatDate(sa.linked_at) }}</span>
                                        </div>
                                    </div>
                                    <p v-else class="text-sm text-muted-foreground">No linked accounts</p>
                                </div>
                            </div>
                        </div>
                    </TabsContent>

                    <!-- ── Schools ─────────────────────────────────────── -->
                    <TabsContent value="schools" class="m-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>School</TableHead>
                                    <TableHead>Email</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Access</TableHead>
                                    <TableHead class="w-12"></TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="school in user.schools" :key="school.id">
                                    <TableCell>
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-muted">
                                                <img v-if="school.logo" :src="school.logo" :alt="school.name" class="h-7 w-7 rounded object-cover" />
                                                <Building2 v-else class="h-3.5 w-3.5 text-muted-foreground" />
                                            </div>
                                            <span class="font-medium">{{ school.name }}</span>
                                        </div>
                                    </TableCell>
                                    <TableCell class="text-sm text-muted-foreground">{{ school.email ?? '—' }}</TableCell>
                                    <TableCell>
                                        <Badge v-if="school.status === 'active'" variant="success">Active</Badge>
                                        <Badge v-else variant="secondary">{{ school.status }}</Badge>
                                    </TableCell>
                                    <TableCell>
                                        <Badge v-if="school.is_active" variant="outline">Enabled</Badge>
                                        <Badge v-else variant="destructive">Disabled</Badge>
                                    </TableCell>
                                    <TableCell>
                                        <Button as-child variant="ghost" size="icon" class="h-8 w-8">
                                            <Link :href="schoolsRoute.show.url({ school: school.id })">
                                                <ExternalLink class="h-3.5 w-3.5" />
                                            </Link>
                                        </Button>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="!user.schools.length">
                                    <TableCell colspan="5" class="py-10 text-center text-muted-foreground">
                                        This user has not joined any school.
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </TabsContent>

                    <!-- ── Security ────────────────────────────────────── -->
                    <TabsContent value="security" class="m-0 p-5">
                        <div class="max-w-md space-y-4">
                            <div class="flex items-center justify-between rounded-lg border px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-500/10">
                                        <CheckCircle2 class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">Email Verification</p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ user.verified ? `Verified on ${formatDate(user.verified_at)}` : 'Email not yet verified' }}
                                        </p>
                                    </div>
                                </div>
                                <Badge :variant="user.verified ? 'success' : 'warning'">
                                    {{ user.verified ? 'Verified' : 'Pending' }}
                                </Badge>
                            </div>

                            <div class="flex items-center justify-between rounded-lg border px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg" :class="user.two_factor ? 'bg-emerald-500/10' : 'bg-muted'">
                                        <ShieldCheck class="h-4 w-4" :class="user.two_factor ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">Two-Factor Authentication</p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ user.two_factor ? 'Authenticator app configured' : 'Not configured' }}
                                        </p>
                                    </div>
                                </div>
                                <Badge :variant="user.two_factor ? 'success' : 'secondary'">
                                    {{ user.two_factor ? 'Enabled' : 'Disabled' }}
                                </Badge>
                            </div>

                            <div class="flex items-center justify-between rounded-lg border px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-500/10">
                                        <Link2 class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">Linked OAuth Accounts</p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ user.social_accounts.length ? user.social_accounts.map(s => s.provider).join(', ') : 'None linked' }}
                                        </p>
                                    </div>
                                </div>
                                <Badge variant="secondary">{{ user.social_accounts.length }}</Badge>
                            </div>
                        </div>
                    </TabsContent>

                    <!-- ── Sessions ────────────────────────────────────── -->
                    <TabsContent value="sessions" class="m-0">
                        <div v-if="user.sessions.length">
                            <div v-for="(session, i) in user.sessions" :key="i"
                                class="flex items-center gap-4 border-b px-5 py-3.5 last:border-0">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-muted">
                                    <Monitor class="h-4 w-4 text-muted-foreground" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">
                                        {{ parseUserAgent(session.user_agent) }}
                                        <span v-if="parseOS(session.user_agent)" class="font-normal text-muted-foreground">
                                            · {{ parseOS(session.user_agent) }}
                                        </span>
                                    </p>
                                    <p class="mt-0.5 truncate text-xs text-muted-foreground font-mono">{{ session.user_agent ?? 'Unknown' }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-mono text-muted-foreground">{{ session.ip_address ?? '—' }}</p>
                                    <p class="text-xs text-muted-foreground">{{ formatDateTime(session.last_activity) }}</p>
                                </div>
                            </div>
                        </div>
                        <div v-else class="flex flex-col items-center justify-center gap-3 py-16 text-center">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                                <Monitor class="h-5 w-5 text-muted-foreground" />
                            </div>
                            <p class="font-semibold">No active sessions</p>
                            <p class="text-sm text-muted-foreground">This user has no recorded sessions.</p>
                        </div>
                    </TabsContent>
                </Tabs>
            </Card>
        </div>
    </StaffLayout>
</template>
