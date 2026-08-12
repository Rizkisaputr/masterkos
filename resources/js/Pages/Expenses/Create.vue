<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ properties: Array, categories: Array, paymentMethods: Array });

const form = useForm({
    property_id: '',
    expense_category_id: '',
    expense_date: '',
    description: '',
    amount: '',
    payment_method_id: '',
    recipient: '',
    notes: '',
});

function submit() {
    form.post(route('expenses.store'));
}
</script>

<template>
    <DashboardLayout title="Tambah Pengeluaran">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Pengeluaran</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Pengeluaran / Buat</p>
                </div>
                <Link :href="route('expenses.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.property_id" label="Properti" :options="(properties || []).map(p => ({value: p.id, label: p.name}))" :error="form.errors.property_id" required />
                        <FormSelect v-model="form.expense_category_id" label="Kategori" :options="(categories || []).map(c => ({value: c.id, label: c.name}))" :error="form.errors.expense_category_id" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.expense_date" label="Tanggal Pengeluaran" :error="form.errors.expense_date" type="date" required />
                        <CurrencyInput v-model="form.amount" label="Jumlah" :error="form.errors.amount" required />
                    </div>

                    <div>
                        <FormInput v-model="form.description" label="Deskripsi" :error="form.errors.description" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.payment_method_id" label="Metode Pembayaran" :options="(paymentMethods || []).map(m => ({value: m.id, label: m.name}))" :error="form.errors.payment_method_id" />
                        <FormInput v-model="form.recipient" label="Penerima" :error="form.errors.recipient" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('expenses.index')" class="btn-secondary">Batal</Link>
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
