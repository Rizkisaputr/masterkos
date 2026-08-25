<script setup>
import { onBeforeUnmount, watch } from 'vue';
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

function handleKeydown(event) {
    if (event.key === 'Escape' && props.show) emit('close');
}

watch(() => props.show, (show) => {
    document.body.classList.toggle('overflow-hidden', show);
    show ? window.addEventListener('keydown', handleKeydown) : window.removeEventListener('keydown', handleKeydown);
}, { immediate: true });

onBeforeUnmount(() => {
    document.body.classList.remove('overflow-hidden');
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <teleport to="body">
        <transition leave-active-class="duration-200">
            <div
                v-show="show"
                class="fixed inset-0 z-[60] overflow-y-auto"
            >
                <div class="flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
                    <!-- Overlay -->
                    <div
                        class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity dark:bg-gray-900 dark:bg-opacity-80"
                        @click="$emit('close')"
                    />

                    <!-- Modal content -->
                    <div
                        :class="[
                            sizeClasses[size] || sizeClasses.md,
                            'relative z-10 flex max-h-[calc(100dvh-env(safe-area-inset-top)-env(safe-area-inset-bottom))] w-full transform flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl transition-all sm:max-h-[calc(100dvh-2rem)] sm:rounded-xl dark:bg-gray-800',
                        ]"
                        role="dialog"
                        aria-modal="true"
                        :aria-label="title || 'Dialog'"
                    >
                        <!-- Header -->
                        <div v-if="title" class="flex shrink-0 items-center justify-between border-b border-gray-200 px-4 py-3 sm:px-6 sm:py-4 dark:border-gray-700">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ title }}
                            </h3>
                            <button
                                @click="$emit('close')"
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-gray-700"
                                aria-label="Tutup dialog"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="min-h-0 overflow-y-auto overscroll-contain px-4 py-4 sm:px-6">
                            <slot />
                        </div>

                        <!-- Footer -->
                        <div v-if="$slots.footer" class="shrink-0 border-t border-gray-200 bg-white px-4 py-3 pb-[calc(.75rem+env(safe-area-inset-bottom))] sm:px-6 sm:py-4 dark:border-gray-700 dark:bg-gray-800">
                            <slot name="footer" />
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </teleport>
</template>
