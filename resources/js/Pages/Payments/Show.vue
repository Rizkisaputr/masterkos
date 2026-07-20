<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ payment: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('payments.destroy', props.payment.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const formatPrice = (val) => val ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';
</script>

<template>
    <DashboardLayout :title="payment.payment_number">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ payment.payment_number }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Pembayaran / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('payments.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('payments.edit', payment.id)" class="btn-primary inline-flex items-center space-x-1"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Pembayaran">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">No. Pembayaran</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.payment_number }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Tagihan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.bill?.bill_number || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.tenant?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Metode Pembayaran</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.payment_method?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Bayar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.payment_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">No. Referensi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.reference_number || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt><dd><Badge :type="payment.status" /></dd></div>
                    </dl>
                </Card>
                <Card title="Detail Transaksi">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Jumlah Dibayar</dt><dd class="text-lg font-bold text-gray-900 dark:text-white">{{ formatPrice(payment.amount) }}</dd></div>
                        <div v-if="payment.status === 'verified' && payment.verified_by" class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Diverifikasi Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.verified_by }}</dd>
                        </div>
                        <div v-if="payment.status === 'verified' && payment.verified_at">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Verifikasi</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment.verified_at }}</dd>
                        </div>
                        <div v-if="payment.status === 'rejected' && payment.rejection_reason" class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Alasan Ditolak</dt>
                            <dd class="text-sm font-medium text-red-600 dark:text-red-400">{{ payment.rejection_reason }}</dd>
                        </div>
                        <div v-if="payment.notes" class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Catatan</dt>
                            <dd class="text-sm text-gray-700 dark:text-gray-300">{{ payment.notes }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Pembayaran" message="Apakah Anda yakin ingin menghapus pembayaran ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
