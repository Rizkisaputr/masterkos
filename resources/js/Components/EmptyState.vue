<script setup>
import { Inbox } from '@lucide/vue';

defineProps({
    title: {
        type: String,
        default: 'Tidak ada data',
    },
    description: {
        type: String,
        default: 'Belum ada data yang tersedia.',
    },
    actionText: String,
});
</script>

<template>
    <div class="flex flex-col items-center justify-center py-8 text-center">
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700">
            <Inbox class="h-8 w-8 text-gray-400 dark:text-gray-500" />
        </div>
        <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">{{ title }}</h3>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ description }}</p>
        <div v-if="$slots.action || actionText" class="mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
