<script setup>
defineProps({
    title: String,
    value: [String, Number],
    subtitle: String,
    description: String,
    icon: Object,
    trend: {
        type: Number,
        default: null,
    },
    trendLabel: String,
    color: {
        type: String,
        default: "blue",
    },
});

const colorClasses = {
    blue: "bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-300",
    green: "bg-green-50 text-green-600 dark:bg-green-900/30 dark:text-green-300",
    red: "bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-300",
    yellow: "bg-yellow-50 text-yellow-600 dark:bg-yellow-900/30 dark:text-yellow-300",
    purple: "bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-300",
    orange: "bg-orange-50 text-orange-600 dark:bg-orange-900/30 dark:text-orange-300",
    indigo: "bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300",
};
</script>

<template>
    <div
        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 shadow-sm"
    >
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                    {{ title }}
                </p>
                <p
                    v-if="value !== undefined"
                    class="mt-1 text-2xl font-bold text-gray-900 dark:text-white"
                >
                    {{ value }}
                </p>
                <p
                    v-if="subtitle || description"
                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                >
                    {{ subtitle || description }}
                </p>
                <div v-if="trend !== null" class="mt-2 flex items-center gap-1">
                    <span
                        :class="trend >= 0 ? 'text-green-600' : 'text-red-600'"
                        class="text-sm font-medium"
                    >
                        {{ trend >= 0 ? "+" : "" }}{{ trend }}%
                    </span>
                    <span
                        v-if="trendLabel"
                        class="text-xs text-gray-500 dark:text-gray-400"
                        >{{ trendLabel }}</span
                    >
                </div>
            </div>
            <div
                v-if="icon"
                :class="colorClasses[color] || colorClasses.blue"
                class="flex h-12 w-12 items-center justify-center rounded-lg"
            >
                <component :is="icon" class="h-6 w-6" />
            </div>
        </div>
        <div v-if="$slots.default" class="mt-4">
            <slot />
        </div>
    </div>
</template>
