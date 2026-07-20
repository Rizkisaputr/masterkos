<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ deposits: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const formatPrice = (val) => val !== null && val !== undefined ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';

const columns = [
    { key: 'deposit_number', label: 'No. Deposit', sortable: true },
    { key: 'tenant_name', label: 'Penghuni', sortable: false },
    { key: 'room_name', label: 'Kamar', sortable: false },
    { key: 'amount_label', label: 'Jumlah', sortable: false },
    { key: 'received_date', label: 'Tgl. Diterima', sortable: true },
    { key: 'status_label', label: 'Status', sortable: false },
];
const meta = computed(() => { if (!props.deposits?.data) return null; const { data: _, ...rest } = props.deposits; return rest; });
const rows = computed(() => (props.deposits?.data || []).map(d => ({
    id: d.id, deposit_number: d.deposit_number || '-', tenant_name: d.tenant?.name || '-',
    room_name: d.room?.name || d.room?.code || '-', amount_label: formatPrice(d.amount),
    received_date: d.received_date || '-', status: d.status, status_label: d.status || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('deposits.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('deposits.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('deposits.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('deposits.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Deposit">
        <Card>
            <DataTable title="Data Deposit" description="Kelola deposit penghuni" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada deposit" empty-description="Catat deposit baru.">
                <template #header>
                    <Link :href="route('deposits.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Deposit</span></Link>
                </template>
                <template #cell-status_label="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('deposits.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('deposits.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Deposit" message="Apakah Anda yakin ingin menghapus deposit ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
