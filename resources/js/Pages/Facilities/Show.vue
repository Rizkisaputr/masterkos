<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ facility: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('facilities.destroy', props.facility.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
const typeLabels = { room: 'Fasilitas Kamar', public: 'Fasilitas Umum', service: 'Layanan' };
</script>

<template>
    <DashboardLayout :title="facility.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ facility.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ facility.code }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('facilities.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('facilities.edit', facility.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Fasilitas">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">Kode</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ facility.code }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ facility.name }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Tipe</dt><dd><Badge :type="facility.facility_type" /></dd></div>
                        <div><dt class="text-sm text-gray-500">Biaya Tambahan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ facility.additional_cost ? 'Rp ' + Number(facility.additional_cost).toLocaleString('id-ID') : 'Gratis' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="facility.is_active ? 'active' : 'inactive'" /></dd></div>
                    </dl>
                </Card>
                <Card title="Deskripsi" v-if="facility.description"><p class="text-sm text-gray-700 dark:text-gray-300">{{ facility.description }}</p></Card>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Fasilitas" message="Apakah Anda yakin?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
