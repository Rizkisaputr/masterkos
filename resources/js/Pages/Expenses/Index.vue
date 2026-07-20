<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ expenses: Object, filters: Object, properties: Array, categories: Array });
const deleteId = ref(null);
const showDeleteModal = ref(false);
const searchValue = ref(props.filters?.search || '');

const formatPrice = (val) => val !== null && val !== undefined ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : '-';

const columns = [
    { key: 'expense_number', label: 'No. Pengeluaran', sortable: true },
    { key: 'description', label: 'Deskripsi', sortable: false },
    { key: 'category_name', label: 'Kategori', sortable: false },
    { key: 'property_name', label: 'Properti', sortable: false },
    { key: 'amount_label', label: 'Jumlah', sortable: false },
    { key: 'expense_date', label: 'Tanggal', sortable: true },
    { key: 'recipient', label: 'Penerima', sortable: false },
];
const meta = computed(() => { if (!props.expenses?.data) return null; const { data: _, ...rest } = props.expenses; return rest; });
const rows = computed(() => (props.expenses?.data || []).map(e => ({
    id: e.id, expense_number: e.expense_number || '-', description: e.description || '-',
    category_name: e.expenseCategory?.name || '-', property_name: e.property?.name || '-',
    amount_label: formatPrice(e.amount), expense_date: e.expense_date || '-',
    recipient: e.recipient || '-',
})));

function confirmDelete(id) { deleteId.value = id; showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('expenses.destroy', deleteId.value), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; deleteId.value = null; } }); }
function handleSearch(val) { searchValue.value = val; router.get(route('expenses.index'), { search: val }, { preserveState: true, replace: true }); }
function handlePageChange(page) { router.get(route('expenses.index'), { page, search: searchValue.value }, { preserveState: true, replace: true }); }
function handleSort(field, direction) { router.get(route('expenses.index'), { sort_field: field, sort_direction: direction }, { preserveState: true, replace: true }); }
function handleFilterChange(key, val) { router.get(route('expenses.index'), { [key]: val, search: searchValue.value }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Pengeluaran">
        <Card>
            <DataTable title="Data Pengeluaran" description="Kelola pengeluaran properti" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="handleSearch" @page-change="handlePageChange" @sort="handleSort" empty-title="Belum ada pengeluaran" empty-description="Catat pengeluaran baru.">
                <template #header>
                    <Link :href="route('expenses.create')" class="btn-primary inline-flex items-center space-x-1"><Plus class="h-4 w-4" /><span>Catat Pengeluaran</span></Link>
                </template>
                <template #filters>
                    <select @change="handleFilterChange('property_id', $event.target.value)" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-700 dark:text-gray-300">
                        <option value="">Semua Properti</option>
                        <option v-for="p in (properties || [])" :key="p.id" :value="p.id" :selected="filters?.property_id == p.id">{{ p.name }}</option>
                    </select>
                    <select @change="handleFilterChange('category_id', $event.target.value)" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-700 dark:text-gray-300">
                        <option value="">Semua Kategori</option>
                        <option v-for="c in (categories || [])" :key="c.id" :value="c.id" :selected="filters?.category_id == c.id">{{ c.name }}</option>
                    </select>
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center space-x-2">
                        <Link :href="route('expenses.show', row.id)" class="text-blue-600 hover:text-blue-800"><Eye class="h-4 w-4" /></Link>
                        <Link :href="route('expenses.edit', row.id)" class="text-yellow-600 hover:text-yellow-800"><Pencil class="h-4 w-4" /></Link>
                        <button @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800"><Trash2 class="h-4 w-4" /></button>
                    </div>
                </template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="showDeleteModal" title="Hapus Pengeluaran" message="Apakah Anda yakin ingin menghapus pengeluaran ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
    </DashboardLayout>
</template>
