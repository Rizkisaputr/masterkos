<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ tenants: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'tenant_number', label: 'No. Penghuni', sortable: true },
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'phone', label: 'Telepon', sortable: false },
    { key: 'identity_number', label: 'No. Identitas', sortable: false },
    { key: 'status_label', label: 'Status', sortable: false },
];
const meta = computed(() => { if (!props.tenants?.data) return null; const { data: _, ...rest } = props.tenants; return rest; });
const rows = computed(() => (props.tenants?.data || []).map(t => ({
    id: t.id, tenant_number: t.tenant_number || '-', name: t.name, phone: t.phone || '-',
    identity_number: t.identity_number || '-', status: t.status, status_label: t.status || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('tenants.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('tenants.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('tenants.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('tenants.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Penghuni">
        <Card>
            <DataTable title="Data Penghuni" description="Kelola data penghuni kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada penghuni" empty-description="Tambahkan penghuni baru.">
                <template #header>
                    <Link :href="route('tenants.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Penghuni</span></Link>
                </template>
                <template #cell-status_label="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('tenants.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('tenants.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus" message="Yakin ingin menghapus penghuni ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
