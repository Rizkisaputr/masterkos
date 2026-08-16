<script setup>
import { router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Pagination from '@/Components/Pagination.vue';
defineProps({ tenants: Object, summary: Object });
const page = (value) => router.get(route('reports.tenants'), { page: value }, { preserveState: true });
</script>
<template><DashboardLayout title="Laporan Penghuni">
  <div class="grid gap-4 sm:grid-cols-4"><Card title="Total Penghuni" :value="summary.total"/><Card title="Aktif" :value="summary.active" color="green"/><Card title="Akan Masuk" :value="summary.incoming"/><Card title="Akan Keluar" :value="summary.will_leave" color="yellow"/></div>
  <Card title="Laporan Penghuni" description="Rekap data dan aktivitas penghuni" class="mt-6"><div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700"><thead><tr><th>Nama</th><th>Status</th><th class="text-right">Kontrak</th><th class="text-right">Tagihan</th><th class="text-right">Pembayaran</th></tr></thead><tbody><tr v-for="item in tenants.data" :key="item.id"><td>{{ item.name }}</td><td>{{ item.status }}</td><td class="text-right">{{ item.rental_contracts_count }}</td><td class="text-right">{{ item.bills_count }}</td><td class="text-right">{{ item.payments_count }}</td></tr><tr v-if="!tenants.data.length"><td colspan="5" class="py-8 text-center">Belum ada data penghuni.</td></tr></tbody></table></div><Pagination class="mt-4" :meta="tenants" @page-change="page"/></Card>
</DashboardLayout></template>
<style scoped>th,td{@apply px-3 py-2 text-sm text-left text-gray-700 dark:text-gray-300}th{@apply text-xs uppercase text-gray-500}</style>
