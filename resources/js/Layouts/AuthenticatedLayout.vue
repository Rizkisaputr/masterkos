<script setup>
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar.vue';
import Header from '@/Components/Header.vue';
import Toast from '@/Components/Toast.vue';
import Modal from '@/Components/Modal.vue';

const page = usePage();
const sidebarOpen = ref(false);

const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash || {});

function closeSidebar() {
    sidebarOpen.value = false;
}
</script>

<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900">
        <!-- Mobile overlay -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-gray-600 bg-opacity-75 lg:hidden"
            @click="closeSidebar"
        />

        <!-- Sidebar -->
        <Sidebar
            :open="sidebarOpen"
            :user="user"
            @close="closeSidebar"
        />

        <!-- Main Content -->
        <div class="flex flex-1 flex-col lg:pl-72">
            <!-- Header -->
            <Header
                :user="user"
                @toggle-sidebar="sidebarOpen = !sidebarOpen"
            />

            <!-- Page Content -->
            <main class="flex-1 pb-8">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-6">
                    <slot />
                </div>
            </main>

            <!-- Footer -->
            <footer class="border-t border-gray-200 dark:border-gray-700 py-4">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p class="text-center text-sm text-gray-500 dark:text-gray-400">
                        &copy; {{ new Date().getFullYear() }} KosManager. All rights reserved.
                    </p>
                </div>
            </footer>
        </div>

        <!-- Toast Notifications -->
        <Toast />
    </div>
</template>
