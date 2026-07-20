<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ floors: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'floor_number', label: 'Lantai ke-', sortable: true },
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'building_name', label: 'Bangunan', sortable: false },
    { key: 'is_active_label', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.floors?.data) return null; const { data: _, ...rest } = props.floors; return rest; });
const rows = computed(() => (props.floors?.data || []).map(f => ({
    id: f.id, floor_number: f.floor_number, name: f.name || `Lantai ${f.floor_number}`,
    building_name: f.building?.name || '-',
    is_active_label: f.is_active ? 'Aktif' : 'Nonaktif', is_active: f.is_active,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('floors.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('floors.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('floors.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('floors.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Lantai">
        <Card>
            <DataTable title="Lantai" description="Kelola lantai bangunan" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada lantai" empty-description="Tambahkan lantai baru.">
                <template #header>
                    <Link :href="route('floors.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Lantai</span></Link>
                </template>
                <template #cell-is_active_label="{ row }">
                    <Badge :type="row.is_active ? 'active' : 'inactive'" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('floors.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('floors.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Lantai" message="Apakah Anda yakin ingin menghapus lantai ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
