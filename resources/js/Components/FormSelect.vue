<script setup>
defineProps({
    modelValue: [String, Number],
    label: String,
    error: String,
    help: String,
    placeholder: String,
    disabled: Boolean,
    required: Boolean,
    options: {
        type: Array,
        default: () => [],
    },
    optionValue: {
        type: String,
        default: 'value',
    },
    optionLabel: {
        type: String,
        default: 'label',
    },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <div>
        <label v-if="label" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            {{ label }}
            <span v-if="required" class="text-red-500">*</span>
        </label>
        <select
            :value="modelValue"
            @change="emit('update:modelValue', $event.target.value)"
            :disabled="disabled"
            :required="required"
            class="block min-h-11 w-full rounded-lg border px-3 py-2 text-base shadow-sm transition-colors sm:text-sm
                disabled:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-60
                dark:disabled:bg-gray-800
                focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500
                dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600
                border-gray-300 text-gray-900"
            :class="error ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : ''"
        >
            <option value="" disabled>{{ placeholder || 'Pilih...' }}</option>
            <option
                v-for="opt in options"
                :key="opt[optionValue]"
                :value="opt[optionValue]"
            >
                {{ opt[optionLabel] }}
            </option>
        </select>
        <p v-if="error" role="alert" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ error }}</p>
        <p v-if="help && !error" class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ help }}</p>
    </div>
</template>
