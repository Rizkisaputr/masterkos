<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CircleUserRound, CreditCard, FileText, Home, House, LogOut, Megaphone, Menu, ReceiptText, ScrollText, Wrench } from '@lucide/vue';

defineProps({ title: { type: String, default: 'Portal Penghuni' } });
const page = usePage();
const permissions = computed(() => page.props.auth?.user?.all_permissions || []);
const can = (permission) => permissions.value.includes(permission);
const logout = () => router.post(route('logout'));
const isCurrent = (routeName) => {
    if (routeName === 'tenant-portal.more') return route().current(routeName);
    const section = routeName.split('.').slice(0, 2).join('.');
    return route().current(routeName) || route().current(`${section}.*`);
};

const desktopMenu = computed(() => [
    ['tenant.dashboard', 'tenant-portal.dashboard', 'Beranda', Home],
    ['tenant.profile.view', 'tenant-portal.profile', 'Profil', CircleUserRound],
    ['tenant.room.view', 'tenant-portal.room', 'Kamar', House],
    ['tenant.contract.view', 'tenant-portal.contracts.index', 'Kontrak', ScrollText],
    ['tenant.bill.view', 'tenant-portal.bills.index', 'Tagihan', ReceiptText],
    ['tenant.payment.view', 'tenant-portal.payments.index', 'Pembayaran', CreditCard],
    ['tenant.announcement.view', 'tenant-portal.announcements.index', 'Pengumuman', Megaphone],
    ['tenant.maintenance.view', 'tenant-portal.maintenance.index', 'Keluhan', Wrench],
    ['tenant.document.view', 'tenant-portal.documents.index', 'Dokumen', FileText],
    ['tenant.notification.view', 'tenant-portal.notifications.index', 'Notifikasi', Bell],
].filter(([permission]) => can(permission)));

const bottomMenu = computed(() => [
    ['tenant.dashboard', 'tenant-portal.dashboard', 'Beranda', Home],
    ['tenant.bill.view', 'tenant-portal.bills.index', 'Tagihan', ReceiptText],
    ['tenant.payment.view', 'tenant-portal.payments.index', 'Pembayaran', CreditCard],
    ['tenant.maintenance.view', 'tenant-portal.maintenance.index', 'Keluhan', Wrench],
    ['tenant.dashboard', 'tenant-portal.more', 'Lainnya', Menu],
].filter(([permission]) => can(permission)));
</script>

<template>
    <div class="tenant-mobile-ux min-h-screen overflow-x-hidden bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
        <header class="sticky top-0 z-30 border-b border-gray-200/80 bg-white/90 backdrop-blur dark:border-gray-800 dark:bg-gray-950/90">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6">
                <Link :href="route('tenant-portal.dashboard')" class="flex min-h-11 items-center gap-3 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-sm font-bold text-white">MK</span>
                    <div><p class="font-semibold">MasterKos</p><p class="text-xs text-gray-500">Portal Penghuni</p></div>
                </Link>
                <div class="flex items-center gap-2">
                    <Link v-if="can('tenant.notification.view')" :href="route('tenant-portal.notifications.index')" class="relative flex h-11 w-11 items-center justify-center rounded-xl text-gray-600 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:text-gray-300 dark:hover:bg-gray-800" aria-label="Notifikasi">
                        <Bell class="h-5 w-5" /><span v-if="page.props.notifications?.unread_count" class="absolute right-1 top-1 h-2 w-2 rounded-full bg-red-500" />
                    </Link>
                    <button class="hidden rounded-xl p-2 text-gray-600 hover:bg-gray-100 dark:text-gray-300 sm:block" @click="logout" aria-label="Keluar"><LogOut class="h-5 w-5" /></button>
                </div>
            </div>
            <nav class="mx-auto hidden max-w-6xl gap-1 overflow-x-auto px-6 pb-3 md:flex" aria-label="Navigasi portal penghuni">
                <Link v-for="item in desktopMenu" :key="item[1]" :href="route(item[1])" :aria-current="isCurrent(item[1]) ? 'page' : undefined" :class="isCurrent(item[1]) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'text-gray-600 dark:text-gray-300'" class="flex min-h-11 shrink-0 items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"><component :is="item[3]" class="h-4 w-4" />{{ item[2] }}</Link>
            </nav>
        </header>

        <main class="mx-auto min-w-0 max-w-6xl px-4 pb-[calc(6.5rem+env(safe-area-inset-bottom))] pt-5 sm:px-6 sm:pt-6 md:pb-10">
            <div class="mb-5 sm:mb-6"><h1 class="break-words text-2xl font-bold tracking-tight">{{ title }}</h1><slot name="subtitle" /></div>
            <slot />
        </main>

        <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur dark:border-gray-800 dark:bg-gray-950/95 md:hidden">
            <div class="mx-auto grid max-w-md grid-cols-5">
                <Link v-for="item in bottomMenu" :key="item[1]" :href="route(item[1])" :aria-current="isCurrent(item[1]) ? 'page' : undefined" :class="isCurrent(item[1]) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'text-gray-500 dark:text-gray-400'" class="flex min-h-16 flex-col items-center justify-center gap-1 rounded-xl px-1 text-[11px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-500"><component :is="item[3]" class="h-5 w-5" />{{ item[2] }}</Link>
            </div>
        </nav>
    </div>
</template>
