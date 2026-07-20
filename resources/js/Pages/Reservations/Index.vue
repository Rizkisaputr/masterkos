<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ reservations: Object, filters: Object, properties: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'reservation_number', label: 'No. Reservasi', sortable: true },
    { key: 'tenant_name', label: 'Calon Penghuni', sortable: false },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'planned_check_in', label: 'Rencana Masuk', sortable: false },
    { key: 'rental_price_label', label: 'Harga', sortable: false },
    { key: 'status_label', label: 'Status', sortable: false },
];
const meta = computed(() => { if (!props.reservations?.data) return null; const { data: _, ...rest } = props.reservations; return rest; });
const rows = computed(() => (props.reservations?.data || []).map(r => ({
    id: r.id, reservation_number: r.reservation_number, tenant_name: r.prospective_tenant?.name || '-',
    property_name: r.property?.name || '-', planned_check_in: r.planned_check_in_date || '-',
    rental_price_label: r.rental_price ? 'Rp ' + Number(r.rental_price).toLocaleString('id-ID') : '-',
    status: r.status, status_label: r.status || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('reservations.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('reservations.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('reservations.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('reservations.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Reservasi">
        <Card>
            <DataTable title="Reservasi" description="Kelola reservasi kamar" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada reservasi" empty-description="Buat reservasi baru.">
                <template #header>
                    <Link :href="route('reservations.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Reservasi</span></Link>
                </template>
                <template #cell-status_label="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('reservations.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('reservations.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus" message="Yakin ingin menghapus reservasi ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
