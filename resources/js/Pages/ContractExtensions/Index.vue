<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDateTime } from '@/Utils/date';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ extensions: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'contract_number', label: 'No. Kontrak', sortable: true },
    { key: 'tenant_name', label: 'Penghuni', sortable: true },
    { key: 'previous_end_date', label: 'Tgl. Berakhir', sortable: true },
    { key: 'new_end_date', label: 'Tgl. Baru', sortable: true },
    { key: 'duration_label', label: 'Durasi', sortable: false },
    { key: 'price_label', label: 'Harga Sewa', sortable: false },
    { key: 'created_at', label: 'Diajukan', sortable: true },
    { key: 'status', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.extensions?.data) return null; const { data: _, ...rest } = props.extensions; return rest; });
const rows = computed(() => (props.extensions?.data || []).map(e => ({
    id: e.id,
    contract_number: e.rental_contract?.contract_number || '-',
    tenant_name: e.rental_contract?.tenant?.name || '-',
    previous_end_date: e.previous_end_date || '-',
    new_end_date: e.new_end_date || '-',
    duration_label: e.extension_duration ? e.extension_duration + ' bulan' : '-',
    price_label: e.new_price ? 'Rp ' + Number(e.new_price).toLocaleString('id-ID') : '-',
    created_at: formatDateTime(e.created_at),
    status: e.status,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('contract-extensions.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('contract-extensions.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('contract-extensions.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('contract-extensions.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Perpanjangan Sewa">
        <Card>
            <DataTable title="Perpanjangan Sewa" description="Kelola perpanjangan kontrak sewa" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada perpanjangan" empty-description="Tambahkan perpanjangan sewa baru.">
                <template #header>
                    <Link :href="route('contract-extensions.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Perpanjangan</span></Link>
                </template>
                <template #cell-status="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('contract-extensions.show', row.id)" class="text-blue-600 hover:text-blue-800 dark:text-blue-400"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('contract-extensions.edit', row.id)" class="text-yellow-600 hover:text-yellow-800 dark:text-yellow-400"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800 dark:text-red-400"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Perpanjangan" message="Apakah Anda yakin ingin menghapus perpanjangan sewa ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
