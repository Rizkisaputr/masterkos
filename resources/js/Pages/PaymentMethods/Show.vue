<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ payment_method: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('payment-methods.destroy', props.payment_method.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
</script>

<template>
    <DashboardLayout :title="payment_method.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ payment_method.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ payment_method.code }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('payment-methods.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('payment-methods.edit', payment_method.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Metode Pembayaran">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">Kode</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment_method.code }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment_method.name }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Tipe</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment_method.type || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Nama Akun</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment_method.account_name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Nomor Akun</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment_method.account_number || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Bank</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ payment_method.bank_name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="payment_method.is_active ? 'active' : 'inactive'" /></dd></div>
                    </dl>
                </Card>
                <Card title="Instruksi Pembayaran" v-if="payment_method.instructions"><p class="text-sm text-gray-700 dark:text-gray-300">{{ payment_method.instructions }}</p></Card>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Metode Pembayaran" message="Apakah Anda yakin?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
