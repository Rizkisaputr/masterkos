<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ payment_method: Object });
const form = useForm({
    code: props.payment_method.code, name: props.payment_method.name,
    type: props.payment_method.type || '', account_name: props.payment_method.account_name || '',
    account_number: props.payment_method.account_number || '', bank_name: props.payment_method.bank_name || '',
    instructions: props.payment_method.instructions || '', is_active: props.payment_method.is_active,
});

function submit() { form.put(route('payment-methods.update', props.payment_method.id)); }
</script>

<template>
    <DashboardLayout title="Edit Metode Pembayaran">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Metode Pembayaran</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ payment_method.name }} / Edit</p></div>
                <Link :href="route('payment-methods.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.code" label="Kode" :error="form.errors.code" required />
                        <FormInput v-model="form.name" label="Nama Metode" :error="form.errors.name" required />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.type" label="Tipe" :error="form.errors.type" />
                        <FormInput v-model="form.account_name" label="Nama Akun" :error="form.errors.account_name" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.account_number" label="Nomor Akun" :error="form.errors.account_number" />
                        <FormInput v-model="form.bank_name" label="Nama Bank" :error="form.errors.bank_name" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Instruksi Pembayaran</label>
                        <textarea v-model="form.instructions" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('payment-methods.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
