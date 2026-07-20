<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ buildings: Object });
const form = useForm({ building_id: '', floor_number: '', name: '', description: '', is_active: true });
const buildingOptions = computed(() => Object.entries(props.buildings || {}).map(([id, name]) => ({ value: Number(id), label: name })));

function submit() { form.post(route('floors.store')); }
</script>

<template>
    <DashboardLayout title="Tambah Lantai">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Lantai</h1><p class="text-sm text-gray-500 dark:text-gray-400">Lantai / Tambah</p></div>
                <Link :href="route('floors.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormSelect v-model="form.building_id" label="Bangunan" :options="buildingOptions" :error="form.errors.building_id" required />
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.floor_number" label="Lantai ke-" :error="form.errors.floor_number" type="number" required min="-5" />
                        <FormInput v-model="form.name" label="Nama Lantai" :error="form.errors.name" placeholder="Lantai 1 / Ground Floor" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('floors.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
