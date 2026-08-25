<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Trash2, Download } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDateTime } from '@/Utils/date';
import DataTable from '@/Components/DataTable.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ documents: Object, filters: Object, documentTypes: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'document_type_label', label: 'Jenis', sortable: true },
    { key: 'document_number', label: 'Nomor Dokumen', sortable: false },
    { key: 'tenant.name', label: 'Penghuni', sortable: false },
    { key: 'created_at', label: 'Tanggal Upload', sortable: true },
];
const meta = computed(() => { if (!props.documents?.data) return null; const { data: _, ...rest } = props.documents; return rest; });
const rows = computed(() => (props.documents?.data || []).map(d => ({
    id: d.id,
    document_type: d.document_type,
    document_type_label: d.document_type_label || '-',
    document_number: d.document_number || '-',
    tenant: d.tenant,
    created_at: formatDateTime(d.created_at),
    has_file: Boolean(d.file_path),
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('tenant-documents.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('tenant-documents.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('tenant-documents.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('tenant-documents.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
function downloadFile(id) { window.open(route('tenant-documents.download', id), '_blank'); }
</script>

<template>
    <DashboardLayout title="Dokumen Penghuni">
        <Card>
            <DataTable title="Dokumen Penghuni" description="Kelola dokumen penghuni kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada dokumen" empty-description="Tambahkan dokumen penghuni baru.">
                <template #header>
                    <Link :href="route('tenant-documents.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Dokumen</span></Link>
                </template>
                <template #cell-document_type_label="{ row }"><span class="inline-flex rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">{{ row.document_type_label }}</span></template>
                <template #cell-tenant.name="{ row }">
                    <span v-if="row.tenant">{{ row.tenant.name }}</span>
                    <span v-else>-</span>
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <button v-if="row.has_file" @click="downloadFile(row.id)" class="text-blue-600 hover:text-blue-800" title="Unduh">
                            <Download class="h-4 w-4" />
                        </button>
                        <Link :href="route('tenant-documents.show', row.id)" class="text-green-600 hover:text-green-800"><Eye class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Dokumen" message="Yakin ingin menghapus dokumen ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
