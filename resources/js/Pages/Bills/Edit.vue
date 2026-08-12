<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ bill: Object, tenants: Array, contracts: Array, properties: Array, rooms: Array });

const form = useForm({
    tenant_id: props.bill.tenant_id,
    rental_contract_id: props.bill.rental_contract_id || '',
    property_id: props.bill.property_id || '',
    room_id: props.bill.room_id || '',
    billing_period_start: props.bill.billing_period_start || '',
    billing_period_end: props.bill.billing_period_end || '',
    bill_date: props.bill.bill_date || '',
    due_date: props.bill.due_date || '',
    subtotal: props.bill.subtotal || '',
    discount: props.bill.discount || 0,
    late_fee: props.bill.late_fee || 0,
    status: props.bill.status,
    notes: props.bill.notes || '',
});

function submit() {
    form.put(route('bills.update', props.bill.id));
}
</script>

<template>
    <DashboardLayout title="Edit Tagihan">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Tagihan</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ bill.bill_number }} / Edit</p>
                </div>
                <Link :href="route('bills.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.tenant_id" label="Penghuni" :options="(tenants || []).map(t => ({value: t.id, label: t.name}))" :error="form.errors.tenant_id" required />
                        <FormSelect v-model="form.rental_contract_id" label="Kontrak Sewa" :options="(contracts || []).map(c => ({value: c.id, label: c.contract_number}))" :error="form.errors.rental_contract_id" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.property_id" label="Properti" :options="(properties || []).map(p => ({value: p.id, label: p.name}))" :error="form.errors.property_id" required />
                        <FormSelect v-model="form.room_id" label="Kamar" :options="(rooms || []).map(r => ({value: r.id, label: r.name || r.code}))" :error="form.errors.room_id" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.billing_period_start" label="Periode Awal" :error="form.errors.billing_period_start" type="date" required />
                        <FormInput v-model="form.billing_period_end" label="Periode Akhir" :error="form.errors.billing_period_end" type="date" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.bill_date" label="Tanggal Tagihan" :error="form.errors.bill_date" type="date" required />
                        <FormInput v-model="form.due_date" label="Jatuh Tempo" :error="form.errors.due_date" type="date" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <CurrencyInput v-model="form.subtotal" label="Subtotal" :error="form.errors.subtotal" required />
                        <CurrencyInput v-model="form.discount" label="Diskon" :error="form.errors.discount" />
                        <CurrencyInput v-model="form.late_fee" label="Denda" :error="form.errors.late_fee" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.status" label="Status" :options="[
                            {value: 'draft', label: 'Draft'},
                            {value: 'unpaid', label: 'Belum Bayar'},
                            {value: 'partial', label: 'Sebagian'},
                            {value: 'paid', label: 'Lunas'},
                            {value: 'overdue', label: 'Terlambat'},
                            {value: 'cancelled', label: 'Dibatalkan'},
                        ]" :error="form.errors.status" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('bills.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing">
                            <Save class="h-4 w-4" />
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
