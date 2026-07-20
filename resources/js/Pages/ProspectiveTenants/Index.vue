<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ prospects: Object, filters: Object, properties: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'phone', label: 'Telepon', sortable: false },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'planned_check_in', label: 'Rencana Masuk', sortable: false },
    { key: 'status_label', label: 'Status', sortable: false },
];
const meta = computed(() => { if (!props.prospects?.data) return null; const { data: _, ...rest } = props.prospects; return rest; });
const rows = computed(() => (props.prospects?.data || []).map(p => ({
    id: p.id, name: p.name, phone: p.phone || '-', property_name: p.property?.name || '-',
    planned_check_in: p.planned_check_in_date || '-', status: p.status, status_label: p.status || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('prospective-tenants.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('prospective-tenants.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('prospective-tenants.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('prospective-tenants.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Calon Penghuni">
        <Card>
            <DataTable title="Calon Penghuni" description="Kelola calon penghuni kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada calon penghuni" empty-description="Tambahkan calon penghuni baru.">
                <template #header>
                    <Link :href="route('prospective-tenants.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Calon Penghuni</span></Link>
                </template>
                <template #cell-status_label="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('prospective-tenants.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('prospective-tenants.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus" message="Yakin ingin menghapus calon penghuni ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
