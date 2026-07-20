<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, Undo2, X } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({ deposit: Object });
const showDeleteModal = ref(false);
const showRefundModal = ref(false);
const refundDeduction = ref(0);
const refundNotes = ref('');

function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('deposits.destroy', props.deposit.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
function openRefund() { showRefundModal.value = true; refundDeduction.value = 0; refundNotes.value = ''; }
function processRefund() { router.post(route('deposits.refund', props.deposit.id), { deduction_amount: refundDeduction.value, notes: refundNotes.value }, { preserveScroll: true, onSuccess: () => { showRefundModal.value = false; } }); }
function canRefund() { return ['paid', 'held'].includes(props.deposit.status); }

const formatPrice = (val) => val !== null && val !== undefined ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';
</script>

<template>
    <DashboardLayout :title="deposit.deposit_number || 'Deposit'">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ deposit.deposit_number || '-' }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Deposit / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('deposits.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('deposits.edit', deposit.id)" class="btn-primary inline-flex items-center space-x-1"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                    <button v-if="canRefund()" @click="openRefund" class="btn-secondary inline-flex items-center space-x-1"><Undo2 class="h-4 w-4" /><span>Refund</span></button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Deposit">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">No. Deposit</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ deposit.deposit_number || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ deposit.tenant?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Kontrak Sewa</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ deposit.contract?.contract_number || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ deposit.room?.name || deposit.room?.code || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Metode Pembayaran</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ deposit.payment_method?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Diterima</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ deposit.received_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt><dd><Badge :type="deposit.status" /></dd></div>
                    </dl>
                </Card>
                <Card title="Detail Keuangan">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Jumlah Deposit</dt><dd class="text-lg font-bold text-gray-900 dark:text-white">{{ formatPrice(deposit.amount) }}</dd></div>
                        <div v-if="deposit.deduction_amount"><dt class="text-sm text-gray-500 dark:text-gray-400">Potongan</dt><dd class="text-sm font-medium text-red-600 dark:text-red-400">{{ formatPrice(deposit.deduction_amount) }}</dd></div>
                        <div v-if="deposit.refund_amount"><dt class="text-sm text-gray-500 dark:text-gray-400">Pengembalian</dt><dd class="text-sm font-medium text-green-600 dark:text-green-400">{{ formatPrice(deposit.refund_amount) }}</dd></div>
                        <div v-if="deposit.refund_date"><dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Pengembalian</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ deposit.refund_date }}</dd></div>
                        <div v-if="deposit.deduction_amount || deposit.refund_amount" class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Pengembalian Aktual</dt>
                            <dd class="text-base font-bold text-gray-900 dark:text-white">{{ formatPrice((deposit.amount || 0) - (deposit.deduction_amount || 0)) }}</dd>
                        </div>
                        <div v-if="deposit.notes" class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Catatan</dt>
                            <dd class="text-sm text-gray-700 dark:text-gray-300">{{ deposit.notes }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Deposit" message="Apakah Anda yakin ingin menghapus deposit ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
            <Modal :show="showRefundModal" title="Refund Deposit" size="sm" @close="showRefundModal = false">
                <div class="space-y-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Jumlah Deposit: <span class="font-semibold text-gray-900 dark:text-white">{{ formatPrice(deposit.amount) }}</span></p>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Potongan (jika ada)</label>
                        <input type="number" min="0" v-model.number="refundDeduction" class="input-field" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="refundNotes" rows="2" class="input-field"></textarea>
                    </div>
                    <p class="text-sm text-gray-500">Pengembalian: <span class="font-bold text-green-600 dark:text-green-400">{{ formatPrice(Math.max(0, (deposit.amount || 0) - (refundDeduction || 0))) }}</span></p>
                    <div class="flex justify-end gap-3">
                        <button @click="showRefundModal = false" class="btn-secondary">Batal</button>
                        <button @click="processRefund" class="btn-primary">Proses Refund</button>
                    </div>
                </div>
            </Modal>
        </div>
    </DashboardLayout>
</template>
