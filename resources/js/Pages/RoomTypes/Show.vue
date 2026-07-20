<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ roomType: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('room-types.destroy', props.roomType.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const bathroomLabels = { private: 'Pribadi', shared: 'Bersama', none: 'Tidak ada' };
function formatPrice(val) { return val ? 'Rp ' + Number(val).toLocaleString('id-ID') : '-'; }
</script>

<template>
    <DashboardLayout :title="roomType.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ roomType.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ roomType.code }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('room-types.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('room-types.edit', roomType.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <Card title="Informasi Tipe Kamar">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div><dt class="text-sm text-gray-500">Kode</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ roomType.code }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ roomType.name }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Kapasitas</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ roomType.default_capacity || '-' }} orang</dd></div>
                            <div><dt class="text-sm text-gray-500">Luas</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ roomType.default_size ? roomType.default_size + ' m²' : '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Kamar Mandi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ bathroomLabels[roomType.bathroom_type] }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="roomType.is_active ? 'active' : 'inactive'" /></dd></div>
                        </dl>
                    </Card>
                    <Card title="Harga Sewa">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div><dt class="text-sm text-gray-500">Harian</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.daily_price) }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Mingguan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.weekly_price) }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Bulanan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.monthly_price) }}</dd></div>
                            <div><dt class="text-sm text-gray-500">3 Bulanan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.quarterly_price) }}</dd></div>
                            <div><dt class="text-sm text-gray-500">6 Bulanan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.semiannual_price) }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Tahunan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.annual_price) }}</dd></div>
                        </div>
                    </Card>
                    <Card title="Deposit & Biaya">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div><dt class="text-sm text-gray-500">Deposit Default</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.default_deposit) }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Biaya Administrasi</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(roomType.administration_fee) }}</dd></div>
                        </dl>
                    </Card>
                    <Card title="Fasilitas" v-if="roomType.facilities && roomType.facilities.length">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div v-for="facility in roomType.facilities" :key="facility.id" class="flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ facility.name }}</span>
                                <span class="text-xs text-gray-500" v-if="facility.pivot?.quantity > 1">×{{ facility.pivot.quantity }}</span>
                            </div>
                        </div>
                    </Card>
                </div>
                <div><Card title="Statistik"><div class="flex items-center justify-between"><dt class="text-sm text-gray-500">Kamar</dt><dd class="text-lg font-bold text-gray-900 dark:text-white">{{ roomType.rooms_count || 0 }}</dd></div></Card></div>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Tipe Kamar" message="Apakah Anda yakin?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
