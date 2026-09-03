<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ rentalContracts: Object, filters: Object, incompleteBillingScheduleCount: Number });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'contract_number', label: 'No. Kontrak', sortable: true },
    { key: 'tenant_name', label: 'Penghuni', sortable: true },
    { key: 'property_name', label: 'Properti', sortable: true },
    { key: 'start_date', label: 'Mulai', sortable: true },
    { key: 'end_date', label: 'Berakhir', sortable: true },
    { key: 'rental_price_label', label: 'Harga Sewa', sortable: false },
    { key: 'status_label', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.rentalContracts?.data) return null; const { data: _, ...rest } = props.rentalContracts; return rest; });
const rows = computed(() => (props.rentalContracts?.data || []).map(c => ({
    id: c.id,
    contract_number: c.contract_number || '-',
    tenant_name: c.tenant?.name || '-',
    property_name: c.property?.name || '-',
    start_date: c.start_date || '-',
    end_date: c.end_date || 'Tidak ditentukan',
    rental_price_label: c.rental_price ? 'Rp ' + Number(c.rental_price).toLocaleString('id-ID') : '-',
    status: c.status,
    status_label: c.status || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('rental-contracts.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('rental-contracts.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('rental-contracts.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('rental-contracts.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Kontrak Sewa">
        <div v-if="incompleteBillingScheduleCount" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">
            <span class="font-semibold">{{ incompleteBillingScheduleCount }} kontrak aktif belum memiliki jadwal tagihan lengkap.</span>
            <Link :href="route('rental-contracts.index', {billing_schedule: 'incomplete'})" class="ml-2 underline">Tinjau kontrak</Link>
        </div>
        <Card>
            <DataTable title="Data Kontrak Sewa" description="Kelola kontrak sewa penghuni" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada kontrak sewa" empty-description="Tambahkan kontrak sewa baru.">
                <template #header>
                    <Link :href="route('rental-contracts.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Kontrak</span></Link>
                </template>
                <template #cell-status_label="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('rental-contracts.show', row.id)" class="text-blue-600 hover:text-blue-800 dark:text-blue-400"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('rental-contracts.edit', row.id)" class="text-yellow-600 hover:text-yellow-800 dark:text-yellow-400"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800 dark:text-red-400"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Kontrak" message="Apakah Anda yakin ingin menghapus kontrak ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
