<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CircleUserRound, FileText, House, LogOut, Megaphone, ScrollText } from '@lucide/vue';
import TenantPortalLayout from '@/Layouts/TenantPortalLayout.vue';
const permissions = computed(() => usePage().props.auth?.user?.all_permissions || []);
const items = [
 ['tenant.profile.view','tenant-portal.profile','Profil Saya',CircleUserRound], ['tenant.room.view','tenant-portal.room','Kamar Saya',House],
 ['tenant.contract.view','tenant-portal.contracts.index','Kontrak Saya',ScrollText], ['tenant.document.view','tenant-portal.documents.index','Dokumen Saya',FileText],
 ['tenant.announcement.view','tenant-portal.announcements.index','Pengumuman',Megaphone], ['tenant.notification.view','tenant-portal.notifications.index','Notifikasi',Bell],
];
</script>
<template><TenantPortalLayout title="Lainnya"><div class="grid gap-3 sm:grid-cols-2"><Link v-for="item in items.filter(i => permissions.includes(i[0]))" :key="item[1]" :href="route(item[1])" class="flex items-center gap-4 rounded-2xl bg-white p-4 shadow-sm dark:bg-gray-900"><component :is="item[3]" class="h-5 w-5 text-emerald-600" /><span class="font-medium">{{ item[2] }}</span></Link><button @click="router.post(route('logout'))" class="flex items-center gap-4 rounded-2xl bg-white p-4 text-left text-red-600 shadow-sm dark:bg-gray-900"><LogOut class="h-5 w-5" />Keluar</button></div></TenantPortalLayout></template>
