<script setup>
import Modal from '@/Components/Modal.vue';
import { AlertTriangle } from '@lucide/vue';

defineProps({
    show: {
        type: Boolean,
        default: true,
    },
    title: {
        type: String,
        default: 'Konfirmasi',
    },
    message: {
        type: String,
        default: 'Apakah Anda yakin ingin melanjutkan?',
    },
    confirmText: {
        type: String,
        default: 'Ya, Hapus',
    },
    cancelText: {
        type: String,
        default: 'Batal',
    },
    variant: {
        type: String,
        default: 'danger',
        validator: (v) => ['danger', 'warning', 'info'].includes(v),
    },
    loading: Boolean,
});

const emit = defineEmits(['confirm', 'cancel']);

const buttonClasses = {
    danger: 'bg-red-600 hover:bg-red-700 focus:ring-red-500 text-white',
    warning: 'bg-yellow-600 hover:bg-yellow-700 focus:ring-yellow-500 text-white',
    info: 'bg-primary-600 hover:bg-primary-700 focus:ring-primary-500 text-white',
};
</script>

<template>
    <Modal :show="show" title="" size="sm" @close="$emit('cancel')">
        <div class="text-center">
            <div
                class="mx-auto flex h-12 w-12 items-center justify-center rounded-full"
                :class="variant === 'danger' ? 'bg-red-100 dark:bg-red-900/50' : variant === 'warning' ? 'bg-yellow-100 dark:bg-yellow-900/50' : 'bg-blue-100 dark:bg-blue-900/50'"
            >
                <AlertTriangle
                    class="h-6 w-6"
                    :class="variant === 'danger' ? 'text-red-600' : variant === 'warning' ? 'text-yellow-600' : 'text-blue-600'"
                />
            </div>
            <h3 class="mt-3 text-lg font-semibold text-gray-900 dark:text-white">{{ title }}</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ message }}</p>
        </div>

        <template #footer>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    @click="$emit('cancel')"
                    class="min-h-11 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 sm:w-auto dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600"
                    :disabled="loading"
                >
                    {{ cancelText }}
                </button>
                <button
                    @click="$emit('confirm')"
                    :class="buttonClasses[variant] || buttonClasses.danger"
                    class="min-h-11 rounded-lg px-4 py-2 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                    :disabled="loading"
                >
                    {{ loading ? 'Memproses...' : confirmText }}
                </button>
            </div>
        </template>
    </Modal>
</template>
