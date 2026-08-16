<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Eye, FileWarning, Users, Wallet } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';

const props = defineProps({ arrears: Object, summary: Object, filters: Object, properties: Array });
const searchValue = ref(props.filters?.search || '');
const money = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0));
const columns = [
    { key: 'bill_number', label: 'No. Tagihan' }, { key: 'tenant', label: 'Penghuni' },
    { key: 'room', label: 'Kamar' }, { key: 'due_date', label: 'Jatuh Tempo' },
    { key: 'days', label: 'Terlambat' }, { key: 'remaining', label: 'Sisa Tagihan' }, { key: 'status', label: 'Status' },
];
const rows = computed(() => (props.arrears?.data || []).map(item => ({
    id: item.id, bill_number: item.bill_number, tenant: item.tenant?.name || '-',
    room: item.room?.name || item.room?.code || '-', due_date: item.due_date,
    days: Math.max(0, Math.floor((Date.now() - new Date(item.due_date).getTime()) / 86400000)) + ' hari',
    remaining: money(item.remaining_amount), status: item.status,
})));
const meta = computed(() => { const { data, ...meta } = props.arrears || {}; return meta; });
function reload(extra = {}) { router.get(route('arrears.index'), { search: searchValue.value, property_id: props.filters?.property_id, ...extra }, { preserveState: true, replace: true }); }
</script>

<template>
    <DashboardLayout title="Tunggakan">
        <div class="space-y-6">
            <div class="grid gap-4 md:grid-cols-3">
                <Card><div class="flex items-center gap-3"><FileWarning class="h-8 w-8 text-red-500"/><div><p class="text-sm text-gray-500">Tagihan Menunggak</p><p class="text-2xl font-bold dark:text-white">{{ summary?.count || 0 }}</p></div></div></Card>
                <Card><div class="flex items-center gap-3"><Users class="h-8 w-8 text-orange-500"/><div><p class="text-sm text-gray-500">Penghuni Menunggak</p><p class="text-2xl font-bold dark:text-white">{{ summary?.tenants || 0 }}</p></div></div></Card>
                <Card><div class="flex items-center gap-3"><Wallet class="h-8 w-8 text-red-500"/><div><p class="text-sm text-gray-500">Total Tunggakan</p><p class="text-2xl font-bold dark:text-white">{{ money(summary?.total) }}</p></div></div></Card>
            </div>
            <Card>
                <DataTable title="Daftar Tunggakan" description="Tagihan yang melewati tanggal jatuh tempo dan masih memiliki sisa pembayaran" :columns="columns" :rows="rows" :meta="meta" :search-value="searchValue" @update:search-value="value => { searchValue = value; reload(); }" @page-change="page => reload({ page })">
                    <template #filters><select class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200" @change="reload({ property_id: $event.target.value })"><option value="">Semua Properti</option><option v-for="property in properties" :key="property.id" :value="property.id" :selected="filters?.property_id == property.id">{{ property.name }}</option></select></template>
                    <template #cell-status="{ row }"><Badge :type="row.status" /></template>
                    <template #actions="{ row }"><Link :href="route('bills.show', row.id)" class="text-blue-600"><Eye class="h-4 w-4" /></Link></template>
                </DataTable>
            </Card>
        </div>
    </DashboardLayout>
</template>
