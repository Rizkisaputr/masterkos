<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCheck, Bell, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Pagination from '@/Components/Pagination.vue';
import Badge from '@/Components/Badge.vue';
import { formatDateTime } from '@/Utils/date';

const props = defineProps({ notifications: Object });

const meta = computed(() => { if (!props.notifications?.data) return null; const { data: _, ...rest } = props.notifications; return rest; });
const rows = computed(() => (props.notifications?.data || []).map(n => ({
    id: n.id,
    type: classBasename(n.type),
    data: n.data,
    read_at: n.read_at,
    created_at: formatDateTime(n.created_at),
    is_read: !!n.read_at,
})));

function classBasename(name) {
    const parts = name.split('\\');
    return parts[parts.length - 1];
}

function markAsRead(id) {
    router.post(route('notifications.mark-as-read', id), {}, {
        preserveScroll: true, preserveState: true,
    });
}

function markAllAsRead() {
    router.post(route('notifications.mark-all-as-read'), {}, {
        preserveScroll: true, preserveState: true,
    });
}

function goToUrl(url) {
    if (url) window.location.href = url;
}

function getIcon(type) {
    if (type === 'BillReminderNotification') return { icon: '💰', label: 'Tagihan' };
    if (type === 'PaymentConfirmedNotification') return { icon: '✅', label: 'Pembayaran' };
    if (type === 'ContractExpiryNotification') return { icon: '📋', label: 'Kontrak' };
    if (type === 'MaintenanceStatusNotification') return { icon: '🔧', label: 'Perawatan' };
    return { icon: '🔔', label: 'Notifikasi' };
}

function handlePageChange(page) {
    router.get(route('notifications.index'), { page }, { preserveState: true, replace: true });
}
</script>

<template>
    <DashboardLayout title="Notifikasi">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Notifikasi</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Semua notifikasi sistem</p>
                </div>
                <div class="flex items-center space-x-2">
                    <button v-if="rows.length > 0" @click="markAllAsRead" class="btn-secondary inline-flex items-center space-x-1">
                        <CheckCheck class="h-4 w-4" />
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </div>
            </div>

            <Card>
                <div v-if="rows.length === 0" class="py-12 text-center">
                    <Bell class="h-12 w-12 mx-auto text-gray-300 dark:text-gray-600 mb-3" />
                    <p class="text-gray-500 dark:text-gray-400">Tidak ada notifikasi</p>
                </div>
                <div v-else class="divide-y divide-gray-100 dark:divide-gray-700">
                    <div v-for="n in rows" :key="n.id"
                        class="flex items-start space-x-4 px-6 py-4 cursor-pointer transition-colors"
                        :class="[n.is_read ? 'hover:bg-gray-50 dark:hover:bg-gray-700' : 'bg-primary-50/30 dark:bg-primary-900/10 hover:bg-primary-50 dark:hover:bg-primary-900/20']"
                        @click="n.data?.url ? goToUrl(n.data.url) : markAsRead(n.id)">
                        <span class="text-2xl flex-shrink-0">{{ getIcon(n.type).icon }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ getIcon(n.type).label }}</span>
                                <span class="text-xs text-gray-400 dark:text-gray-500">{{ n.created_at }}</span>
                            </div>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ n.data?.title }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-0.5">{{ n.data?.message }}</p>
                        </div>
                        <div class="flex items-center space-x-2 flex-shrink-0">
                            <span v-if="!n.is_read" class="h-2.5 w-2.5 rounded-full bg-primary-500" />
                            <button @click.stop="markAsRead(n.id)" v-if="!n.is_read" class="text-xs text-primary-600 hover:text-primary-700 dark:text-primary-400 whitespace-nowrap">
                                Tandai Dibaca
                            </button>
                        </div>
                    </div>
                </div>
                <div v-if="meta" class="border-t border-gray-100 dark:border-gray-700 px-6 py-4">
                    <Pagination :meta="meta" @page-change="handlePageChange" />
                </div>
            </Card>
        </div>
    </DashboardLayout>
</template>
