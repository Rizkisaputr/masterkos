<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ inventory: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('inventories.destroy', props.inventory.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

function formatPrice(val) { return val ? 'Rp ' + Number(val).toLocaleString('id-ID') : '-'; }
</script>

<template>
    <DashboardLayout :title="inventory.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ inventory.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ inventory.code }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('inventories.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('inventories.edit', inventory.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Barang">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><dt class="text-sm text-gray-500">Kode Barang</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.code }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Nama Barang</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.name }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Kategori</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.category || '-' }}</dd></div>
                        <div v-if="inventory.property"><dt class="text-sm text-gray-500">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.property.name }}</dd></div>
                        <div v-if="inventory.room"><dt class="text-sm text-gray-500">Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.room.name || inventory.room_id }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Jumlah</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.quantity ?? 0 }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Satuan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.unit || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Kondisi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.condition || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="inventory.status || 'default'" /></dd></div>
                    </dl>
                </Card>
                <Card title="Detail Pembelian">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><dt class="text-sm text-gray-500">Tanggal Pembelian</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.purchase_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Harga Beli</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(inventory.purchase_price) }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Garansi Berakhir</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ inventory.warranty_expired_at || '-' }}</dd></div>
                        <div class="md:col-span-2"><dt class="text-sm text-gray-500">Catatan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white whitespace-pre-wrap">{{ inventory.notes || '-' }}</dd></div>
                    </dl>
                </Card>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Inventaris" message="Apakah Anda yakin?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
