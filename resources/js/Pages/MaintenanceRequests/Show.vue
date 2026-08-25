<script setup>
import { formatDateTime } from '@/Utils/date';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ maintenanceRequest: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('maintenance-requests.destroy', props.maintenanceRequest.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const formatPrice = (val) => val ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';
</script>

<template>
    <DashboardLayout :title="maintenanceRequest.request_number">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ maintenanceRequest.request_number }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Perawatan / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('maintenance-requests.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('maintenance-requests.edit', maintenanceRequest.id)" class="btn-primary inline-flex items-center space-x-1"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Tiket">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">No. Tiket</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.request_number }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Judul</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.title || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Kategori</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.category || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.property?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.room?.name || maintenanceRequest.room?.code || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.tenant?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Prioritas</dt><dd><Badge :type="maintenanceRequest.priority" /></dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt><dd><Badge :type="maintenanceRequest.status" /></dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Dilaporkan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDateTime(maintenanceRequest.reported_at) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Ditugaskan Ke</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.assigned_to_name || maintenanceRequest.assigned_to?.name || '-' }}</dd></div>
                    </dl>
                </Card>
                <Card title="Detail Perbaikan">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Jadwal</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDateTime(maintenanceRequest.scheduled_at) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Mulai</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDateTime(maintenanceRequest.started_at) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Selesai</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDateTime(maintenanceRequest.completed_at) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Estimasi Biaya</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(maintenanceRequest.estimated_cost) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Biaya Aktual</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(maintenanceRequest.actual_cost) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Resolusi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.resolution || '-' }}</dd></div>
                        <div v-if="maintenanceRequest.description"><dt class="text-sm text-gray-500 dark:text-gray-400">Deskripsi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ maintenanceRequest.description }}</dd></div>
                    </dl>
                </Card>
            </div>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Perawatan" message="Apakah Anda yakin ingin menghapus permintaan perawatan ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
