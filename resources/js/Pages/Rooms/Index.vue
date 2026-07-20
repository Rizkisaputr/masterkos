<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ rooms: Object, filters: Object, properties: Object, roomTypes: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'code', label: 'Kode', sortable: true },
    { key: 'room_number', label: 'No. Kamar', sortable: true },
    { key: 'name', label: 'Nama', sortable: true },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'building_name', label: 'Bangunan', sortable: false },
    { key: 'type_name', label: 'Tipe', sortable: false },
    { key: 'status_label', label: 'Status', sortable: false },
    { key: 'price_label', label: 'Harga', sortable: false },
];

const meta = computed(() => { if (!props.rooms?.data) return null; const { data: _, ...rest } = props.rooms; return rest; });
const rows = computed(() => (props.rooms?.data || []).map(r => ({
    id: r.id, code: r.code, room_number: r.room_number || '-', name: r.name || '-',
    property_name: r.property?.name || '-', building_name: r.building?.name || '-',
    type_name: r.room_type?.name || '-', status: r.status,
    status_label: r.status || '-',
    price_label: r.current_price ? 'Rp ' + Number(r.current_price).toLocaleString('id-ID') : '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('rooms.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('rooms.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('rooms.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('rooms.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Kamar">
        <Card>
            <DataTable title="Kamar" description="Kelola kamar kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada kamar" empty-description="Tambahkan kamar untuk properti Anda.">
                <template #header>
                    <Link :href="route('rooms.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Kamar</span></Link>
                </template>
                <template #cell-status_label="{ row }">
                    <Badge :type="row.status" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('rooms.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('rooms.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Kamar" message="Apakah Anda yakin ingin menghapus kamar ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
