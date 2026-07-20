<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, ChevronRight } from '@lucide/vue';

const page = usePage();
const open = ref(false);
const interval = ref(null);

const notifications = computed(() => page.props.notifications?.latest || []);
const unreadCount = computed(() => page.props.notifications?.unread_count || 0);

function toggle() { open.value = !open.value; }
function close() { open.value = false; }

function markAsRead(id) {
    router.post(route('notifications.mark-as-read', id), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { reloadNotifications(); },
    });
}

function markAllAsRead() {
    router.post(route('notifications.mark-all-as-read'), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { reloadNotifications(); },
    });
    close();
}

function reloadNotifications() {
    router.reload({ only: ['notifications'], preserveScroll: true, preserveState: true });
}

function isUnread(n) { return !n.read_at; }

function getIcon(type) {
    if (type === 'BillReminderNotification') return '💰';
    if (type === 'PaymentConfirmedNotification') return '✅';
    if (type === 'ContractExpiryNotification') return '📋';
    if (type === 'MaintenanceStatusNotification') return '🔧';
    return '🔔';
}

onMounted(() => {
    interval.value = setInterval(() => { reloadNotifications(); }, 30000);
});

onUnmounted(() => {
    if (interval.value) clearInterval(interval.value);
});
</script>

<template>
    <div class="relative">
        <button @click="toggle" class="relative rounded-lg p-2 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700 transition-colors">
            <Bell class="h-5 w-5" />
            <span v-if="unreadCount > 0" class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white leading-none">
                {{ unreadCount > 99 ? '99+' : unreadCount }}
            </span>
        </button>

        <div v-show="open" class="fixed inset-0 z-40" @click="close" />

        <Transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0 scale-95" enter-to-class="opacity-100 scale-100" leave-active-class="transition ease-in duration-75" leave-from-class="opacity-100 scale-100" leave-to-class="opacity-0 scale-95">
            <div v-show="open" class="absolute right-0 z-50 mt-2 w-80 sm:w-96 rounded-lg bg-white dark:bg-gray-800 shadow-lg ring-1 ring-black/5" @click.stop>
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Notifikasi</h3>
                    <button v-if="unreadCount > 0" @click="markAllAsRead" class="text-xs text-primary-600 hover:text-primary-700 dark:text-primary-400 flex items-center space-x-1">
                        <CheckCheck class="h-3.5 w-3.5" />
                        <span>Tandai Dibaca</span>
                    </button>
                </div>

                <div class="max-h-96 overflow-y-auto">
                    <div v-if="notifications.length === 0" class="px-4 py-8 text-center">
                        <Bell class="h-8 w-8 mx-auto text-gray-300 dark:text-gray-600 mb-2" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada notifikasi</p>
                    </div>
                    <div v-else>
                        <div v-for="n in notifications" :key="n.id" @click="markAsRead(n.id)"
                            class="flex items-start space-x-3 px-4 py-3 cursor-pointer transition-colors"
                            :class="isUnread(n) ? 'bg-primary-50/50 dark:bg-primary-900/20 hover:bg-gray-50 dark:hover:bg-gray-700' : 'hover:bg-gray-50 dark:hover:bg-gray-700'">
                            <span class="mt-0.5 text-lg flex-shrink-0">{{ getIcon(n.type) }}</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ n.data?.title }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2">{{ n.data?.message }}</p>
                                <p class="text-[10px] text-gray-400 dark:text-gray-500 mt-1">{{ n.created_at }}</p>
                            </div>
                            <span v-if="isUnread(n)" class="h-2 w-2 rounded-full bg-primary-500 flex-shrink-0 mt-1.5" />
                        </div>
                    </div>
                </div>

                <Link :href="route('notifications.index')" @click="close"
                    class="flex items-center justify-center space-x-1 px-4 py-3 border-t border-gray-100 dark:border-gray-700 text-sm text-primary-600 hover:text-primary-700 dark:text-primary-400 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-b-lg">
                    <span>Lihat Semua Notifikasi</span>
                    <ChevronRight class="h-4 w-4" />
                </Link>
            </div>
        </Transition>
    </div>
</template>
