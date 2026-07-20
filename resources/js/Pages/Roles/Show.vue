<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref, computed } from 'vue';

const props = defineProps({ role: Object });
const showDeleteModal = ref(false);
function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('roles.destroy', props.role.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const groupedPermissions = computed(() => {
    if (!props.role?.permissions) return {};
    const groups = {};
    props.role.permissions.forEach(p => {
        const parts = p.name.split(' ', 2);
        const module = parts[1] || 'general';
        if (!groups[module]) groups[module] = [];
        groups[module].push(p.name);
    });
    return groups;
});
</script>

<template>
    <DashboardLayout :title="role.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ role.name }}</h1><p class="text-sm text-gray-500 dark:text-gray-400">Role / Detail</p></div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('roles.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
                    <Link :href="route('roles.edit', role.id)" class="btn-primary"><Pencil class="h-4 w-4" /><span>Edit</span></Link>
                    <button @click="confirmDelete" class="btn-danger" :disabled="role.name === 'superadmin'"><Trash2 class="h-4 w-4" /><span>Hapus</span></button>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-6">
                <Card title="Informasi Role">
                    <dl class="space-y-4">
                        <div><dt class="text-sm text-gray-500">Nama Role</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ role.name }}</dd></div>
                        <div><dt class="text-sm text-gray-500">Total Izin</dt><dd class="text-sm font-medium text-gray-900 dark:text-white">{{ role.permissions?.length || 0 }} izin</dd></div>
                    </dl>
                </Card>
                <Card title="Izin Akses">
                    <div class="space-y-4" v-if="Object.keys(groupedPermissions).length">
                        <div v-for="(perms, module) in groupedPermissions" :key="module" class="border border-gray-200 dark:border-gray-600 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white mb-2 capitalize">{{ module }}</h4>
                            <div class="flex flex-wrap gap-2">
                                <span v-for="p in perms" :key="p" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-50 text-primary-700 dark:bg-primary-900/50 dark:text-primary-300">
                                    {{ p }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-500 dark:text-gray-400">Tidak ada izin akses.</p>
                </Card>
            </div>
            <ConfirmDialog v-if="showDeleteModal" title="Hapus Role" message="Apakah Anda yakin ingin menghapus role ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
