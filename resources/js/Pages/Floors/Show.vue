<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, DoorOpen } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ floor: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('floors.destroy', props.floor.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
</script>

<template>
    <DashboardLayout :title="floor.name || 'Lantai ' + floor.floor_number">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ floor.name || 'Lantai ' + floor.floor_number }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Bangunan: {{ floor.building?.name || '-' }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('floors.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('floors.edit', floor.id)" class="btn-primary inline-flex items-center space-x-1"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <Card title="Informasi Lantai">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Lantai ke-</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ floor.floor_number }}</dd></div>
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ floor.name || 'Lantai ' + floor.floor_number }}</dd></div>
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Bangunan</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ floor.building?.name || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt><dd><Badge :type="floor.is_active ? 'active' : 'inactive'" /></dd></div>
                        </dl>
                    </Card>
                    <Card title="Deskripsi" v-if="floor.description"><p class="text-sm text-gray-700 dark:text-gray-300">{{ floor.description }}</p></Card>
                </div>
                <div>
                    <Card title="Statistik">
                        <div class="flex items-center justify-between"><dt class="text-sm text-gray-500">Kamar</dt><dd class="text-lg font-bold text-gray-900 dark:text-white">{{ floor.rooms?.length || 0 }}</dd></div>
                    </Card>
                </div>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Lantai" message="Apakah Anda yakin ingin menghapus lantai ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
