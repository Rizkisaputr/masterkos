<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ properties: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'city', label: 'Kota', sortable: true },
    { key: 'phone', label: 'Telepon', sortable: false },
    { key: 'buildings_count', label: 'Bangunan', sortable: false },
    { key: 'rooms_count', label: 'Kamar', sortable: false },
    { key: 'is_active_label', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.properties?.data) return null; const { data: _, ...rest } = props.properties; return rest; });
const rows = computed(() => (props.properties?.data || []).map(p => ({
    id: p.id, code: p.code, name: p.name, city: p.city || '-', phone: p.phone || '-',
    buildings_count: p.buildings_count ?? 0, rooms_count: p.rooms_count ?? 0,
    is_active_label: p.is_active ? 'Aktif' : 'Nonaktif', is_active: p.is_active,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('properties.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('properties.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('properties.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('properties.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Lokasi Kos">
        <Card>
            <DataTable title="Lokasi Kos" description="Kelola properti kos Anda" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada lokasi kos" empty-description="Tambahkan properti pertama Anda untuk mulai mengelola kos.">
                <template #header>
                    <Link :href="route('properties.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Properti</span></Link>
                </template>
                <template #cell-is_active_label="{ row }">
                    <Badge :type="row.is_active ? 'active' : 'inactive'" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('properties.show', row.id)" class="text-blue-600 hover:text-blue-800 dark:text-blue-400"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('properties.edit', row.id)" class="text-yellow-600 hover:text-yellow-800 dark:text-yellow-400"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800 dark:text-red-400"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Properti" message="Apakah Anda yakin ingin menghapus properti ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
