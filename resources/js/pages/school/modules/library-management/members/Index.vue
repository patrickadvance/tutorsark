<template>
    <SchoolLayout container :title="library ? `${library.name} — Members` : 'Library Members'" class="space-y-4" :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight sm:text-3xl">
                    {{ library ? `${library.name} — Members` : 'Library Members' }}
                </h2>
                <p class="text-muted-foreground">Registered students and staff with library access.</p>
            </div>
            <Button v-if="library" @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Register Member
            </Button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <Input v-model="filters.search" placeholder="Search name, email, or membership number…" class="w-full sm:max-w-sm" @input="search" />
            <Select v-model="filters.member_type" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-44"><SelectValue placeholder="Type" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Types</SelectItem>
                    <SelectItem v-for="opt in memberTypes" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="filters.status" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-40"><SelectValue placeholder="Status" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Statuses</SelectItem>
                    <SelectItem v-for="opt in statuses" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                </SelectContent>
            </Select>
            <!-- Library filter only on global index -->
            <Select v-if="!library && libraries" v-model="filters.library" @update:model-value="applyFilters">
                <SelectTrigger class="w-full sm:w-48"><SelectValue placeholder="Library" /></SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All Libraries</SelectItem>
                    <SelectItem v-for="lib in libraries" :key="lib.id" :value="String(lib.id)">{{ lib.name }}</SelectItem>
                </SelectContent>
            </Select>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Member</TableHead>
                            <TableHead v-if="!library">Library</TableHead>
                            <TableHead>Membership No.</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Expiry</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="members.data.length === 0">
                            <TableCell :colspan="library ? 6 : 7" class="py-10 text-center text-muted-foreground">No members found.</TableCell>
                        </TableRow>
                        <TableRow v-for="member in members.data" :key="member.uuid">
                            <TableCell>
                                <div class="font-medium">{{ member.user?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ member.user?.email }}</div>
                            </TableCell>
                            <TableCell v-if="!library">{{ member.library?.name ?? '—' }}</TableCell>
                            <TableCell><Badge variant="outline" class="font-mono text-xs">{{ member.membership_number }}</Badge></TableCell>
                            <TableCell class="capitalize">{{ member.member_type }}</TableCell>
                            <TableCell>{{ member.membership_expiry_date ? formatDate(member.membership_expiry_date) : 'No expiry' }}</TableCell>
                            <TableCell>
                                <Badge :variant="(statusVariant(member.status) as any)">{{ statusLabel(member.status) }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <Link :href="memberShow.url({ member: member.uuid })">
                                        <Button variant="ghost" size="icon" title="View"><Eye class="h-4 w-4" /></Button>
                                    </Link>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <div v-if="members.last_page > 1" class="flex justify-end gap-2">
            <Button variant="outline" size="sm" :disabled="!members.prev_page_url" @click="goToPage(members.current_page - 1)">Previous</Button>
            <span class="flex items-center px-2 text-sm text-muted-foreground">{{ members.current_page }} / {{ members.last_page }}</span>
            <Button variant="outline" size="sm" :disabled="!members.next_page_url" @click="goToPage(members.current_page + 1)">Next</Button>
        </div>
    </SchoolLayout>

    <Dialog :open="dialogOpen" @update:open="dialogOpen = $event">
        <DialogScrollContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Register Member</DialogTitle>
                <DialogDescription>{{ `Register a user as a member of ${library?.name ?? 'this library'}.` }}</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div>
                    <SchoolUserSelect
                        :model-value="form.user_id ?? undefined"
                        label="User"
                        required
                        :error="form.errors.user_id"
                        @update:model-value="form.user_id = $event"
                    />
                </div>
                <div class="space-y-1.5">
                    <Label>Member Type <span class="text-destructive">*</span></Label>
                    <Select v-model="form.member_type">
                        <SelectTrigger><SelectValue placeholder="Select type" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="opt in memberTypes" :key="opt.value" :value="opt.value">{{ opt.label }}</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.member_type" />
                </div>
                <div class="space-y-1.5">
                    <Label>Membership Expiry</Label>
                    <Input v-model="form.membership_expiry_date" type="date" />
                    <InputError :message="form.errors.membership_expiry_date" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" @click="dialogOpen = false">Cancel</Button>
                <Button type="button" :disabled="form.processing" @click="submit">
                    <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                    {{ form.processing ? 'Saving…' : 'Register' }}
                </Button>
            </DialogFooter>
        </DialogScrollContent>
    </Dialog>
</template>

<script setup lang="ts">
import SchoolUserSelect from '@/components/SchoolUserSelect.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogScrollContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import SchoolLayout from '@/layouts/SchoolLayout.vue';
import { show as memberShow, index as membersIndex } from '@/routes/school/library-management/members';
import { index as libraryMembersIndex} from '@/routes/school/library-management/libraries/members';
import { show as libraryShow, index as librariesIndex } from '@/routes/school/library-management/libraries';
import type { BreadcrumbItem } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Eye, Loader2, Plus } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

