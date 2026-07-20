<script setup>
const props = defineProps({
    meta: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(["pageChange"]);

function getPageNumbers() {
    if (!props.meta) return [];
    const { current_page, last_page } = props.meta;
    const pages = [];
    const start = Math.max(1, current_page - 2);
    const end = Math.min(last_page, current_page + 2);

    if (start > 1) {
        pages.push(1);
        if (start > 2) pages.push("...");
    }

    for (let i = start; i <= end; i++) {
        pages.push(i);
    }

    if (end < last_page) {
        if (end < last_page - 1) pages.push("...");
        pages.push(last_page);
    }

    return pages;
}
</script>

<template>
    <div
        v-if="meta && meta.last_page > 1"
        class="flex items-center justify-between border-t border-gray-200 dark:border-gray-700 pt-4"
    >
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Menampilkan {{ meta.from || 0 }} - {{ meta.to || 0 }} dari
            {{ meta.total }} data
        </p>
        <nav class="flex items-center gap-1">
            <button
                :disabled="meta.current_page === 1"
                @click="$emit('pageChange', meta.current_page - 1)"
                class="rounded-lg px-3 py-1.5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                &laquo;
            </button>
            <template v-for="page in getPageNumbers()" :key="page">
                <span v-if="page === '...'" class="px-2 text-gray-400"
                    >...</span
                >
                <button
                    v-else
                    @click="$emit('pageChange', page)"
                    :class="
                        page === meta.current_page
                            ? 'bg-primary-600 text-white'
                            : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'
                    "
                    class="rounded-lg px-3 py-1.5 text-sm font-medium"
                >
                    {{ page }}
                </button>
            </template>
            <button
                :disabled="meta.current_page === meta.last_page"
                @click="$emit('pageChange', meta.current_page + 1)"
                class="rounded-lg px-3 py-1.5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                &raquo;
            </button>
        </nav>
    </div>
</template>
