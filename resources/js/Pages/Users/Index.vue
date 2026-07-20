<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ users: Object, filters: Object, roles: Array });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'email', label: 'Email', sortable: true },
    { key: 'phone', label: 'Telepon', sortable: false },
    { key: 'role_label', label: 'Role', sortable: false },
    { key: 'is_active_label', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.users?.data) return null; const { data: _, ...rest } = props.users; return rest; });
const rows = computed(() => (props.users?.data || []).map(u => ({
    id: u.id, name: u.name, email: u.email, phone: u.phone || '-',
    role_label: u.roles?.[0]?.name || '-',
    is_active_label: u.is_active ? 'Aktif' : 'Nonaktif', is_active: u.is_active,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('users.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('users.index'), { search: val }, { preserveState: true, replace: true }); }
function handleFilterChange(key, val) { router.get(route('users.index'), { [key]: val, search: searchValue.value }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('users.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('users.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Pengguna">
        <Card>
            <DataTable title="Pengguna" description="Kelola pengguna sistem" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada pengguna" empty-description="Tambahkan pengguna baru untuk mengelola sistem.">
                <template #filters>
                    <select @change="handleFilterChange('role', $event.target.value)" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500">
                        <option value="">Semua Role</option>
                        <option v-for="r in (roles || [])" :key="r" :value="r" :selected="filters?.role == r">{{ r }}</option>
                    </select>
                    <select @change="handleFilterChange('is_active', $event.target.value)" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-gray-100 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500">
                        <option value="">Semua Status</option>
                        <option value="1" :selected="filters?.is_active == '1'">Aktif</option>
                        <option value="0" :selected="filters?.is_active == '0'">Nonaktif</option>
                    </select>
                </template>
                <template #header>
                    <Link :href="route('users.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Pengguna</span></Link>
                </template>
                <template #cell-is_active_label="{ row }">
                    <Badge :type="row.is_active ? 'active' : 'inactive'" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('users.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('users.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Pengguna" message="Apakah Anda yakin ingin menghapus pengguna ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
