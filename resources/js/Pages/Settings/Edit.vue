<script setup>
import { useForm } from '@inertiajs/vue3'; import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue'; import Card from '@/Components/Card.vue';
const props=defineProps({group:String,title:String,settings:Object});
const defaults={
 'business-profile':{name:'',phone:'',email:'',address:''},
 'payment-accounts':{bank_name:'',account_number:'',account_holder:'',instructions:''},
 'contract-template':{title:'Perjanjian Sewa Kamar',content:''},
 'late-fee':{type:'fixed',amount:0,grace_days:0,maximum_amount:null}
};
const form=useForm({...defaults[props.group],...props.settings}); const save=()=>form.put(route('settings.update',props.group),{preserveScroll:true});
</script>
<template><DashboardLayout :title="title"><Card :title="title" description="Kelola konfigurasi operasional bisnis kos"><form class="space-y-4" @submit.prevent="save">
 <template v-if="group==='business-profile'"><label>Nama Bisnis<input v-model="form.name" required></label><label>Nomor Telepon<input v-model="form.phone"></label><label>Email<input v-model="form.email" type="email"></label><label>Alamat<textarea v-model="form.address" rows="3"/></label></template>
 <template v-else-if="group==='payment-accounts'"><label>Nama Bank / Dompet Digital<input v-model="form.bank_name" required></label><label>Nomor Rekening<input v-model="form.account_number" required></label><label>Nama Pemilik Rekening<input v-model="form.account_holder" required></label><label>Petunjuk Pembayaran<textarea v-model="form.instructions" rows="3"/></label></template>
 <template v-else-if="group==='contract-template'"><label>Judul Template<input v-model="form.title" required></label><label>Isi Template<textarea v-model="form.content" rows="16" required placeholder="Gunakan teks kontrak yang akan dicetak untuk penghuni."/></label></template>
 <template v-else><label>Jenis Denda<select v-model="form.type"><option value="fixed">Nominal Tetap</option><option value="percentage">Persentase</option></select></label><label>Nilai Denda<input v-model="form.amount" type="number" min="0" required></label><label>Masa Tenggang (hari)<input v-model="form.grace_days" type="number" min="0" required></label><label>Maksimum Denda<input v-model="form.maximum_amount" type="number" min="0"></label></template>
 <div v-if="Object.keys(form.errors).length" class="rounded-lg bg-red-50 p-3 text-sm text-red-700"><p v-for="error in form.errors" :key="error">{{ error }}</p></div>
 <button class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:opacity-50" :disabled="form.processing">Simpan Pengaturan</button>
 </form></Card></DashboardLayout></template>
<style scoped>label{@apply block text-sm font-medium text-gray-700 dark:text-gray-300}input,textarea,select{@apply mt-1 block w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white}</style>
