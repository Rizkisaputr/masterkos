<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDateTime } from '@/Utils/date';

const props = defineProps({ maintenanceRequests: Object, filters: Object, properties: Array, stats: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'request_number', label: 'No. Tiket', sortable: true },
    { key: 'title', label: 'Judul', sortable: false },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'priority_label', label: 'Prioritas', sortable: false },
    { key: 'status_label', label: 'Status', sortable: false },
    { key: 'reported_at', label: 'Dilaporkan', sortable: true },
];
const meta = computed(() => { if (!props.maintenanceRequests?.data) return null; const { data: _, ...rest } = props.maintenanceRequests; return rest; });
const rows = computed(() => (props.maintenanceRequests?.data || []).map(m => ({
    id: m.id, request_number: m.request_number || '-', title: m.title, property_name: m.property?.name || '-', priority: m.priority, priority_label: m.priority || '-', status: m.status, status_label: m.status || '-', reported_at: formatDateTime(m.reported_at),
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('maintenance-requests.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('maintenance-requests.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('maintenance-requests.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('maintenance-requests.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Perawatan">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <Card><div class="text-center"><p class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats?.total || 0 }}</p><p class="text-sm text-gray-500 dark:text-gray-400">Total</p></div></Card>
            <Card><div class="text-center"><p class="text-2xl font-bold text-yellow-600">{{ stats?.open || 0 }}</p><p class="text-sm text-gray-500 dark:text-gray-400">Terbuka</p></div></Card>
            <Card><div class="text-center"><p class="text-2xl font-bold text-green-600">{{ stats?.completed || 0 }}</p><p class="text-sm text-gray-500 dark:text-gray-400">Selesai</p></div></Card>
            <Card><div class="text-center"><p class="text-2xl font-bold text-red-600">{{ stats?.urgent || 0 }}</p><p class="text-sm text-gray-500 dark:text-gray-400">Urgent</p></div></Card>
        </div>
        <Card>
            <DataTable title="Data Perawatan" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada perawatan" empty-description="Buat permintaan perawatan baru.">
                <template #header>
                    <Link :href="route('maintenance-requests.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Buat Permintaan</span></Link>
                </template>
                <template #cell-priority_label="{ row }"><Badge :type="row.priority" /></template>
                <template #cell-status_label="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('maintenance-requests.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('maintenance-requests.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus" message="Yakin ingin menghapus permintaan perawatan ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
