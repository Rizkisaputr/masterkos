<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ announcement: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('announcements.destroy', props.announcement.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const targetLabels = { all: 'Semua', property: 'Properti', building: 'Bangunan', floor: 'Lantai', room: 'Kamar', tenant: 'Penyewa' };
</script>

<template>
    <DashboardLayout :title="announcement.title">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ announcement.title }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ announcement.title }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('announcements.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('announcements.edit', announcement.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <Card title="Informasi Pengumuman">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div><dt class="text-sm text-gray-500">Judul</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ announcement.title }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Target</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ targetLabels[announcement.target_type] || announcement.target_type }}</dd></div>
                            <div v-if="announcement.property"><dt class="text-sm text-gray-500">Properti</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ announcement.property.name }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Tanggal Terbit</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ announcement.published_at || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Tanggal Berakhir</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ announcement.expired_at || '-' }}</dd></div>
                            <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="announcement.is_active ? 'active' : 'inactive'" /></dd></div>
                            <div v-if="announcement.created_by"><dt class="text-sm text-gray-500">Dibuat Oleh</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ announcement.created_by.name }}</dd></div>
                        </dl>
                    </Card>
                    <Card title="Konten">
                        <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap">{{ announcement.content }}</p>
                    </Card>
                </div>
                <div></div>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Pengumuman" message="Apakah Anda yakin?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
