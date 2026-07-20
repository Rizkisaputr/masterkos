<script setup>
import { computed } from 'vue';

const props = defineProps({
    type: {
        type: String,
        default: 'default',
    },
    size: {
        type: String,
        default: 'sm',
        validator: (v) => ['xs', 'sm', 'md'].includes(v),
    },
});

const sizeClass = computed(() => ({
    xs: 'px-1.5 py-0.5 text-xs',
    sm: 'px-2 py-0.5 text-xs',
    md: 'px-2.5 py-1 text-sm',
}[props.size]));

const colors = {
    // Status kamar
    available: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    reserved: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    occupied: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
    will_be_available: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-300',
    maintenance: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',
    inactive: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',

    // Payment / Status umum
    paid: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    unpaid: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    partial: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    overdue: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    verified: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
    cancelled: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',

    // Contract
    draft: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
    active: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    expiring: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    extended: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    completed: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',

    // Tenant
    incoming: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    will_leave: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    checked_out: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
    blocked: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',

    // Reservation
    waiting_payment: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    confirmed: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    checked_in: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    expired: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',

    // Maintenance
    low: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    medium: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    high: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',
    urgent: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',

    reported: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
    scheduled: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    in_progress: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    waiting_material: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',

    // Default
    default: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
};

const labelMap = {
    // Kamar
    available: 'Tersedia',
    reserved: 'Dipesan',
    occupied: 'Terisi',
    will_be_available: 'Akan Tersedia',
    maintenance: 'Perbaikan',
    inactive: 'Nonaktif',

    // Pembayaran
    paid: 'Lunas',
    unpaid: 'Belum Bayar',
    partial: 'Sebagian',
    overdue: 'Terlambat',
    pending: 'Menunggu',
    verified: 'Terverifikasi',
    rejected: 'Ditolak',
    cancelled: 'Dibatalkan',

    // Kontrak
    draft: 'Draft',
    active: 'Aktif',
    expiring: 'Akan Berakhir',
    extended: 'Diperpanjang',
    completed: 'Selesai',

    // Tenant
    incoming: 'Akan Masuk',
    will_leave: 'Akan Keluar',
    checked_out: 'Keluar',
    blocked: 'Diblokir',

    // Reservasi
    waiting_payment: 'Menunggu Bayar',
    confirmed: 'Dikonfirmasi',
    checked_in: 'Check-In',
    expired: 'Kedaluwarsa',

    // Maintenance
    low: 'Rendah',
    medium: 'Sedang',
    high: 'Tinggi',
    urgent: 'Darurat',
    reported: 'Dilaporkan',
    scheduled: 'Dijadwalkan',
    in_progress: 'Proses',
    waiting_material: 'Tunggu Material',

    // Default fallback
    default: props.type,
};
</script>

<template>
    <span
        :class="[colors[type] || colors.default, sizeClass]"
        class="inline-flex items-center rounded-full font-medium"
    >
        {{ labelMap[type] || type }}
    </span>
</template>
