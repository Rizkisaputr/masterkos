<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({ links: { type: Array, default: () => [] } });
</script>
<template>
    <nav v-if="links.length > 3" class="flex flex-wrap justify-center gap-2 pt-4" aria-label="Navigasi halaman">
        <template v-for="link in links" :key="link.label">
            <Link v-if="link.url" :href="link.url" preserve-scroll :class="link.active ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700 dark:bg-gray-900 dark:text-gray-200'" class="rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-700" v-html="link.label" />
            <span v-else class="rounded-lg px-3 py-2 text-sm text-gray-400" v-html="link.label" />
        </template>
    </nav>
</template>
