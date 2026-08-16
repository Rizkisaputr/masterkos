<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';

const props = defineProps({ properties: Object, prospectiveTenants: Array, rooms: Array });
const form = useForm({ property_id: '', prospective_tenant_id: '', room_id: '', planned_check_in_date: '', planned_check_out_date: '', rental_cycle: 'monthly', rental_duration: 1, rental_price: '', down_payment: '', deposit_amount: '', payment_deadline: '', status: 'waiting_payment', notes: '' });
const propertyOptions = computed(() => Object.entries(props.properties || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const prospectiveTenantOptions = computed(() => (props.prospectiveTenants || [])
    .filter(tenant => !form.property_id || tenant.property_id === Number(form.property_id))
    .map(tenant => ({ value: tenant.id, label: tenant.name })));
const roomOptions = computed(() => (props.rooms || [])
    .filter(room => !form.property_id || room.property_id === Number(form.property_id))
    .map(room => ({ value: room.id, label: room.name ? `${room.code} - ${room.name}` : room.code })));
const cycleOptions = [{value:'daily',label:'Harian'},{value:'weekly',label:'Mingguan'},{value:'monthly',label:'Bulanan'},{value:'quarterly',label:'3 Bulanan'},{value:'semiannual',label:'6 Bulanan'},{value:'annual',label:'Tahunan'}];
const statusOptions = [{value:'waiting_payment',label:'Menunggu Pembayaran'},{value:'paid',label:'Dibayar'},{value:'confirmed',label:'Dikonfirmasi'},{value:'checked_in',label:'Check-in'},{value:'expired',label:'Kadaluarsa'},{value:'cancelled',label:'Batal'}];
function submit() { form.post(route('reservations.store')); }
</script>

<template>
    <DashboardLayout title="Tambah Reservasi">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Reservasi</h1><p class="text-sm text-gray-500 dark:text-gray-400">Reservasi / Tambah</p></div>
                <Link :href="route('reservations.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormSelect v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" required />
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.prospective_tenant_id" label="Calon Penghuni" :options="prospectiveTenantOptions" :error="form.errors.prospective_tenant_id" required />
                        <FormSelect v-model="form.room_id" label="Kamar" :options="roomOptions" :error="form.errors.room_id" required />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.planned_check_in_date" label="Rencana Check-in" type="date" :error="form.errors.planned_check_in_date" required />
                        <FormInput v-model="form.planned_check_out_date" label="Rencana Check-out" type="date" :error="form.errors.planned_check_out_date" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormSelect v-model="form.rental_cycle" label="Siklus Sewa" :options="cycleOptions" />
                        <FormInput v-model="form.rental_duration" label="Durasi" type="number" min="1" />
                        <CurrencyInput v-model="form.rental_price" label="Harga Sewa" :error="form.errors.rental_price" required />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.down_payment" label="Uang Muka" :error="form.errors.down_payment" />
                        <CurrencyInput v-model="form.deposit_amount" label="Deposit" :error="form.errors.deposit_amount" />
                    </div>
                    <FormInput v-model="form.payment_deadline" label="Batas Pembayaran" type="date" />
                    <FormSelect v-model="form.status" label="Status" :options="statusOptions" />
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('reservations.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
