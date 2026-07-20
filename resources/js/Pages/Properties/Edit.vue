<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({
    property: Object,
});

const form = useForm({
    code: props.property.code,
    name: props.property.name,
    address: props.property.address || '',
    province: props.property.province || '',
    city: props.property.city || '',
    district: props.property.district || '',
    village: props.property.village || '',
    postal_code: props.property.postal_code || '',
    latitude: props.property.latitude ?? '',
    longitude: props.property.longitude ?? '',
    phone: props.property.phone || '',
    email: props.property.email || '',
    manager_name: props.property.manager_name || '',
    description: props.property.description || '',
    is_active: props.property.is_active,
});

function submit() {
    form.put(route('properties.update', props.property.id));
}
</script>

<template>
    <DashboardLayout title="Edit Properti">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Properti</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ property.name }} / Edit</p>
                </div>
                <Link :href="route('properties.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.code" label="Kode" :error="form.errors.code" required />
                        <FormInput v-model="form.name" label="Nama Properti" :error="form.errors.name" required />
                    </div>

                    <FormInput v-model="form.address" label="Alamat" :error="form.errors.address" />

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormInput v-model="form.province" label="Provinsi" :error="form.errors.province" />
                        <FormInput v-model="form.city" label="Kota" :error="form.errors.city" />
                        <FormInput v-model="form.district" label="Kecamatan" :error="form.errors.district" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormInput v-model="form.village" label="Kelurahan" :error="form.errors.village" />
                        <FormInput v-model="form.postal_code" label="Kode Pos" :error="form.errors.postal_code" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.phone" label="Telepon" :error="form.errors.phone" />
                        <FormInput v-model="form.email" label="Email" :error="form.errors.email" type="email" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.manager_name" label="Nama Pengelola" :error="form.errors.manager_name" />
                        <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.latitude" label="Latitude" :error="form.errors.latitude" type="number" step="any" />
                        <FormInput v-model="form.longitude" label="Longitude" :error="form.errors.longitude" type="number" step="any" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('properties.index')" class="btn-secondary">Batal</Link>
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