interface LibraryRef { id: number; uuid: string; name: string; }
interface LibraryMember {
    uuid: string;
    member_type: string;
    membership_number: string;
    membership_expiry_date: string | null;
    status: string;
    user: { name: string; email: string } | null;
    library?: { name: string } | null;
}
interface EnumOption { value: string; label: string; variant?: string; }

const props = defineProps<{
    members: { data: LibraryMember[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    memberTypes: EnumOption[];
    statuses: EnumOption[];
    filters: { search?: string; member_type?: string; status?: string; library?: string };
    library?: LibraryRef;
    libraries?: LibraryRef[];
}>();

const breadcrumbs = computed<BreadcrumbItem[]>(() => {
    const base: BreadcrumbItem[] = [{ title: 'Library Management', href: librariesIndex.url() }];
    if (props.library) {
        base.push({ title: props.library.name, href: libraryShow.url({ library: props.library.uuid }) });
        base.push({ title: 'Members', href: '#' });
    } else {
        base.push({ title: 'Members', href: '#' });
    }
    return base;
});

const filters = reactive({
    search: props.filters.search ?? '',
    member_type: props.filters.member_type ?? 'all',
    status: props.filters.status ?? 'all',
    library: props.filters.library ?? 'all',
});
const dialogOpen = ref(false);
const form = useForm({ user_id: null as number | null, member_type: 'student', membership_expiry_date: '' });

const baseUrl = computed(() =>
    props.library
        ? libraryMembersIndex.url({ library: props.library.uuid })
        : membersIndex.url()
);

function openCreate() { form.reset(); form.user_id = null; form.member_type = 'student'; dialogOpen.value = true; }

function submit() {
    form.post(baseUrl.value, { onSuccess: () => { dialogOpen.value = false; form.reset(); } });
}

let searchTimer: ReturnType<typeof setTimeout>;
function search() { clearTimeout(searchTimer); searchTimer = setTimeout(applyFilters, 400); }

function applyFilters() {
    router.get(baseUrl.value, {
        search: filters.search || undefined,
        member_type: filters.member_type !== 'all' ? filters.member_type : undefined,
        status: filters.status !== 'all' ? filters.status : undefined,
        library: (!props.library && filters.library !== 'all') ? filters.library : undefined,
    }, { preserveState: true, replace: true });
}

function goToPage(page: number) {
    router.get(baseUrl.value, {
        search: filters.search || undefined,
        member_type: filters.member_type !== 'all' ? filters.member_type : undefined,
        status: filters.status !== 'all' ? filters.status : undefined,
        library: (!props.library && filters.library !== 'all') ? filters.library : undefined,
        page,
    }, { preserveState: true });
}

function statusVariant(s: string) { return props.statuses.find(x => x.value === s)?.variant ?? 'outline'; }
function statusLabel(s: string) { return props.statuses.find(x => x.value === s)?.label ?? s; }
function formatDate(d: string) { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); }
</script>
