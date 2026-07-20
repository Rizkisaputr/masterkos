<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({ user: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('users.destroy', props.user.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
</script>

<template>
    <DashboardLayout :title="user.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ user.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ user.email }} / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('users.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('users.edit', user.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Pengguna">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">Nama</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ user.name }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Email</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ user.email }}</dd></div>
                        <div><dt class="text-sm text-gray-500">No. Telepon</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ user.phone || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Role</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ user.roles?.[0]?.name || '-' }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Status</dt><dd><Badge :type="user.is_active ? 'active' : 'inactive'" /></dd></div>
                    </dl>
                </Card>
                <Card title="Akses Lokasi" v-if="user.locations?.length">
                    <div class="space-y-2">
                        <div v-for="loc in user.locations" :key="loc.id" class="flex items-center space-x-2 text-sm text-gray-700 dark:text-gray-300">
                            <span class="h-2 w-2 rounded-full bg-primary-500"></span>
                            <span>{{ loc.property?.name }}</span>
                        </div>
                    </div>
                </Card>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Pengguna" message="Apakah Anda yakin ingin menghapus pengguna ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
