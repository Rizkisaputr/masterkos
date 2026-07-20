<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ reservation: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('reservations.destroy', props.reservation.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
const cycleLabels = { daily: 'Harian', weekly: 'Mingguan', monthly: 'Bulanan', quarterly: '3 Bulanan', semiannual: '6 Bulanan', annual: 'Tahunan' };
function formatPrice(val) { return val ? 'Rp ' + Number(val).toLocaleString('id-ID') : '-'; }
</script>

<template>
    <DashboardLayout :title="reservation.reservation_number">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ reservation.reservation_number }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Reservasi / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('reservations.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('reservations.edit', reservation.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Reservasi">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">No. Reservasi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ reservation.reservation_number }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Calon Penghuni</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ reservation.prospective_tenant?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ reservation.property?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ reservation.room?.name || reservation.room?.code || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="reservation.status" /></dd></div>
                    </dl>
                </Card>
                <Card title="Detail Sewa">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">Check-in</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ reservation.planned_check_in_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Check-out</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ reservation.planned_check_out_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Siklus Sewa</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ cycleLabels[reservation.rental_cycle] || reservation.rental_cycle }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Durasi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ reservation.rental_duration || '-' }} {{ reservation.rental_duration > 1 ? 'bulan' : 'bulan' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Harga Sewa</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(reservation.rental_price) }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Uang Muka</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(reservation.down_payment) }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Deposit</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(reservation.deposit_amount) }}</dd></div>
                    </dl>
                </Card>
            </div>
            <Card title="Catatan" v-if="reservation.notes"><p class="text-sm text-gray-700 dark:text-gray-300">{{ reservation.notes }}</p></Card>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus" message="Yakin ingin menghapus reservasi ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
