import { h } from 'vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { ArrowUpDown, Trash2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { type PersonalAccessToken } from '@/types/personal-access-token';

const formatDate = (dateString: string | null) => {
    if (!dateString) {
        return 'Never';
    }

    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

export const columns: ColumnDef<PersonalAccessToken>[] = [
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
            const token = row.original;
            return h('div', { class: 'flex flex-col justify-center' }, [h('div', { class: 'font-medium' }, token.name)]);
        },
        enableHiding: false,
    },
    {
        id: 'scopes',
        accessorKey: 'scopes',
        header: 'Scopes',
        cell: ({ row }) => {
            const scopes = row.original.scopes;
            return h(
                'div',
                { class: 'flex flex-wrap gap-1 max-w-md' },
                scopes.length > 0
                    ? scopes.map((scope) =>
                          h(
                              Badge,
                              {
                                  key: scope,
                                  variant: 'secondary',
                                  class: 'text-xs',
                              },
                              () => scope,
                          ),
                      )
                    : [
                          h(
                              Badge,
                              {
                                  variant: 'outline',
                                  class: 'text-xs text-muted-foreground',
                              },
                              () => 'No specific scopes',
                          ),
                      ],
            );
        },
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: ({ column }) => {
            return h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => ['Created', h(ArrowUpDown, { class: 'ml-2 h-4 w-4' })],
            );
        },
        cell: ({ row }) => {
            return h('span', { class: 'text-sm' }, formatDate(row.original.created_at));
        },
    },
    {
        id: 'expires_at',
        accessorKey: 'expires_at',
        header: ({ column }) => {
            return h(
                Button,
                {
                    variant: 'ghost',
                    onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
                },
                () => ['Expires', h(ArrowUpDown, { class: 'ml-2 h-4 w-4' })],
            );
        },
        cell: ({ row }) => {
            return h('span', { class: 'text-sm' }, formatDate(row.original.expires_at));
        },
    },
    {
        id: 'actions',
        enableHiding: false,
        cell: ({ row }) => {
            const token = row.original;
            return h('div', { class: 'flex items-center justify-end' }, [
                h(
                    Button,
                    {
                        variant: 'ghost',
                        size: 'icon',
                        class: 'h-8 w-8 text-muted-foreground hover:text-destructive',
                        title: 'Delete token',
                        onClick: () =>
                            document.dispatchEvent(
                                new CustomEvent('delete-token', { detail: { tokenId: token.id } }),
                            ),
                    },
                    () => h(Trash2, { class: 'h-4 w-4' }),
                ),
            ]);
        },
    },
];
