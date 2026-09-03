<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import VueApexCharts from 'vue3-apexcharts';
import { Building2, DoorOpen, Users, Wallet, FileWarning, Clock, Banknote, Wrench } from '@lucide/vue';

const props = defineProps({
    stats: Object,
    monthlyData: Array,
    roomDistribution: Object,
    maintenanceByPriority: Object,
    upcomingContracts: Array,
    recentPayments: Array,
});

const page = usePage();
const user = page.props.auth?.user;

const formatPrice = (val) => val !== null && val !== undefined
    ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)
    : '-';

const statCards = computed(() => [
    { label: 'Properti', value: props.stats?.total_properties || 0, icon: Building2, color: 'text-blue-600', bg: 'bg-blue-100 dark:bg-blue-900/30' },
    { label: 'Kamar Terisi', value: `${props.stats?.occupied_rooms || 0}/${props.stats?.total_rooms || 0} (${props.stats?.occupancy_rate || 0}%)`, icon: DoorOpen, color: 'text-green-600', bg: 'bg-green-100 dark:bg-green-900/30' },
    { label: 'Penghuni Aktif', value: props.stats?.active_tenants || 0, icon: Users, color: 'text-purple-600', bg: 'bg-purple-100 dark:bg-purple-900/30' },
    { label: 'Pendapatan Bulan Ini', value: formatPrice(props.stats?.monthly_income || 0), icon: Wallet, color: 'text-emerald-600', bg: 'bg-emerald-100 dark:bg-emerald-900/30' },
    { label: 'Tagihan Tertunda', value: props.stats?.pending_bills || 0, icon: FileWarning, color: 'text-orange-600', bg: 'bg-orange-100 dark:bg-orange-900/30' },
    { label: 'Tagihan Overdue', value: props.stats?.overdue_bills || 0, icon: Clock, color: 'text-red-600', bg: 'bg-red-100 dark:bg-red-900/30' },
    { label: 'Pembayaran Pending', value: props.stats?.pending_payments || 0, icon: Banknote, color: 'text-yellow-600', bg: 'bg-yellow-100 dark:bg-yellow-900/30' },
    { label: 'Perawatan Terbuka', value: props.stats?.open_maintenance || 0, icon: Wrench, color: 'text-indigo-600', bg: 'bg-indigo-100 dark:bg-indigo-900/30' },
]);

const chartOptions = computed(() => ({
    chart: { type: 'bar', height: 350, toolbar: { show: false }, parentHeightOffset: 0 },
    plotOptions: { bar: { horizontal: false, columnWidth: '55%', borderRadius: 4 } },
    dataLabels: { enabled: false },
    stroke: { show: true, width: 2, colors: ['transparent'] },
    xaxis: { categories: props.monthlyData?.map(d => d.month) || [] },
    yaxis: { labels: { formatter: (v) => 'Rp' + (v / 1000).toFixed(0) + 'rb' } },
    fill: { opacity: 1 },
    colors: ['#10B981', '#EF4444'],
    legend: { position: 'top' },
    tooltip: { y: { formatter: (v) => formatPrice(v) } },
    responsive: [{ breakpoint: 640, options: { chart: { height: 280 }, legend: { position: 'bottom' }, xaxis: { labels: { rotate: -45, hideOverlappingLabels: true } } } }],
}));

const chartSeries = computed(() => [
    { name: 'Pemasukan', data: props.monthlyData?.map(d => d.income) || [] },
    { name: 'Pengeluaran', data: props.monthlyData?.map(d => d.expense) || [] },
]);

const roomChartOptions = computed(() => ({
    chart: { type: 'donut', height: 350 },
    labels: Object.keys(props.roomDistribution || {}).map(k => k.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())),
    colors: ['#10B981', '#F59E0B', '#EF4444', '#6B7280', '#3B82F6'],
    legend: { position: 'bottom' },
    responsive: [{ breakpoint: 480, options: { chart: { width: 200 }, legend: { position: 'bottom' } } }],
    plotOptions: { pie: { donut: { labels: { show: true, total: { show: true, label: 'Total', formatter: () => Object.values(props.roomDistribution || {}).reduce((a, b) => a + b, 0).toString() } } } } },
}));

const roomChartSeries = computed(() => Object.values(props.roomDistribution || {}));

const statusColor = (status) => {
    const map = { draft: 'gray', unpaid: 'warning', partial: 'info', paid: 'success', overdue: 'danger', cancelled: 'gray', active: 'success', pending: 'warning', verified: 'success', rejected: 'danger' };
    return map[status] || 'gray';
};
</script>

<template>
    <DashboardLayout title="Dashboard">
        <div class="space-y-6">
            <!-- Welcome -->
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Selamat Datang, {{ user?.name }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">Berikut ringkasan data kos Anda.</p>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div v-for="card in statCards" :key="card.label" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 flex items-center space-x-4">
                    <div :class="card.bg" class="p-3 rounded-lg"><component :is="card.icon" :class="card.color" class="h-6 w-6" /></div>
                    <div><p class="text-sm text-gray-500 dark:text-gray-400">{{ card.label }}</p><p class="text-xl font-bold text-gray-900 dark:text-white">{{ card.value }}</p></div>
                </div>
            </div>

            <!-- Charts -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Pendapatan & Pengeluaran" description="6 bulan terakhir">
                    <div class="min-w-0 overflow-hidden"><VueApexCharts width="100%" :options="chartOptions" :series="chartSeries" type="bar" height="350" /></div>
                </Card>
                <Card title="Status Kamar" description="Distribusi status kamar">
                    <div class="min-w-0 overflow-hidden"><VueApexCharts width="100%" :options="roomChartOptions" :series="roomChartSeries" type="donut" height="350" /></div>
                </Card>
            </div>

            <!-- Tables -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Kontrak Akan Berakhir" description="30 hari ke depan">
                    <div v-if="upcomingContracts?.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Penghuni</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Properti</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Berakhir</th></tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="c in upcomingContracts" :key="c.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ c.tenant?.name || '-' }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-500">{{ c.property?.name || '-' }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-500">{{ c.end_date || 'Tidak ditentukan' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-sm text-gray-500 py-4 text-center">Tidak ada kontrak yang akan berakhir.</p>
                </Card>
                <Card title="Pembayaran Terbaru" description="5 transaksi terakhir">
                    <div v-if="recentPayments?.length" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Penghuni</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jumlah</th><th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th></tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="p in recentPayments" :key="p.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-3 py-2 text-sm text-gray-900 dark:text-white">{{ p.tenant?.name || '-' }}</td>
                                    <td class="px-3 py-2 text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(p.amount) }}</td>
                                    <td class="px-3 py-2"><Badge :type="p.status" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-sm text-gray-500 py-4 text-center">Belum ada pembayaran.</p>
                </Card>
            </div>
        </div>
    </DashboardLayout>
</template>
