<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ buildings: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'total_floors', label: 'Lantai', sortable: false },
    { key: 'rooms_count', label: 'Kamar', sortable: false },
    { key: 'is_active_label', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.buildings?.data) return null; const { data: _, ...rest } = props.buildings; return rest; });
const rows = computed(() => (props.buildings?.data || []).map(b => ({
    id: b.id, code: b.code, name: b.name, property_name: b.property?.name || '-',
    total_floors: b.total_floors ?? '-', rooms_count: b.rooms_count ?? 0,
    is_active_label: b.is_active ? 'Aktif' : 'Nonaktif', is_active: b.is_active,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('buildings.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('buildings.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('buildings.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('buildings.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Bangunan">
        <Card>
            <DataTable title="Bangunan" description="Kelola bangunan kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada bangunan" empty-description="Tambahkan bangunan pertama Anda.">
                <template #header>
                    <Link :href="route('buildings.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Bangunan</span></Link>
                </template>
                <template #cell-is_active_label="{ row }">
                    <Badge :type="row.is_active ? 'active' : 'inactive'" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('buildings.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('buildings.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Bangunan" message="Apakah Anda yakin ingin menghapus bangunan ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
