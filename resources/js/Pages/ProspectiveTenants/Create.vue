<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ properties: Object, roomTypes: Object });
const form = useForm({ property_id: '', room_type_id: '', name: '', phone: '', email: '', gender: '', occupation: '', origin_city: '', planned_check_in_date: '', lead_source: '', status: 'new', notes: '' });
const propertyOptions = computed(() => Object.entries(props.properties || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const roomTypeOptions = computed(() => Object.entries(props.roomTypes || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const genderOptions = [{value:'male',label:'Laki-laki'},{value:'female',label:'Perempuan'}];
const statusOptions = [{value:'new',label:'Baru'},{value:'contacted',label:'Dihubungi'},{value:'survey',label:'Survey'},{value:'reserved',label:'Reservasi'},{value:'converted',label:'Dikonversi'},{value:'cancelled',label:'Batal'},{value:'inactive',label:'Tidak Aktif'}];
function submit() { form.post(route('prospective-tenants.store')); }
</script>

<template>
    <DashboardLayout title="Tambah Calon Penghuni">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Calon Penghuni</h1><p class="text-sm text-gray-500 dark:text-gray-400">Calon Penghuni / Tambah</p></div>
                <Link :href="route('prospective-tenants.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.name" label="Nama Lengkap" :error="form.errors.name" required />
                        <FormInput v-model="form.phone" label="Telepon" :error="form.errors.phone" required />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.email" label="Email" type="email" :error="form.errors.email" />
                        <FormSelect v-model="form.gender" label="Jenis Kelamin" :options="genderOptions" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" required />
                        <FormSelect v-model="form.room_type_id" label="Tipe Kamar" :options="roomTypeOptions" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.occupation" label="Pekerjaan" />
                        <FormInput v-model="form.origin_city" label="Kota Asal" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.planned_check_in_date" label="Rencana Masuk" type="date" />
                        <FormInput v-model="form.lead_source" label="Sumber Info" placeholder="Teman, Instagram, Google, dll" />
                    </div>
                    <FormSelect v-model="form.status" label="Status" :options="statusOptions" />
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('prospective-tenants.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
