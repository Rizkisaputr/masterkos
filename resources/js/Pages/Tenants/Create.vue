<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ properties: Object, rooms: Array });

const form = useForm({
    name: '',
    phone: '',
    identity_number: '',
    email: '',
    gender: '',
    birth_place: '',
    birth_date: '',
    origin_address: '',
    occupation: '',
    institution: '',
    emergency_contact_name: '',
    emergency_contact_phone: '',
    vehicle_number: '',
    status: 'incoming',
    historical_move_in_date_precision: 'unknown',
    historical_move_in_date: '',
    property_id: '',
    room_id: '',
    notes: '',
});

const propertyOptions = computed(() => Object.entries(props.properties || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const roomOptions = computed(() => (props.rooms || []).filter(room => Number(room.property_id) === Number(form.property_id)).map(room => ({ value: room.id, label: room.name ? `${room.code} - ${room.name}` : room.code })));
watch(() => form.property_id, () => { if (!roomOptions.value.some(room => Number(room.value) === Number(form.room_id))) form.room_id = ''; });

function submit() {
    form.post(route('tenants.store'));
}
</script>

<template>
    <DashboardLayout title="Tambah Penghuni">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Penghuni</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Penghuni / Tambah</p>
                </div>
                <Link :href="route('tenants.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.name" label="Nama" :error="form.errors.name" required />
                        <FormInput v-model="form.phone" label="Telepon" :error="form.errors.phone" required />
                    </div>

                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-900 dark:bg-blue-950/30">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Penempatan kamar</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Pilihan ini akan dibawa ke langkah current agreement setelah data penghuni disimpan.</p>
                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <FormSelect v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" required />
                            <FormSelect v-model="form.room_id" label="Kamar" :options="roomOptions" :error="form.errors.room_id" required />
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Riwayat tanggal masuk</h2>
                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <FormSelect v-model="form.historical_move_in_date_precision" label="Ketepatan tanggal" :options="[
                                {value: 'actual', label: 'Actual — tanggal pasti diketahui'},
                                {value: 'estimated', label: 'Estimated — tanggal hanya perkiraan'},
                                {value: 'unknown', label: 'Unknown — tanggal masuk lama tidak diketahui'},
                            ]" :error="form.errors.historical_move_in_date_precision" required />
                            <FormInput v-if="form.historical_move_in_date_precision !== 'unknown'" v-model="form.historical_move_in_date" label="Tanggal masuk historis" :error="form.errors.historical_move_in_date" type="date" required />
                        </div>
                        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Tidak perlu mengisi tanggal palsu. Pilih Unknown bila tanggal lama memang tidak diketahui.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.identity_number" label="No. Identitas" :error="form.errors.identity_number" />
                        <FormInput v-model="form.email" label="Email" :error="form.errors.email" type="email" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.gender" label="Jenis Kelamin" :options="[{value: 'male', label: 'Laki-laki'}, {value: 'female', label: 'Perempuan'}]" :error="form.errors.gender" />
                        <FormInput v-model="form.birth_place" label="Tempat Lahir" :error="form.errors.birth_place" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.birth_date" label="Tanggal Lahir" :error="form.errors.birth_date" type="date" />
                        <FormSelect v-model="form.status" label="Status" :options="[
                            {value: 'incoming', label: 'Akan Masuk'},
                            {value: 'active', label: 'Aktif'},
                            {value: 'will_leave', label: 'Akan Keluar'},
                            {value: 'checked_out', label: 'Keluar'},
                            {value: 'blocked', label: 'Diblokir'},
                            {value: 'inactive', label: 'Nonaktif'},
                        ]" :error="form.errors.status" />
                    </div>

                    <FormInput v-model="form.origin_address" label="Alamat Asal" :error="form.errors.origin_address" />

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.occupation" label="Pekerjaan" :error="form.errors.occupation" />
                        <FormInput v-model="form.institution" label="Institusi" :error="form.errors.institution" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.emergency_contact_name" label="Kontak Darurat - Nama" :error="form.errors.emergency_contact_name" />
                        <FormInput v-model="form.emergency_contact_phone" label="Kontak Darurat - Telepon" :error="form.errors.emergency_contact_phone" />
                    </div>

                    <FormInput v-model="form.vehicle_number" label="No. Kendaraan" :error="form.errors.vehicle_number" />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                        <Link :href="route('tenants.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex min-h-11 items-center justify-center space-x-1" :disabled="form.processing">
                            <Save class="h-4 w-4" />
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
