<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ payments: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const formatPrice = (val) => val ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';

const columns = [
    { key: 'payment_number', label: 'No. Pembayaran', sortable: true },
    { key: 'tenant_name', label: 'Penghuni', sortable: false },
    { key: 'bill_number', label: 'Tagihan', sortable: false },
    { key: 'amount_label', label: 'Jumlah', sortable: false },
    { key: 'payment_date', label: 'Tanggal Bayar', sortable: true },
    { key: 'status_label', label: 'Status', sortable: false },
];
const meta = computed(() => { if (!props.payments?.data) return null; const { data: _, ...rest } = props.payments; return rest; });
const rows = computed(() => (props.payments?.data || []).map(p => ({
    id: p.id, payment_number: p.payment_number || '-', tenant_name: p.tenant?.name || '-',
    bill_number: p.bill?.bill_number || '-', amount_label: formatPrice(p.amount),
    payment_date: p.payment_date || '-', status: p.status, status_label: p.status || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('payments.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('payments.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('payments.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('payments.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Pembayaran">
        <Card>
            <DataTable title="Data Pembayaran" description="Kelola pembayaran penghuni" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada pembayaran" empty-description="Catat pembayaran baru.">
                <template #header>
                    <Link :href="route('payments.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Catat Pembayaran</span></Link>
                </template>
                <template #cell-status_label="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('payments.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('payments.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus" message="Yakin ingin menghapus pembayaran ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
