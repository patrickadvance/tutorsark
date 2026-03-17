import { h } from 'vue'
import type { ColumnDef } from '@tanstack/vue-table'
import { ArrowUpDown, Trash2, Calendar, Shield } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { type AuthorizedClient } from '@/types/authorized-client'

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    })
}

const revokeAccess = (clientId: string, clientName: string) => {
    document.dispatchEvent(
        new CustomEvent('revoke-client', { detail: { clientId, clientName } }),
    )
}

export const columns: ColumnDef<AuthorizedClient>[] = [
    {
        id: 'client_name',
        accessorKey: 'client_name',
        header: ({ column }) => {
            return h(Button, {
                variant: 'ghost',
                onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
            }, () => ['Application', h(ArrowUpDown, { class: 'ml-2 h-4 w-4' })])
        },
        cell: ({ row }) => {
            const client = row.original
            return h('div', { class: 'flex flex-col' }, [
                h('div', { class: 'flex items-center gap-2' }, [
                    client.client_first_party
                        ? h(Shield, { class: 'h-4 w-4 text-blue-500' })
                        : null,
                    h('span', { class: 'font-medium' }, client.client_name),
                    client.client_first_party
                        ? h(Badge, { variant: 'secondary', class: 'text-xs' }, () => 'First-party')
                        : null,
                ]),
                h('div', { class: 'flex items-center gap-4 text-xs text-muted-foreground mt-1' }, [
                    h('span', { class: 'flex items-center gap-1' }, [
                        h(Calendar, { class: 'h-3 w-3' }),
                        `Authorized ${formatDate(client.created_at)}`,
                    ]),
                ]),
            ])
        },
        enableHiding: false,
    },
    {
        id: 'scopes',
        accessorKey: 'scopes',
        header: 'Permissions',
        cell: ({ row }) => {
            const scopes = row.original.scopes
            return h(
                'div',
                { class: 'flex flex-wrap gap-1 max-w-md' },
                scopes.length > 0
                    ? scopes.map((scope) =>
                          h(Badge, { key: scope, variant: 'outline', class: 'text-xs' }, () => scope),
                      )
                    : [h(Badge, { variant: 'secondary', class: 'text-xs text-muted-foreground' }, () => 'Full access')],
            )
        },
    },
    {
        id: 'expires_at',
        accessorKey: 'expires_at',
        header: ({ column }) => {
            return h(Button, {
                variant: 'ghost',
                onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
            }, () => ['Expires', h(ArrowUpDown, { class: 'ml-2 h-4 w-4' })])
        },
        cell: ({ row }) => {
            return h('span', { class: 'text-sm' }, formatDate(row.original.expires_at))
        },
    },
    {
        id: 'actions',
        enableHiding: false,
        cell: ({ row }) => {
            const client = row.original
            return h('div', { class: 'flex items-center justify-end' }, [
                h(
                    Button,
                    {
                        variant: 'ghost',
                        size: 'sm',
                        class: 'text-muted-foreground hover:text-destructive',
                        onClick: () => revokeAccess(client.client_id, client.client_name),
                    },
                    () => [h(Trash2, { class: 'mr-2 h-4 w-4' }), 'Revoke'],
                ),
            ])
        },
    },
]
