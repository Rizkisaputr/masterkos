<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ checkOuts: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'tenant_name', label: 'Penghuni', sortable: true },
    { key: 'room_name', label: 'Kamar', sortable: true },
    { key: 'check_out_at', label: 'Waktu Check-out', sortable: true },
    { key: 'handled_by_name', label: 'Ditangani Oleh', sortable: false },
];

const meta = computed(() => { if (!props.checkOuts?.data) return null; const { data: _, ...rest } = props.checkOuts; return rest; });
const rows = computed(() => (props.checkOuts?.data || []).map(c => ({
    id: c.id,
    tenant_name: c.tenant?.name || '-',
    room_name: c.room?.name || c.room?.code || '-',
    check_out_at: c.check_out_at || '-',
    handled_by_name: c.handled_by?.name || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('check-outs.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('check-outs.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('check-outs.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('check-outs.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Check-out">
        <Card>
            <DataTable title="Data Check-out" description="Riwayat check-out penghuni" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada check-out" empty-description="Lakukan check-out penghuni.">
                <template #header>
                    <Link :href="route('check-outs.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Check-out Baru</span></Link>
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('check-outs.show', row.id)" class="text-blue-600 hover:text-blue-800 dark:text-blue-400"><Eye class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800 dark:text-red-400"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Check-out" message="Apakah Anda yakin ingin menghapus data check-out ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
