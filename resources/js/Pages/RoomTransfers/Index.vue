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

const props = defineProps({ transfers: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'contract_number', label: 'No. Kontrak', sortable: true },
    { key: 'tenant_name', label: 'Penghuni', sortable: true },
    { key: 'from_room', label: 'Dari Kamar', sortable: false },
    { key: 'to_room', label: 'Ke Kamar', sortable: false },
    { key: 'transfer_date', label: 'Tanggal Transfer', sortable: true },
    { key: 'created_at', label: 'Diajukan', sortable: true },
    { key: 'status', label: 'Status', sortable: false },
];

const rows = computed(() => (props.transfers?.data || []).map(t => ({
    id: t.id,
    contract_number: t.rental_contract?.contract_number || '-',
    tenant_name: t.rental_contract?.tenant?.name || '-',
    from_room: t.from_room?.name || t.from_room?.code || '-',
    to_room: t.to_room?.name || t.to_room?.code || '-',
    transfer_date: t.transfer_date || '-',
    created_at: formatDateTime(t.created_at),
    status: t.status,
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('room-transfers.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('room-transfers.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('room-transfers.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('room-transfers.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Transfer Kamar">
        <Card>
            <DataTable title="Transfer Kamar" description="Kelola transfer/penempatan ulang kamar penghuni" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada transfer kamar" empty-description="Tambahkan transfer kamar baru.">
                <template #header>
                    <Link :href="route('room-transfers.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Transfer</span></Link>
                </template>
                <template #cell-status="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('room-transfers.show', row.id)" class="text-blue-600 hover:text-blue-800 dark:text-blue-400"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('room-transfers.edit', row.id)" class="text-yellow-600 hover:text-yellow-800 dark:text-yellow-400"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800 dark:text-red-400"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Transfer" message="Apakah Anda yakin ingin menghapus transfer kamar ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
