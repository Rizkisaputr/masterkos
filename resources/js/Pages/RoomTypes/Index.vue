<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ roomTypes: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'bathroom_label', label: 'Kamar Mandi', sortable: false },
    { key: 'monthly_price_label', label: 'Harga/Bulan', sortable: false },
    { key: 'default_capacity', label: 'Kapasitas', sortable: false },
    { key: 'rooms_count', label: 'Kamar', sortable: false },
    { key: 'is_active_label', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.roomTypes?.data) return null; const { data: _, ...rest } = props.roomTypes; return rest; });
const bathroomLabels = { private: 'Pribadi', shared: 'Bersama', none: 'Tidak ada' };
const rows = computed(() => (props.roomTypes?.data || []).map(rt => ({
    id: rt.id, code: rt.code, name: rt.name,
    bathroom_label: bathroomLabels[rt.bathroom_type] || rt.bathroom_type,
    monthly_price_label: rt.monthly_price ? 'Rp ' + Number(rt.monthly_price).toLocaleString('id-ID') : '-',
    default_capacity: rt.default_capacity || '-', rooms_count: rt.rooms_count ?? 0,
    is_active_label: rt.is_active ? 'Aktif' : 'Nonaktif', is_active: rt.is_active,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('room-types.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('room-types.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('room-types.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('room-types.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Tipe Kamar">
        <Card>
            <DataTable title="Tipe Kamar" description="Kelola tipe kamar kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada tipe kamar" empty-description="Buat tipe kamar untuk properti Anda.">
                <template #header>
                    <Link :href="route('room-types.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Tipe Kamar</span></Link>
                </template>
                <template #cell-is_active_label="{ row }">
                    <Badge :type="row.is_active ? 'active' : 'inactive'" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('room-types.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('room-types.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Tipe Kamar" message="Apakah Anda yakin ingin menghapus tipe kamar ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
