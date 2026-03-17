import { h } from 'vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { ArrowUpDown, Copy, Eye } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Link, router } from '@inertiajs/vue3';
import { type OAuthClient } from '@/types/oauth-client';
import { show } from '@/routes/school/settings/developer/oauth-clients';

const copyToClipboard = async (text: string) => {
    if (navigator?.clipboard) {
        await navigator.clipboard.writeText(text);
    }
};

export const columns: ColumnDef<OAuthClient>[] = [
    {
        id: 'name',
        accessorKey: 'name',
        header: ({ column }) => {
            return h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => ['Name', h(ArrowUpDown, { class: 'ml-2 h-4 w-4' })],
            );
        },
        cell: ({ row }) => {
            const client = row.original;
            return h('div', { class: 'flex flex-col' }, [
                h(
                    Link,
                    {
                        href: show.url({ client: String(client.id) }),
                        class: 'font-medium hover:underline',
                    },
                    () => client.name,
                ),
                client.revoked
                    ? h(Badge, { variant: 'destructive', class: 'mt-1 w-fit' }, () => 'Revoked')
                    : h('span', { class: 'text-xs text-muted-foreground' }, `Created ${new Date(client.created_at).toLocaleDateString()}`),
            ]);
        },
        enableHiding: false,
    },
    {
        id: 'client_id',
        accessorKey: 'id',
        header: 'Client ID',
        cell: ({ row }) => {
            const id = row.original.id;
            return h('div', { class: 'flex items-center gap-2' }, [
                h('span', { class: 'font-mono text-sm' }, String(id)),
                h(
                    Button,
                    {
                        variant: 'ghost',
                        size: 'icon',
                        class: 'h-6 w-6 text-muted-foreground hover:text-foreground',
                        onClick: () => copyToClipboard(String(id)),
                        title: 'Copy client ID',
                    },
                    () => h(Copy, { class: 'h-3 w-3' }),
                ),
            ]);
        },
    },
    {
        id: 'type',
        accessorKey: 'confidential',
        header: ({ column }) => {
            return h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => ['Type', h(ArrowUpDown, { class: 'ml-2 h-4 w-4' })],
            );
        },
        cell: ({ row }) => {
            const confidential = row.original.confidential;
            return h(Badge, { variant: confidential ? 'default' : 'secondary' }, () => (confidential ? 'Confidential' : 'Public'));
        },
        filterFn: (row, id, value) => {
            if (value === undefined || value === null) return true;
            return row.original.confidential === value;
        },
    },
    {
        id: 'device_flow',
        accessorKey: 'supports_device_flow',
        header: 'Device Flow',
        cell: ({ row }) => {
            const supportsDeviceFlow = row.original.supports_device_flow;
            return h(Badge, { variant: supportsDeviceFlow ? 'outline' : 'secondary' }, () => (supportsDeviceFlow ? 'Enabled' : 'Disabled'));
        },
    },
    {
        id: 'redirect_uris',
        accessorKey: 'redirect_uris',
        header: 'Redirect URIs',
        cell: ({ row }) => {
            const uris = row.original.redirect_uris;
            return h('span', { class: 'text-sm text-muted-foreground' }, `${uris.length} URI${uris.length !== 1 ? 's' : ''}`);
        },
    },
    {
        id: 'actions',
        enableHiding: false,
        cell: ({ row }) => {
            const client = row.original;
            return h('div', { class: 'flex items-center justify-end' }, [
                h(
                    Button,
                    {
                        variant: 'ghost',
                        size: 'icon',
                        class: 'h-8 w-8 text-muted-foreground hover:text-foreground',
                        title: 'View details',
                        onClick: () => router.visit(show.url({ client: String(client.id) })),
                    },
                    () => h(Eye, { class: 'h-4 w-4' }),
                ),
            ]);
        },
    },
];
