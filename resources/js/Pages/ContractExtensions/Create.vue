<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';

const props = defineProps({ contracts: Array });

const form = useForm({
    rental_contract_id: '',
    previous_end_date: '',
    new_end_date: '',
    previous_price: '',
    new_price: '',
    extension_duration: '',
    notes: '',
});

function submit() {
    form.post(route('contract-extensions.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <DashboardLayout title="Tambah Perpanjangan Sewa">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Perpanjangan Sewa</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Perpanjangan Sewa / Tambah</p>
                </div>
                <Link :href="route('contract-extensions.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormSelect v-model="form.rental_contract_id" label="Kontrak Sewa" :options="props.contracts?.map(c => ({ value: c.id, label: c.contract_number + ' - ' + (c.tenant?.name || '-') })) || []" :error="form.errors.rental_contract_id" required />

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.previous_end_date" label="Tanggal Berakhir (Sebelumnya)" :error="form.errors.previous_end_date" type="date" />
                        <FormInput v-model="form.new_end_date" label="Tanggal Berakhir (Baru)" :error="form.errors.new_end_date" type="date" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.previous_price" label="Harga Sewa (Sebelumnya)" :error="form.errors.previous_price" />
                        <CurrencyInput v-model="form.new_price" label="Harga Sewa (Baru)" :error="form.errors.new_price" />
                    </div>

                    <FormInput v-model="form.extension_duration" label="Durasi Perpanjangan (bulan)" :error="form.errors.extension_duration" type="number" min="1" />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400" :class="{ 'border-red-500': form.errors.notes }" />
                        <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.notes }}</p>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('contract-extensions.index')" class="btn-secondary">Batal</Link>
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
