<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ bill: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('bills.destroy', props.bill.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const formatPrice = (val) => val ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';
</script>

<template>
    <DashboardLayout :title="bill.bill_number">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ bill.bill_number }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Tagihan / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('bills.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('bills.edit', bill.id)" class="btn-primary inline-flex items-center space-x-1"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Tagihan">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">No. Tagihan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bill.bill_number }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bill.tenant?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bill.property?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bill.room?.name || bill.room?.code || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Periode</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bill.billing_period_start || '-' }} s/d {{ bill.billing_period_end || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Tagihan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bill.bill_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Jatuh Tempo</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bill.due_date || '-' }}</dd></div>
                    </dl>
                </Card>
                <Card title="Detail Keuangan">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Subtotal</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(bill.subtotal) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Diskon</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(bill.discount) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Denda</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(bill.late_fee) }}</dd></div>
                        <div class="border-t border-gray-200 dark:border-gray-700 pt-4"><dt class="text-sm text-gray-500 dark:text-gray-400">Total</dt><dd class="text-base font-bold text-gray-900 dark:text-white">{{ formatPrice(bill.total_amount) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Terbayar</dt><dd class="text-sm font-medium text-green-600 dark:text-green-400">{{ formatPrice(bill.paid_amount) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Sisa Tagihan</dt><dd class="text-sm font-medium text-red-600 dark:text-red-400">{{ formatPrice(bill.remaining_amount) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt><dd><Badge :type="bill.status" /></dd></div>
                    </dl>
                </Card>
            </div>

            <Card title="Item Tagihan" v-if="bill.items && bill.items.length">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800/50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Deskripsi</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="item in bill.items" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ item.description || '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 text-right">{{ formatPrice(item.amount) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <Card title="Pembayaran" v-if="bill.payments && bill.payments.length">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800/50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">No. Pembayaran</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Jumlah</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Tanggal</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="payment in bill.payments" :key="payment.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ payment.payment_number || '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 text-right">{{ formatPrice(payment.amount) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ payment.payment_date || '-' }}</td>
                                <td class="px-4 py-3"><Badge :type="payment.status" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <Card title="Catatan" v-if="bill.notes">
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ bill.notes }}</p>
            </Card>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Tagihan" message="Apakah Anda yakin ingin menghapus tagihan ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
