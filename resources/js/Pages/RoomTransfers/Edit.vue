<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';

const props = defineProps({ transfer: Object, contracts: Array, tenants: Object, rooms: Object });

const form = useForm({
    previous_room_id: props.transfer.previous_room_id || '',
    new_room_id: props.transfer.new_room_id || '',
    transfer_date: props.transfer.transfer_date || '',
    additional_cost: props.transfer.additional_cost ?? '',
    refund_amount: props.transfer.refund_amount ?? '',
    reason: props.transfer.reason || '',
    notes: props.transfer.notes || '',
});

function submit() {
    form.put(route('room-transfers.update', props.transfer.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <DashboardLayout title="Edit Transfer Kamar">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Transfer Kamar</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Transfer Kamar / Edit</p>
                </div>
                <Link :href="route('room-transfers.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.previous_room_id" label="Dari Kamar" :options="Object.entries(props.rooms || {}).map(([value, label]) => ({ value, label }))" :error="form.errors.previous_room_id" required />
                        <FormSelect v-model="form.new_room_id" label="Ke Kamar" :options="Object.entries(props.rooms || {}).map(([value, label]) => ({ value, label }))" :error="form.errors.new_room_id" required />
                    </div>

                    <FormInput v-model="form.transfer_date" label="Tanggal Transfer" :error="form.errors.transfer_date" type="date" />

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.additional_cost" label="Biaya Tambahan" :error="form.errors.additional_cost" />
                        <CurrencyInput v-model="form.refund_amount" label="Jumlah Pengembalian" :error="form.errors.refund_amount" />
                    </div>

                    <FormInput v-model="form.reason" label="Alasan" :error="form.errors.reason" />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400" :class="{ 'border-red-500': form.errors.notes }" />
                        <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.notes }}</p>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('room-transfers.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing">
                            <Save class="h-4 w-4" />
                            <span>Perbarui</span>
                        </button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
