<script setup>
import { Link } from '@inertiajs/vue3';
import { CalendarDays, ChevronRight, House, Megaphone } from '@lucide/vue';
import TenantPortalLayout from '@/Layouts/TenantPortalLayout.vue';
import PortalCard from '@/Components/TenantPortal/PortalCard.vue';
import Badge from '@/Components/Badge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { dueLabel, formatCurrency, formatDate } from '@/Utils/portal.js';

defineProps({ tenant: Object, contract: Object, room: Object, nextBill: Object, billPreview: Object, lastPayment: Object, announcements: Array, unreadNotificationCount: Number });
</script>
<template>
<TenantPortalLayout title="Dashboard Saya">
    <template #subtitle><p class="mt-1 text-sm text-gray-500">Halo, {{ tenant.name }}. Ini ringkasan tempat tinggalmu.</p></template>
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <PortalCard class="overflow-hidden bg-gradient-to-br from-emerald-600 to-teal-700 text-white">
                <p class="text-sm text-emerald-100">Tagihan Berikutnya</p>
                <template v-if="nextBill">
                    <p class="mt-2 text-3xl font-bold">{{ formatCurrency(nextBill.remaining_amount) }}</p>
                    <p class="mt-2 text-sm text-emerald-50">Jatuh tempo {{ formatDate(nextBill.due_date) }}</p>
                    <p class="mt-1 font-semibold">{{ dueLabel(nextBill.due_date) }}</p>
                    <Link :href="route('tenant-portal.bills.show', nextBill.id)" class="mt-5 inline-flex items-center gap-1 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-emerald-700">Lihat Tagihan <ChevronRight class="h-4 w-4" /></Link>
                </template>
                <template v-else-if="billPreview">
                    <p class="mt-2 text-3xl font-bold">{{ formatCurrency(billPreview.amount) }}</p>
                    <p class="mt-2 text-sm">{{ formatDate(billPreview.due_date) }} · {{ dueLabel(billPreview.due_date) }}</p>
                    <p class="mt-3 rounded-lg bg-white/15 px-3 py-2 text-sm">Tagihan belum diterbitkan</p>
                </template>
                <template v-else><p class="mt-3 text-emerald-50">Jadwal pembayaran belum diatur oleh pengelola kos.</p></template>
            </PortalCard>
            <div class="grid gap-4 sm:grid-cols-2">
                <PortalCard><div class="flex items-start gap-3"><House class="mt-1 h-5 w-5 text-emerald-600" /><div><p class="text-sm text-gray-500">Kamar Saya</p><p class="mt-1 font-semibold">{{ room?.name || room?.room_number || 'Belum tersedia' }}</p><p class="text-sm text-gray-500">{{ contract?.property?.name || '-' }}</p></div></div></PortalCard>
                <PortalCard><div class="flex items-start gap-3"><CalendarDays class="mt-1 h-5 w-5 text-emerald-600" /><div><p class="text-sm text-gray-500">Status Kontrak</p><Badge v-if="contract" :type="contract.status" class="mt-2" /><p v-else class="mt-1 font-medium">Belum ada kontrak aktif</p><p v-if="contract" class="mt-2 text-sm text-gray-500">Berakhir {{ contract.end_date ? formatDate(contract.end_date) : 'Tidak ditentukan' }}</p></div></div></PortalCard>
            </div>
            <PortalCard><h2 class="font-semibold">Pembayaran Terakhir</h2><div v-if="lastPayment" class="mt-3 flex items-center justify-between gap-3"><div><p class="font-semibold">{{ formatCurrency(lastPayment.amount) }}</p><p class="text-sm text-gray-500">{{ lastPayment.payment_number }} · {{ formatDate(lastPayment.payment_date) }}</p></div><Badge :type="lastPayment.status" /></div><EmptyState v-else title="Belum ada pembayaran" description="Riwayat pembayaran akan tampil di sini." /></PortalCard>
        </div>
        <PortalCard class="h-fit"><div class="flex flex-wrap items-center justify-between gap-2"><h2 class="flex items-center gap-2 font-semibold"><Megaphone class="h-5 w-5 text-emerald-600" /> Pengumuman Terbaru</h2><Link :href="route('tenant-portal.announcements.index')" class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:text-emerald-300">Lihat semua</Link></div><div v-if="announcements.length" class="mt-3 divide-y dark:divide-gray-800"><Link v-for="item in announcements" :key="item.id" :href="route('tenant-portal.announcements.show', item.id)" class="block rounded-lg py-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"><p class="font-medium">{{ item.title }}</p><p class="mt-1 text-xs text-gray-500">{{ formatDate(item.published_at) }}</p></Link></div><EmptyState v-else title="Belum ada pengumuman" description="Informasi dari pengelola akan tampil di sini." /></PortalCard>
    </div>
</TenantPortalLayout>
</template>
