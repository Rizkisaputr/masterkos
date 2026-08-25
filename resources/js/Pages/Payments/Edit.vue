<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ payment: Object, paymentContext: Object, paymentMethods: Array });

const form = useForm({
    payment_method_id: props.payment.payment_method_id || '',
    payment_date: props.payment.payment_date || '',
    amount: props.payment.amount || '',
    reference_number: props.payment.reference_number || '',
    status: props.payment.status,
    notes: props.payment.notes || '',
});

function submit() {
    form.put(route('payments.update', props.payment.id));
}
</script>

<template>
    <DashboardLayout title="Edit Pembayaran">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Pembayaran</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ payment.payment_number }} / Edit</p>
                </div>
                <Link :href="route('payments.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/50">
                        <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                            <div><p class="text-gray-500 dark:text-gray-400">Penghuni</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ paymentContext.tenant.name }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Tagihan</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ paymentContext.bills[0].bill_number }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Kontrak</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ paymentContext.contract.contract_number }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Properti / Kamar</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ paymentContext.property.name }} / {{ paymentContext.room.code }}</p></div>
                        </div>
                        <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">Relasi penghuni dan tagihan dikunci saat mengedit pembayaran.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.payment_method_id" label="Metode Pembayaran" :options="(paymentMethods || []).map(m => ({value: m.id, label: m.name}))" :error="form.errors.payment_method_id" required />
                        <FormInput v-model="form.payment_date" label="Tanggal Bayar" :error="form.errors.payment_date" type="date" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.amount" label="Jumlah" :error="form.errors.amount" required />
                        <FormInput v-model="form.reference_number" label="No. Referensi" :error="form.errors.reference_number" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.status" label="Status" :options="[
                            {value: 'pending', label: 'Menunggu'},
                            {value: 'verified', label: 'Terverifikasi'},
                            {value: 'rejected', label: 'Ditolak'},
                            {value: 'cancelled', label: 'Dibatalkan'},
                        ]" :error="form.errors.status" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('payments.index')" class="btn-secondary">Batal</Link>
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
