<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: [String, Number],
    label: String,
    error: String,
    help: String,
    placeholder: String,
    disabled: Boolean,
    required: Boolean,
});

const emit = defineEmits(['update:modelValue']);

const formattedValue = computed(() => {
    if (props.modelValue === null || props.modelValue === undefined || props.modelValue === '') {
        return '';
    }

    const numericValue = Number(props.modelValue);

    return Number.isFinite(numericValue)
        ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(numericValue)
        : '';
});

function updateValue(event) {
    const digits = event.target.value.replace(/\D/g, '');
    emit('update:modelValue', digits === '' ? '' : Number(digits));
}
</script>

<template>
    <div>
        <label v-if="label" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>
        <input
            :value="formattedValue"
            type="text"
            inputmode="numeric"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            class="block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base text-gray-900 shadow-sm transition-colors placeholder-gray-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:opacity-60 sm:text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 dark:placeholder-gray-400 dark:disabled:bg-gray-800"
            :class="error ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : ''"
            @input="updateValue"
        />
        <p v-if="error" role="alert" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ error }}</p>
        <p v-if="help && !error" class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ help }}</p>
    </div>
</template>
