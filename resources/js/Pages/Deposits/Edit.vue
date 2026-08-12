<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ deposit: Object, tenants: Array, contracts: Array, rooms: Array, paymentMethods: Array });

const form = useForm({
    tenant_id: props.deposit.tenant_id,
    rental_contract_id: props.deposit.rental_contract_id || '',
    room_id: props.deposit.room_id || '',
    amount: props.deposit.amount || '',
    received_date: props.deposit.received_date || '',
    payment_method_id: props.deposit.payment_method_id || '',
    status: props.deposit.status,
    deduction_amount: props.deposit.deduction_amount || 0,
    refund_amount: props.deposit.refund_amount || 0,
    refund_date: props.deposit.refund_date || '',
    notes: props.deposit.notes || '',
});

function submit() {
    form.put(route('deposits.update', props.deposit.id));
}
</script>

<template>
    <DashboardLayout title="Edit Deposit">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Deposit</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ deposit.deposit_number }} / Edit</p>
                </div>
                <Link :href="route('deposits.index')" class="btn-secondary inline-flex items-center space-x-1">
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
                        <FormSelect v-model="form.room_id" label="Kamar" :options="(rooms || []).map(r => ({value: r.id, label: r.name || r.code}))" :error="form.errors.room_id" required />
                        <CurrencyInput v-model="form.amount" label="Jumlah Deposit" :error="form.errors.amount" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.received_date" label="Tanggal Diterima" :error="form.errors.received_date" type="date" required />
                        <FormSelect v-model="form.payment_method_id" label="Metode Pembayaran" :options="(paymentMethods || []).map(m => ({value: m.id, label: m.name}))" :error="form.errors.payment_method_id" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.status" label="Status" :options="[
                            {value: 'unpaid', label: 'Belum Bayar'},
                            {value: 'paid', label: 'Lunas'},
                            {value: 'held', label: 'Ditahan'},
                            {value: 'partially_refunded', label: 'Dikembalikan Sebagian'},
                            {value: 'fully_refunded', label: 'Dikembalikan'},
                            {value: 'forfeited', label: 'Hangus'},
                        ]" :error="form.errors.status" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.deduction_amount" label="Jumlah Potongan" :error="form.errors.deduction_amount" />
                        <CurrencyInput v-model="form.refund_amount" label="Jumlah Pengembalian" :error="form.errors.refund_amount" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.refund_date" label="Tanggal Pengembalian" :error="form.errors.refund_date" type="date" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('deposits.index')" class="btn-secondary">Batal</Link>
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
