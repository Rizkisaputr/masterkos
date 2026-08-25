<script setup>
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    Menu,
    Sun,
    Moon,
    LogOut,
    User,
    Settings,
} from '@lucide/vue';
import Dropdown from '@/Components/Dropdown.vue';
import NotificationBell from '@/Components/NotificationBell.vue';

const props = defineProps({
    user: Object,
});

const emit = defineEmits(['toggle-sidebar']);

const darkMode = ref(localStorage.getItem('darkMode') === 'true');

function toggleDarkMode() {
    darkMode.value = !darkMode.value;
    localStorage.setItem('darkMode', darkMode.value);
    if (darkMode.value) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
}

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 sm:px-6 lg:px-8">
        <!-- Mobile hamburger -->
        <button
            @click="$emit('toggle-sidebar')"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 lg:hidden dark:text-gray-300 dark:hover:bg-gray-700"
            aria-label="Buka menu navigasi"
        >
            <Menu class="h-6 w-6" />
        </button>

        <!-- Breadcrumb -->
        <div class="min-w-0 flex-1">
            <nav class="flex min-w-0 items-center space-x-2 overflow-hidden text-sm text-gray-500 dark:text-gray-400" aria-label="Breadcrumb">
                <Link :href="route('dashboard')" class="hover:text-gray-700 dark:hover:text-gray-200">Beranda</Link>
                <span v-if="$page.props?.breadcrumbs">
                    <template v-for="(crumb, i) in $page.props.breadcrumbs" :key="i">
                        <span class="mx-1">/</span>
                        <Link
                            v-if="crumb.url"
                            :href="crumb.url"
                            class="hover:text-gray-700 dark:hover:text-gray-200"
                        >
                            {{ crumb.label }}
                        </Link>
                        <span v-else class="text-gray-900 dark:text-white font-medium">{{ crumb.label }}</span>
                    </template>
                </span>
            </nav>
        </div>

        <!-- Right actions -->
        <div class="flex items-center gap-2">
            <!-- Dark mode toggle -->
            <button
                @click="toggleDarkMode"
                class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700"
                :title="darkMode ? 'Mode Terang' : 'Mode Gelap'"
            >
                <Sun v-if="darkMode" class="h-5 w-5" />
                <Moon v-else class="h-5 w-5" />
            </button>

            <!-- Notifications -->
            <NotificationBell />

            <!-- User dropdown -->
            <Dropdown align="right" width="48">
                <template #trigger>
                    <button class="flex items-center space-x-2 rounded-lg p-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                        <div class="h-7 w-7 rounded-full bg-primary-600 flex items-center justify-center text-white text-xs font-bold">
                            {{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                        </div>
                        <span class="hidden sm:block">{{ user?.name }}</span>
                    </button>
                </template>

                <template #content>
                    <div class="px-4 py-2 border-b border-gray-100 dark:border-gray-700">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ user?.name }}</p>
                        <p class="text-xs text-gray-500">{{ user?.email }}</p>
                    </div>

                    <Link :href="route('profile.edit')" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700">
                        <User class="mr-2 h-4 w-4" />
                        Profile
                    </Link>

                    <button
                        @click="logout"
                        class="flex w-full items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700"
                    >
                        <LogOut class="mr-2 h-4 w-4" />
                        Keluar
                    </button>
                </template>
            </Dropdown>
        </div>
    </header>
</template>
