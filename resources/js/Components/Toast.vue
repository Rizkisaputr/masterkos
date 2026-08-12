<script setup>
import { ref, watch, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle, AlertCircle, XCircle, Info, X } from '@lucide/vue';

const page = usePage();
const toasts = ref([]);
let toastId = 0;

const flash = computed(() => page.props.flash || {});

watch(flash, (val) => {
    if (val.success) addToast('success', val.success);
    if (val.error) addToast('error', val.error);
    if (val.warning) addToast('warning', val.warning);
    if (val.info) addToast('info', val.info);
}, { deep: true, immediate: true });

function addToast(type, message) {
    const id = ++toastId;
    toasts.value.push({ id, type, message });
    setTimeout(() => removeToast(id), 5000);
}

function removeToast(id) {
    toasts.value = toasts.value.filter((t) => t.id !== id);
}

const icons = {
    success: CheckCircle,
    error: XCircle,
    warning: AlertCircle,
    info: Info,
};

const colors = {
    success: 'bg-green-50 dark:bg-green-900/50 border-green-200 dark:border-green-800 text-green-800 dark:text-green-200',
    error: 'bg-red-50 dark:bg-red-900/50 border-red-200 dark:border-red-800 text-red-800 dark:text-red-200',
    warning: 'bg-yellow-50 dark:bg-yellow-900/50 border-yellow-200 dark:border-yellow-800 text-yellow-800 dark:text-yellow-200',
    info: 'bg-blue-50 dark:bg-blue-900/50 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200',
};
</script>

<template>
    <div class="fixed bottom-4 right-4 z-[100] space-y-2">
        <transition-group name="toast">
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :class="colors[toast.type] || colors.info"
                class="flex items-center gap-3 rounded-lg border px-4 py-3 shadow-lg max-w-sm"
            >
                <component :is="icons[toast.type] || icons.info" class="h-5 w-5 flex-shrink-0" />
                <p class="text-sm flex-1">{{ toast.message }}</p>
                <button @click="removeToast(toast.id)" class="flex-shrink-0 hover:opacity-70">
                    <X class="h-4 w-4" />
                </button>
            </div>
        </transition-group>
    </div>
</template>

<style scoped>
.toast-enter-active {
    transition: all 0.3s ease;
}
.toast-leave-active {
    transition: all 0.3s ease;
}
.toast-enter-from {
    opacity: 0;
    transform: translateX(100%);
}
.toast-leave-to {
    opacity: 0;
    transform: translateX(100%);
}
</style>
