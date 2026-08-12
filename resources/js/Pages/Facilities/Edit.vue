<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ facility: Object });
const form = useForm({
    code: props.facility.code, name: props.facility.name, facility_type: props.facility.facility_type,
    description: props.facility.description || '', additional_cost: props.facility.additional_cost ?? '',
    is_active: props.facility.is_active,
});
const typeOptions = [
    { value: 'room', label: 'Fasilitas Kamar' }, { value: 'public', label: 'Fasilitas Umum' }, { value: 'service', label: 'Layanan' },
];
function submit() { form.put(route('facilities.update', props.facility.id)); }
</script>

<template>
    <DashboardLayout title="Edit Fasilitas">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Fasilitas</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ facility.name }} / Edit</p></div>
                <Link :href="route('facilities.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.code" label="Kode" :error="form.errors.code" required />
                        <FormInput v-model="form.name" label="Nama Fasilitas" :error="form.errors.name" required />
                    </div>
                    <FormSelect v-model="form.facility_type" label="Tipe" :options="typeOptions" required />
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <CurrencyInput v-model="form.additional_cost" label="Biaya Tambahan" :error="form.errors.additional_cost" />
                    <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('facilities.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
