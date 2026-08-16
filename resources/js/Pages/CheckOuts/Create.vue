<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import { computed } from 'vue';

const props = defineProps({
    contracts: Array,
});

const form = useForm({
    rental_contract_id: '',
    check_out_at: '',
    room_condition: '',
    final_electricity_meter: '',
    final_water_meter: '',
    damage_cost: '',
    unpaid_bill_amount: '',
    deposit_amount: '',
    deposit_deduction: '',
    deposit_refund: '',
    inspection_notes: '',
});

const contractOptions = computed(() => (props.contracts || []).map(contract => ({
    value: contract.id,
    label: `${contract.contract_number} - ${contract.tenant?.name || '-'} - ${contract.room?.code || '-'}`,
})));

function submit() {
    form.post(route('check-outs.store'));
}
</script>

<template>
    <DashboardLayout title="Check-out Baru">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Check-out Baru</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Check-out / Tambah</p>
                </div>
                <Link :href="route('check-outs.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormSelect v-model="form.rental_contract_id" label="Kontrak Sewa" :options="contractOptions" :error="form.errors.rental_contract_id" required />

                    <FormInput v-model="form.check_out_at" label="Waktu Check-out" :error="form.errors.check_out_at" type="datetime-local" required />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kondisi Kamar</label>
                        <textarea v-model="form.room_condition" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.final_electricity_meter" label="Meteran Akhir Listrik" :error="form.errors.final_electricity_meter" type="number" step="any" />
                        <FormInput v-model="form.final_water_meter" label="Meteran Akhir Air" :error="form.errors.final_water_meter" type="number" step="any" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.damage_cost" label="Biaya Kerusakan" :error="form.errors.damage_cost" />
                        <CurrencyInput v-model="form.unpaid_bill_amount" label="Tagihan Belum Dibayar" :error="form.errors.unpaid_bill_amount" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.deposit_amount" label="Jumlah Deposit" :error="form.errors.deposit_amount" />
                        <CurrencyInput v-model="form.deposit_deduction" label="Potongan Deposit" :error="form.errors.deposit_deduction" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.deposit_refund" label="Refund Deposit" :error="form.errors.deposit_refund" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan Inspeksi</label>
                        <textarea v-model="form.inspection_notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('check-outs.index')" class="btn-secondary">Batal</Link>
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
