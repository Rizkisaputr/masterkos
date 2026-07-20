<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, FileText } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';

const props = defineProps({ properties: Array, summary: Object });

const columns = [
    { key: 'name', label: 'Properti', sortable: false },
    { key: 'rooms_count', label: 'Total Kamar', sortable: false },
    { key: 'occupied_count', label: 'Terisi', sortable: false },
    { key: 'available_count', label: 'Tersedia', sortable: false },
    { key: 'rate', label: 'Tingkat Hunian', sortable: false },
];

const rows = props.properties?.map(p => {
    const rate = p.rooms_count > 0 ? ((p.occupied_count / p.rooms_count) * 100).toFixed(1) : 0;
    return {
        id: p.id, name: p.name, rooms_count: p.rooms_count || 0, occupied_count: p.occupied_count || 0,
        available_count: (p.rooms_count || 0) - (p.occupied_count || 0), rate: rate + '%', _rate: parseFloat(rate),
    };
}) || [];

function exportExcel() { window.open(route('reports.export.excel', { type: 'occupancy' }), '_blank'); }
function exportPdf() { window.open(route('reports.export.pdf', { type: 'occupancy' }), '_blank'); }
</script>

<template>
    <DashboardLayout title="Laporan Tingkat Hunian">
        <div class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <Card><div class="text-center"><p class="text-2xl font-bold text-gray-900 dark:text-white">{{ summary?.total_rooms || 0 }}</p><p class="text-sm text-gray-500">Total Kamar</p></div></Card>
                <Card><div class="text-center"><p class="text-2xl font-bold text-green-600">{{ summary?.occupied || 0 }}</p><p class="text-sm text-gray-500">Terisi</p></div></Card>
                <Card><div class="text-center"><p class="text-2xl font-bold text-yellow-600">{{ summary?.available || 0 }}</p><p class="text-sm text-gray-500">Tersedia</p></div></Card>
                <Card><div class="text-center"><p class="text-2xl font-bold text-blue-600">{{ summary?.occupancy_rate || 0 }}%</p><p class="text-sm text-gray-500">Tingkat Hunian</p></div></Card>
            </div>
            <Card>
                <div class="flex items-center justify-between mb-4">
                    <div><h3 class="text-lg font-semibold text-gray-900 dark:text-white">Tingkat Hunian per Properti</h3><p class="text-sm text-gray-500">Rekapitulasi hunian kamar</p></div>
                    <div class="flex items-center space-x-2">
                        <button @click="exportExcel" class="btn-secondary inline-flex items-center space-x-1"><FileSpreadsheet class="h-4 w-4" /><span>Excel</span></button>
                        <button @click="exportPdf" class="btn-secondary inline-flex items-center space-x-1"><FileText class="h-4 w-4" /><span>PDF</span></button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Properti</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Total Kamar</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Terisi</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tersedia</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tingkat Hunian</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="row in rows" :key="row.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-3 py-2 text-sm font-medium text-gray-900 dark:text-white">{{ row.name }}</td>
                                <td class="px-3 py-2 text-sm text-gray-500">{{ row.rooms_count }}</td>
                                <td class="px-3 py-2 text-sm text-green-600 font-medium">{{ row.occupied_count }}</td>
                                <td class="px-3 py-2 text-sm text-yellow-600 font-medium">{{ row.available_count }}</td>
                                <td class="px-3 py-2"><Badge :type="row._rate >= 80 ? 'success' : row._rate >= 50 ? 'warning' : 'danger'">{{ row.rate }}</Badge></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </div>
    </DashboardLayout>
</template>
