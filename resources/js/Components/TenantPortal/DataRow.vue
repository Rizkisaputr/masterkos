<script setup>
defineProps({ label: String, value: [String, Number] });
</script>
<template>
    <div class="flex flex-col gap-1 border-b border-gray-100 py-3 min-[390px]:flex-row min-[390px]:items-start min-[390px]:justify-between min-[390px]:gap-4 last:border-0 dark:border-gray-800">
        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ label }}</dt>
        <dd class="min-w-0 break-words text-left text-sm font-medium text-gray-900 min-[390px]:text-right dark:text-white"><slot>{{ value || '-' }}</slot></dd>
    </div>
</template>
