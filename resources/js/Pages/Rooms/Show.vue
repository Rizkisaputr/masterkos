<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, MapPin } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ room: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('rooms.destroy', props.room.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const statusLabels = { available: 'Tersedia', reserved: 'Dipesan', occupied: 'Terisi', will_be_available: 'Akan Tersedia', maintenance: 'Perawatan', inactive: 'Nonaktif' };
const conditionLabels = { good: 'Baik', minor_damage: 'Rusak Ringan', major_damage: 'Rusak Berat', renovation: 'Renovasi' };
</script>

<template>
    <DashboardLayout :title="room.name || 'Kamar ' + room.room_number">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ room.name || 'Kamar ' + room.room_number }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ room.code }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('rooms.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('rooms.edit', room.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <Card title="Informasi Kamar">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div><dt class="text-sm text-gray-500">Kode</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.code }}</dd></div>
                            <div><dt class="text-sm text-gray-500">No. Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.room_number || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.name || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Tipe Kamar</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.room_type?.name || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Luas</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.size ? room.size + ' m²' : '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Kapasitas</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.capacity || '-' }} orang</dd></div>
                            <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="room.status" /></dd></div>
                            <div><dt class="text-sm text-gray-500">Kondisi</dt><dd><Badge :type="room.condition || 'good'" /></dd></div>
                        </dl>
                    </Card>
                    <Card title="Lokasi">
                        <dl class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div><dt class="text-sm text-gray-500">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.property?.name || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Bangunan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.building?.name || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Lantai</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.floor?.name || 'Lantai ' + (room.floor?.floor_number || '') || '-' }}</dd></div>
                        </dl>
                    </Card>
                    <Card title="Harga & Deposit">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div><dt class="text-sm text-gray-500">Harga Sewa</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.current_price ? 'Rp ' + Number(room.current_price).toLocaleString('id-ID') : '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Deposit</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ room.deposit_amount ? 'Rp ' + Number(room.deposit_amount).toLocaleString('id-ID') : '-' }}</dd></div>
                        </dl>
                    </Card>
                    <Card title="Deskripsi" v-if="room.description"><p class="text-sm text-gray-700 dark:text-gray-300">{{ room.description }}</p></Card>
                </div>
                <div class="space-y-6">
                    <Card title="Fasilitas Kamar" v-if="room.room_facilities && room.room_facilities.length">
                        <div v-for="rf in room.room_facilities" :key="rf.id" class="flex items-center justify-between py-1 text-sm">
                            <span class="text-gray-700 dark:text-gray-300">{{ rf.facility?.name || '-' }}</span>
                            <span class="text-xs text-gray-500" v-if="rf.quantity > 1">×{{ rf.quantity }}</span>
                        </div>
                    </Card>
                    <Card title="Galeri" v-if="room.room_images && room.room_images.length">
                        <div class="grid grid-cols-2 gap-2">
                            <img v-for="img in room.room_images" :key="img.id" :src="img.image_url" class="rounded-lg w-full h-24 object-cover" />
                        </div>
                    </Card>
                </div>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Kamar" message="Apakah Anda yakin ingin menghapus kamar ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
