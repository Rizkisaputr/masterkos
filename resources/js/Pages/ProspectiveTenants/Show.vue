<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ prospect: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('prospective-tenants.destroy', props.prospect.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
const statusLabels = { new: 'Baru', contacted: 'Dihubungi', survey: 'Survey', reserved: 'Reservasi', converted: 'Dikonversi', cancelled: 'Batal', inactive: 'Tidak Aktif' };
</script>

<template>
    <DashboardLayout :title="prospect.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ prospect.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Calon Penghuni / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('prospective-tenants.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('prospective-tenants.edit', prospect.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Pribadi">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.name }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Telepon</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.phone || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Email</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.email || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Jenis Kelamin</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.gender === 'male' ? 'Laki-laki' : prospect.gender === 'female' ? 'Perempuan' : '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Pekerjaan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.occupation || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Kota Asal</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.origin_city || '-' }}</dd></div>
                    </dl>
                </Card>
                <Card title="Informasi Peminatan">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.property?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Tipe Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.room_type?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Rencana Masuk</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.planned_check_in_date || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Sumber Info</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ prospect.lead_source || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="prospect.status" /></dd></div>
                    </dl>
                </Card>
            </div>
            <Card title="Catatan" v-if="prospect.notes"><p class="text-sm text-gray-700 dark:text-gray-300">{{ prospect.notes }}</p></Card>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus" message="Yakin ingin menghapus?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
