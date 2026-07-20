<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ expense: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('expenses.destroy', props.expense.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const formatPrice = (val) => val !== null && val !== undefined ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';
</script>

<template>
    <DashboardLayout :title="expense.expense_number || 'Pengeluaran'">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ expense.expense_number || '-' }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Pengeluaran / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('expenses.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('expenses.edit', expense.id)" class="btn-primary inline-flex items-center space-x-1"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Pengeluaran">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">No. Pengeluaran</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.expense_number || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.expense_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.property?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Kategori</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.expenseCategory?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Deskripsi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.description || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Penerima</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.recipient || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt><dd><Badge :type="expense.status || 'default'" /></dd></div>
                    </dl>
                </Card>
                <Card title="Detail Pembayaran">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Jumlah</dt><dd class="text-lg font-bold text-gray-900 dark:text-white">{{ formatPrice(expense.amount) }}</dd></div>
                        <div><dt class="text-sm text-gray-500 dark:text-gray-400">Metode Pembayaran</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.payment_method?.name || '-' }}</dd></div>
                        <div v-if="expense.approved_by" class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Disetujui Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.approved_by }}</dd>
                        </div>
                        <div v-if="expense.approved_at">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Disetujui</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ expense.approved_at }}</dd>
                        </div>
                        <div v-if="expense.notes" class="border-t border-gray-200 dark:border-gray-700 pt-4">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Catatan</dt>
                            <dd class="text-sm text-gray-700 dark:text-gray-300">{{ expense.notes }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Pengeluaran" message="Apakah Anda yakin ingin menghapus pengeluaran ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
