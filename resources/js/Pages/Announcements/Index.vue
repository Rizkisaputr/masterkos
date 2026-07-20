<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ announcements: Object, filters: Object });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const columns = [
    { key: 'title', label: 'Judul', sortable: true },
    { key: 'target_type_label', label: 'Target', sortable: false },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'published_at', label: 'Tanggal Terbit', sortable: true },
    { key: 'expired_at', label: 'Tanggal Berakhir', sortable: true },
    { key: 'is_active', label: 'Status', sortable: false },
];

const meta = computed(() => { if (!props.announcements?.data) return null; const { data: _, ...rest } = props.announcements; return rest; });
const rows = computed(() => (props.announcements?.data || []).map(a => ({
    id: a.id, title: a.title, target_type_label: a.target_type_label,
    property_name: a.property?.name || '-',
    published_at: a.published_at || '-', expired_at: a.expired_at || '-',
    is_active: a.is_active, is_active_label: a.is_active ? 'Aktif' : 'Nonaktif',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('announcements.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('announcements.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('announcements.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('announcements.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Pengumuman">
        <Card>
            <DataTable title="Pengumuman" description="Kelola pengumuman kos" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada pengumuman" empty-description="Buat pengumuman untuk properti Anda.">
                <template #header>
                    <Link :href="route('announcements.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Tambah Pengumuman</span></Link>
                </template>
                <template #cell-is_active="{ row }">
                    <Badge :type="row.is_active ? 'active' : 'inactive'" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('announcements.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('announcements.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Pengumuman" message="Apakah Anda yakin ingin menghapus pengumuman ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
