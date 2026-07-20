<script setup>
defineProps({
    rows: {
        type: Number,
        default: 1,
    },
});
</script>

<template>
    <div class="animate-pulse space-y-3">
        <div v-for="r in rows" :key="r" class="flex gap-4">
            <div class="h-4 flex-1 rounded bg-gray-200 dark:bg-gray-700" />
            <div class="h-4 w-20 rounded bg-gray-200 dark:bg-gray-700" />
            <div class="h-4 w-32 rounded bg-gray-200 dark:bg-gray-700" />
        </div>
    </div>
</template>
