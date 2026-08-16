<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Plus, Eye, Pencil, Trash2 } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import DataTable from '@/Components/DataTable.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ readings: Object, filters: Object });
const searchValue = ref(props.filters?.search || '');
const deleteId = ref(null);
const columns = [
    { key: 'period', label: 'Periode' }, { key: 'type', label: 'Jenis' },
    { key: 'room', label: 'Kamar' }, { key: 'tenant', label: 'Penghuni' },
    { key: 'usage', label: 'Pemakaian' }, { key: 'rate', label: 'Tarif' }, { key: 'total', label: 'Total' },
];
const money = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
const rows = computed(() => (props.readings?.data || []).map(item => ({
    id: item.id, period: item.period, type: item.reading_type === 'electricity' ? 'Listrik' : 'Air',
    room: item.room?.name || item.room?.code || '-', tenant: item.tenant?.name || '-',
    usage: Number(item.usage || 0).toLocaleString('id-ID'), rate: money(item.rate), total: money(item.total_cost),
})));
const meta = computed(() => { const { data, ...meta } = props.readings || {}; return meta; });
function search(value) { searchValue.value = value; router.get(route('meter-readings.index'), { search: value }, { preserveState: true, replace: true }); }
function remove() { router.delete(route('meter-readings.destroy', deleteId.value), { onSuccess: () => deleteId.value = null }); }
</script>

<template>
    <DashboardLayout title="Meter Listrik & Air">
        <Card>
            <DataTable title="Meter Listrik & Air" description="Kelola pencatatan meter kamar" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="search" @page-change="page => router.get(route('meter-readings.index'), { page, search: searchValue })">
                <template #header><Link :href="route('meter-readings.create')" class="btn-primary inline-flex items-center gap-1"><Plus class="h-4 w-4" />Tambah Pencatatan</Link></template>
                <template #actions="{ row }"><div class="flex gap-2"><Link :href="route('meter-readings.show', row.id)" class="text-blue-600"><Eye class="h-4 w-4" /></Link><Link :href="route('meter-readings.edit', row.id)" class="text-yellow-600"><Pencil class="h-4 w-4" /></Link><button class="text-red-600" @click="deleteId = row.id"><Trash2 class="h-4 w-4" /></button></div></template>
            </DataTable>
        </Card>
        <ConfirmDialog v-if="deleteId" title="Hapus Pencatatan" message="Apakah Anda yakin ingin menghapus data ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="remove" @cancel="deleteId = null" />
    </DashboardLayout>
</template>
