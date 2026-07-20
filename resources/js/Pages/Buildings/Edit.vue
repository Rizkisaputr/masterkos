<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ building: Object, properties: Object });
const form = useForm({ property_id: props.building.property_id, code: props.building.code, name: props.building.name, description: props.building.description || '', total_floors: props.building.total_floors ?? 1, is_active: props.building.is_active });
const propertyOptions = computed(() => Object.entries(props.properties || {}).map(([id, name]) => ({ value: Number(id), label: name })));

function submit() { form.put(route('buildings.update', props.building.id)); }
</script>

<template>
    <DashboardLayout title="Edit Bangunan">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Bangunan</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ building.name }} / Edit</p></div>
                <Link :href="route('buildings.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormSelect v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" required />
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.code" label="Kode" :error="form.errors.code" required />
                        <FormInput v-model="form.name" label="Nama Bangunan" :error="form.errors.name" required />
                    </div>
                    <FormInput v-model="form.total_floors" label="Jumlah Lantai" :error="form.errors.total_floors" type="number" min="1" />
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('buildings.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
