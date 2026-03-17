<script setup lang="ts" generic="TData, TValue">
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuCheckboxItem, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { ColumnDef } from '@tanstack/vue-table';
import {
    FlexRender,
    getCoreRowModel,
    getFilteredRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    useVueTable,
    type ColumnFiltersState,
    type SortingState,
    type VisibilityState,
} from '@tanstack/vue-table';
import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, Settings2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import DropdownMenuLabel from '../ui/dropdown-menu/DropdownMenuLabel.vue';
import DropdownMenuSeparator from '../ui/dropdown-menu/DropdownMenuSeparator.vue';

const props = defineProps<{
    columns: ColumnDef<TData, TValue>[];
    data: TData[];
}>();

const sorting = ref<SortingState>([]);
const columnFilters = ref<ColumnFiltersState>([]);
const columnVisibility = ref<VisibilityState>({});

const valueUpdater = <T,>(updaterOrValue: T | ((old: T) => T), ref: any) => {
    if (typeof updaterOrValue === 'function') {
        ref.value = (updaterOrValue as (old: T) => T)(ref.value);
    } else {
        ref.value = updaterOrValue;
    }
};

const table = useVueTable({
    get data() {
        return props.data;
    },
    get columns() {
        return props.columns;
    },
    getCoreRowModel: getCoreRowModel(),
    getPaginationRowModel: getPaginationRowModel(),
    getSortedRowModel: getSortedRowModel(),
    getFilteredRowModel: getFilteredRowModel(),
    onSortingChange: (updaterOrValue) => valueUpdater(updaterOrValue, sorting),
    onColumnFiltersChange: (updaterOrValue) => valueUpdater(updaterOrValue, columnFilters),
    onColumnVisibilityChange: (updaterOrValue) => valueUpdater(updaterOrValue, columnVisibility),
    enableColumnResizing: false,
    state: {
        get sorting() {
            return sorting.value;
        },
        get columnFilters() {
            return columnFilters.value;
        },
        get columnVisibility() {
            return columnVisibility.value;
        },
    },
});

const getColumnDisplayName = (columnId: string): string => {
    const displayNames: Record<string, string> = {
        client_id: 'Client ID',
        type: 'Client Type',
        device_flow: 'Device Flow',
        redirect_uris: 'Redirect URIs',
    };
    return displayNames[columnId] || columnId.charAt(0).toUpperCase() + columnId.slice(1);
};

const totalRows = computed(() => table.getFilteredRowModel().rows.length);
const currentPage = computed(() => table.getState().pagination.pageIndex + 1);
const totalPages = computed(() => table.getPageCount());
const pageSize = computed(() => table.getState().pagination.pageSize);
const startRow = computed(() => (currentPage.value - 1) * pageSize.value + 1);
const endRow = computed(() => Math.min(currentPage.value * pageSize.value, totalRows.value));
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex flex-1 items-center space-x-2">
                <Input
                    placeholder="Filter applications..."
                    :model-value="table.getColumn('name')?.getFilterValue() as string"
                    @update:model-value="table.getColumn('name')?.setFilterValue($event)"
                    class="max-w-sm"
                />
                <Select
                    :model-value="
                        (() => {
                            const filterValue = table.getColumn('type')?.getFilterValue();
                            if (filterValue === undefined) return 'all';
                            return filterValue === true ? 'confidential' : 'public';
                        })()
                    "
                    @update:model-value="
                        (value) => {
                            if (value === 'all') {
                                table.getColumn('type')?.setFilterValue(undefined);
                            } else {
                                table.getColumn('type')?.setFilterValue(value === 'confidential');
                            }
                        }
                    "
                >
                    <SelectTrigger class="w-[180px]">
                        <SelectValue placeholder="Filter by type" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All types</SelectItem>
                        <SelectItem value="confidential">Confidential</SelectItem>
                        <SelectItem value="public">Public</SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button variant="outline" class="ml-auto">
                        <Settings2 class="mr-2 h-4 w-4" />
                        View
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuLabel class="font-semibold"> Toggle Columns </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuCheckboxItem
                        v-for="column in table.getAllColumns().filter((column) => column.getCanHide())"
                        :key="column.id"
                        class="capitalize"
                        :modelValue="column.getIsVisible()"
                        @update:modelValue="(value: boolean) => column.toggleVisibility(!!value)"
                    >
                        {{ getColumnDisplayName(column.id) }}
                    </DropdownMenuCheckboxItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <div class="rounded-md border">
            <Table>
                <TableHeader>
                    <TableRow v-for="headerGroup in table.getHeaderGroups()" :key="headerGroup.id">
                        <TableHead v-for="header in headerGroup.headers" :key="header.id">
                            <FlexRender v-if="!header.isPlaceholder" :render="header.column.columnDef.header" :props="header.getContext()" />
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="table.getRowModel().rows?.length">
                        <TableRow v-for="row in table.getRowModel().rows" :key="row.id">
                            <TableCell v-for="cell in row.getVisibleCells()" :key="cell.id">
                                <FlexRender :render="cell.column.columnDef.cell" :props="cell.getContext()" />
                            </TableCell>
                        </TableRow>
                    </template>
                    <template v-else>
                        <TableRow>
                            <TableCell :colspan="columns.length" class="h-24 text-center"> No applications found. </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </div>

        <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
            <div class="text-sm text-muted-foreground">
                <template v-if="totalRows > 0"> Showing {{ startRow }} to {{ endRow }} of {{ totalRows }} application(s) </template>
                <template v-else> No applications found </template>
            </div>
            <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:space-y-0 sm:space-x-6">
                <div class="flex items-center space-x-2">
                    <p class="text-sm font-medium">Rows per page</p>
                    <Select :model-value="pageSize.toString()" @update:model-value="(value) => table.setPageSize(Number(value))">
                        <SelectTrigger class="h-8 w-[70px]">
                            <SelectValue :placeholder="pageSize.toString()" />
                        </SelectTrigger>
                        <SelectContent side="top">
                            <SelectItem v-for="size in [10, 20, 30, 40, 50]" :key="size" :value="size.toString()">
                                {{ size }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="text-sm font-medium">Page {{ currentPage }} of {{ Math.max(1, totalPages) }}</div>
                    <div class="flex items-center space-x-2">
                        <Button variant="outline" class="h-8 w-8 p-0" :disabled="!table.getCanPreviousPage()" @click="table.setPageIndex(0)">
                            <span class="sr-only">Go to first page</span>
                            <ChevronsLeft class="h-4 w-4" />
                        </Button>
                        <Button variant="outline" class="h-8 w-8 p-0" :disabled="!table.getCanPreviousPage()" @click="table.previousPage()">
                            <span class="sr-only">Go to previous page</span>
                            <ChevronLeft class="h-4 w-4" />
                        </Button>
                        <Button variant="outline" class="h-8 w-8 p-0" :disabled="!table.getCanNextPage()" @click="table.nextPage()">
                            <span class="sr-only">Go to next page</span>
                            <ChevronRight class="h-4 w-4" />
                        </Button>
                        <Button
                            variant="outline"
                            class="h-8 w-8 p-0"
                            :disabled="!table.getCanNextPage()"
                            @click="table.setPageIndex(table.getPageCount() - 1)"
                        >
                            <span class="sr-only">Go to last page</span>
                            <ChevronsRight class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
