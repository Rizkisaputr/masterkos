<script setup>
import { Search, ArrowUpDown, ArrowUp, ArrowDown, Download } from "@lucide/vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";

const props = defineProps({
    title: String,
    description: String,
    searchPlaceholder: {
        type: String,
        default: "Cari...",
    },
    searchValue: String,
    showSearch: {
        type: Boolean,
        default: true,
    },
    showExport: {
        type: Boolean,
        default: false,
    },
    sortField: String,
    sortDirection: String,
    columns: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    meta: Object,
    loading: Boolean,
    emptyTitle: {
        type: String,
        default: "Tidak ada data",
    },
    emptyDescription: {
        type: String,
        default: "Belum ada data yang tersedia.",
    },
    bulkActions: {
        type: Boolean,
        default: false,
    },
    selectable: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits([
    "update:searchValue",
    "sort",
    "pageChange",
    "export",
    "select",
    "selectAll",
]);

function handleSort(field) {
    if (field.sortable === false) return;
    emit("sort", field.key);
}

function getSortIcon(key) {
    if (props.sortField !== key) return ArrowUpDown;
    return props.sortDirection === "asc" ? ArrowUp : ArrowDown;
}
</script>

<template>
    <div class="space-y-4">
        <!-- Header -->
        <div
            v-if="title || $slots.header"
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h2
                    v-if="title"
                    class="text-lg font-semibold text-gray-900 dark:text-white"
                >
                    {{ title }}
                </h2>
                <p
                    v-if="description"
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    {{ description }}
                </p>
            </div>
            <div class="flex min-w-0 flex-wrap items-center gap-2">
                <slot name="header" />
            </div>
        </div>

        <!-- Search & Actions -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-2">
                <div v-if="showSearch" class="relative min-w-0 flex-1 sm:flex-none">
                    <Search
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                    />
                    <input
                        :value="searchValue"
                        @input="
                            $emit('update:searchValue', $event.target.value)
                        "
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="block min-h-11 w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-3 text-base text-gray-900 placeholder-gray-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100"
                    />
                </div>
                <slot name="filters" />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-if="showExport"
                    @click="$emit('export')"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600"
                >
                    <Download class="h-4 w-4" />
                    Export
                </button>
                <slot name="toolbarActions" />
            </div>
        </div>

        <!-- Table -->
        <div
            class="mobile-table-scroll overflow-x-auto overscroll-x-contain rounded-xl border border-gray-200 bg-white shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-gray-700 dark:bg-gray-800"
            tabindex="0"
            role="region"
            aria-label="Tabel data, geser horizontal untuk melihat kolom lainnya"
        >
            <table
                class="min-w-[42rem] divide-y divide-gray-200 dark:divide-gray-700 sm:min-w-full"
            >
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th v-if="selectable" class="px-4 py-3 text-left">
                            <input
                                type="checkbox"
                                class="rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500"
                                @change="
                                    $emit('selectAll', $event.target.checked)
                                "
                            />
                        </th>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            :class="[
                                col.sortable !== false
                                    ? 'cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700'
                                    : '',
                                'px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400',
                            ]"
                            @click="handleSort(col)"
                        >
                            <div class="flex items-center gap-1">
                                {{ col.label }}
                                <component
                                    v-if="col.sortable !== false"
                                    :is="getSortIcon(col.key)"
                                    class="h-3.5 w-3.5"
                                />
                            </div>
                        </th>
                        <th
                            v-if="$slots.actions"
                            class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400"
                        >
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <!-- Loading state -->
                    <tr v-if="loading">
                        <td
                            :colspan="
                                columns.length +
                                (selectable ? 1 : 0) +
                                ($slots.actions ? 1 : 0)
                            "
                            class="px-4 py-12"
                        >
                            <div class="flex items-center justify-center">
                                <span class="sr-only" role="status">Memuat data...</span>
                                <svg
                                    class="h-8 w-8 animate-spin text-primary-600"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    />
                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                                    />
                                </svg>
                            </div>
                        </td>
                    </tr>

                    <!-- Empty state -->
                    <tr v-else-if="rows.length === 0">
                        <td
                            :colspan="
                                columns.length +
                                (selectable ? 1 : 0) +
                                ($slots.actions ? 1 : 0)
                            "
                            class="px-4 py-12"
                        >
                            <EmptyState
                                :title="emptyTitle"
                                :description="emptyDescription"
                            >
                                <template #action>
                                    <slot name="emptyAction" />
                                </template>
                            </EmptyState>
                        </td>
                    </tr>

                    <!-- Data rows -->
                    <template
                        v-for="(row, rowIdx) in rows.filter(Boolean)"
                        :key="row?.id || rowIdx"
                    >
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                            <td v-if="selectable" class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    class="rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500"
                                />
                            </td>
                            <td
                                v-for="col in columns"
                                :key="col.key"
                                class="whitespace-nowrap px-4 py-3 text-sm text-gray-700 dark:text-gray-300"
                            >
                                <slot
                                    :name="`cell-${col.key}`"
                                    :row="row"
                                    :value="row?.[col.key]"
                                >
                                    {{ row?.[col.key] }}
                                </slot>
                            </td>
                            <td
                                v-if="$slots.actions"
                                class="whitespace-nowrap px-4 py-3 text-right text-sm"
                            >
                                <slot name="actions" :row="row" />
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <Pagination
            v-if="meta"
            :meta="meta"
            @page-change="$emit('pageChange', $event)"
        />
    </div>
</template>
