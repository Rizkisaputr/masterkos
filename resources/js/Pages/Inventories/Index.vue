<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ inventories: Object, filters: Object, properties: Array });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'category', label: 'Kategori', sortable: true },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'quantity', label: 'Jumlah', sortable: false },
    { key: 'unit', label: 'Satuan', sortable: false },
    { key: 'condition', label: 'Kondisi', sortable: false },
    { key: 'status', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.inventories?.data) return null; const { data: _, ...rest } = props.inventories; return rest; });
const rows = computed(() => (props.inventories?.data || []).map(i => ({
    id: i.id, code: i.code, name: i.name, category: i.category || '-',
    property_name: i.property?.name || '-', quantity: i.quantity ?? 0,
    unit: i.unit || '-', condition: i.condition || '-',
    status: i.status, status_label: i.status_label || i.status,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('inventories.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('inventories.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('inventories.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('inventories.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Inventaris">
        <Card>
            <DataTable title="Inventaris" description="Kelola inventaris properti kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada inventaris" empty-description="Tambah inventaris untuk properti Anda.">
                <template #header>
                    <Link :href="route('inventories.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Inventaris</span></Link>
                </template>
                <template #cell-status="{ row }">
                    <Badge :type="row.status" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('inventories.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('inventories.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Inventaris" message="Apakah Anda yakin ingin menghapus inventaris ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
