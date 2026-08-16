<script setup>
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import { Download } from '@lucide/vue';

const props = defineProps({ monthlyIncome: Array, monthlyExpense: Array });

const formatPrice = (val) => val ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val) : 'Rp0';

const exportExcel = () => window.open(route('reports.export.excel', { type: 'financial' }), '_blank');
const exportPdf = () => window.open(route('reports.export.pdf', { type: 'financial' }), '_blank');

const periods = [...new Set([...props.monthlyIncome.map(i => i.year + '-' + String(i.month).padStart(2, '0')), ...props.monthlyExpense.map(e => e.year + '-' + String(e.month).padStart(2, '0'))])].sort().reverse();

const tableRows = periods.map(p => {
    const [year, month] = p.split('-');
    const inc = props.monthlyIncome.find(i => i.year == year && i.month == month);
    const exp = props.monthlyExpense.find(e => e.year == year && e.month == month);
    const income = inc ? parseFloat(inc.total) : 0;
    const expense = exp ? parseFloat(exp.total) : 0;
    const net = income - expense;
    return { period: p, income, expense, net };
});
</script>

<template>
    <DashboardLayout title="Laporan Keuangan">
        <Card title="Laporan Keuangan" description="Rekapitulasi pemasukan dan pengeluaran">
            <div class="mb-4 flex flex-wrap justify-end gap-2">
                <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700" @click="exportExcel">
                    <Download class="h-4 w-4" /> Ekspor Excel
                </button>
                <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700" @click="exportPdf">
                    <Download class="h-4 w-4" /> Ekspor PDF
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Periode</th><th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Pemasukan</th><th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Pengeluaran</th><th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Bersih</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="row in tableRows" :key="row.period" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-3 py-2 text-sm font-medium text-gray-900 dark:text-white">{{ row.period }}</td>
                            <td class="px-3 py-2 text-sm text-right text-green-600 font-medium">{{ formatPrice(row.income) }}</td>
                            <td class="px-3 py-2 text-sm text-right text-red-600 font-medium">{{ formatPrice(row.expense) }}</td>
                            <td class="px-3 py-2 text-sm text-right font-medium" :class="row.net >= 0 ? 'text-green-600' : 'text-red-600'">{{ formatPrice(row.net) }}</td>
                        </tr>
                        <tr v-if="tableRows.length === 0">
                            <td colspan="4" class="px-3 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Belum ada data keuangan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </DashboardLayout>
</template>
