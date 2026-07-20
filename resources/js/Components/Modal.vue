<script setup>
import { ref, watch } from 'vue';
import { X } from '@lucide/vue';

const props = defineProps({
    show: Boolean,
    title: String,
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md', 'lg', 'xl', '2xl', 'full'].includes(v),
    },
});

const emit = defineEmits(['close']);

const sizeClasses = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-lg',
    lg: 'sm:max-w-xl',
    xl: 'sm:max-w-2xl',
    '2xl': 'sm:max-w-4xl',
    full: 'sm:max-w-full sm:mx-4',
};
</script>

<template>
    <teleport to="body">
        <transition leave-active-class="duration-200">
            <div
                v-show="show"
                class="fixed inset-0 z-[60] overflow-y-auto"
            >
                <div class="flex min-h-full items-center justify-center p-4">
                    <!-- Overlay -->
                    <div
                        class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity dark:bg-gray-900 dark:bg-opacity-80"
                        @click="$emit('close')"
                    />

                    <!-- Modal content -->
                    <div
                        :class="[
                            sizeClasses[size] || sizeClasses.md,
                            'relative z-10 w-full transform overflow-hidden rounded-xl bg-white dark:bg-gray-800 shadow-xl transition-all',
                        ]"
                    >
                        <!-- Header -->
                        <div v-if="title" class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700 px-6 py-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ title }}
                            </h3>
                            <button
                                @click="$emit('close')"
                                class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-500 dark:hover:bg-gray-700"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="px-6 py-4">
                            <slot />
                        </div>

                        <!-- Footer -->
                        <div v-if="$slots.footer" class="border-t border-gray-200 dark:border-gray-700 px-6 py-4">
                            <slot name="footer" />
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </teleport>
</template>
