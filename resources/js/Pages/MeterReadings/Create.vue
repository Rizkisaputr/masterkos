<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';

const props = defineProps({ properties: Array, rooms: Array, tenants: Array });
const form = useForm({ property_id: '', room_id: '', tenant_id: '', reading_type: 'electricity', period: '', previous_reading: 0, current_reading: '', rate: '', reading_date: '' });
const options = items => (items || []).map(item => ({ value: item.id, label: item.name || item.code }));
</script>
<template><DashboardLayout title="Tambah Pencatatan Meter"><div class="mx-auto max-w-2xl"><Card title="Tambah Pencatatan Meter"><form class="space-y-5" @submit.prevent="form.post(route('meter-readings.store'))"><FormSelect v-model="form.reading_type" label="Jenis Meter" :options="[{value:'electricity',label:'Listrik'},{value:'water',label:'Air'}]" :error="form.errors.reading_type" required /><div class="grid gap-5 md:grid-cols-2"><FormSelect v-model="form.property_id" label="Properti" :options="options(properties)" :error="form.errors.property_id" required /><FormSelect v-model="form.room_id" label="Kamar" :options="options(rooms)" :error="form.errors.room_id" required /><FormSelect v-model="form.tenant_id" label="Penghuni" :options="options(tenants)" :error="form.errors.tenant_id" required /><FormInput v-model="form.period" label="Periode" type="month" :error="form.errors.period" required /><FormInput v-model="form.previous_reading" label="Meter Sebelumnya" type="number" step="0.01" :error="form.errors.previous_reading" required /><FormInput v-model="form.current_reading" label="Meter Sekarang" type="number" step="0.01" :error="form.errors.current_reading" required /><CurrencyInput v-model="form.rate" label="Tarif per Unit" :error="form.errors.rate" required /><FormInput v-model="form.reading_date" label="Tanggal Pencatatan" type="date" :error="form.errors.reading_date" required /></div><div class="flex justify-end gap-3"><Link :href="route('meter-readings.index')" class="btn-secondary">Batal</Link><button class="btn-primary" :disabled="form.processing">Simpan</button></div></form></Card></div></DashboardLayout></template>
