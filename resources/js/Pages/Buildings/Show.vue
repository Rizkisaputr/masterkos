<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, Layers, DoorOpen } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ building: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('buildings.destroy', props.building.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
</script>

<template>
    <DashboardLayout :title="building.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ building.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ building.code }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('buildings.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('buildings.edit', building.id)" class="btn-primary inline-flex items-center space-x-1"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <Card title="Informasi Bangunan">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Kode</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ building.code }}</dd></div>
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ building.name }}</dd></div>
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ building.property?.name || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Jumlah Lantai</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ building.total_floors ?? '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt><dd><Badge :type="building.is_active ? 'active' : 'inactive'" /></dd></div>
                        </dl>
                    </Card>
                    <Card title="Deskripsi" v-if="building.description"><p class="text-sm text-gray-700 dark:text-gray-300">{{ building.description }}</p></Card>
                    <Card title="Lantai" v-if="building.floors && building.floors.length">
                        <div class="space-y-2">
                            <div v-for="floor in building.floors" :key="floor.id" class="flex items-center space-x-2 text-sm p-2 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-lg">
                                <Layers class="h-4 w-4 text-gray-400" />
                                <Link :href="route('floors.show', floor.id)" class="text-primary-600 hover:text-primary-800 dark:text-primary-400">{{ floor.name || 'Lantai ' + floor.floor_number }}</Link>
                                <span class="text-gray-500">({{ floor.rooms?.length || 0 }} kamar)</span>
                            </div>
                        </div>
                    </Card>
                    <Card v-else title="Lantai"><p class="text-sm text-gray-500 dark:text-gray-400">Belum ada lantai.</p></Card>
                </div>
                <div class="space-y-6">
                    <Card title="Statistik">
                        <dl class="space-y-4">
                            <div class="flex items-center justify-between"><dt class="text-sm text-gray-500">Lantai</dt><dd class="text-lg font-bold text-gray-900 dark:text-white">{{ building.floors?.length || 0 }}</dd></div>
                            <div class="flex items-center justify-between"><dt class="text-sm text-gray-500">Kamar</dt><dd class="text-lg font-bold text-gray-900 dark:text-white">{{ building.rooms?.length || 0 }}</dd></div>
                        </dl>
                    </Card>
                </div>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Bangunan" message="Apakah Anda yakin ingin menghapus bangunan ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
