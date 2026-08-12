<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save, X, Plus } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ roomType: Object, facilities: Object });

const initialFacilities = (props.roomType.facilities || []).map(f => ({
    id: f.id,
    quantity: f.pivot?.quantity || 1,
    notes: f.pivot?.notes || '',
}));

const form = useForm({
    code: props.roomType.code, name: props.roomType.name, description: props.roomType.description || '',
    default_capacity: props.roomType.default_capacity || 1, default_size: props.roomType.default_size ?? '',
    bathroom_type: props.roomType.bathroom_type,
    daily_price: props.roomType.daily_price ?? '', weekly_price: props.roomType.weekly_price ?? '',
    monthly_price: props.roomType.monthly_price ?? '', quarterly_price: props.roomType.quarterly_price ?? '',
    semiannual_price: props.roomType.semiannual_price ?? '', annual_price: props.roomType.annual_price ?? '',
    default_deposit: props.roomType.default_deposit ?? '', administration_fee: props.roomType.administration_fee ?? '',
    is_active: props.roomType.is_active, facilities: initialFacilities,
});

const bathroomOptions = [
    { value: 'private', label: 'Pribadi' }, { value: 'shared', label: 'Bersama' }, { value: 'none', label: 'Tidak ada' },
];
const facilityOptions = computed(() => Object.entries(props.facilities || {}).map(([id, name]) => ({ value: Number(id), label: name })));

function addFacility() { form.facilities.push({ id: '', quantity: 1, notes: '' }); }
function removeFacility(index) { form.facilities.splice(index, 1); }
function submit() { form.put(route('room-types.update', props.roomType.id)); }
</script>

<template>
    <DashboardLayout title="Edit Tipe Kamar">
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Tipe Kamar</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ roomType.name }} / Edit</p></div>
                <Link :href="route('room-types.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.code" label="Kode" :error="form.errors.code" required />
                        <FormInput v-model="form.name" label="Nama Tipe" :error="form.errors.name" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="2" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormInput v-model="form.default_capacity" label="Kapasitas" type="number" min="1" />
                        <FormInput v-model="form.default_size" label="Luas (m²)" type="number" step="0.01" />
                        <FormSelect v-model="form.bathroom_type" label="Kamar Mandi" :options="bathroomOptions" required />
                    </div>
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Harga Sewa</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <CurrencyInput v-model="form.daily_price" label="Harian" :error="form.errors.daily_price" />
                            <CurrencyInput v-model="form.weekly_price" label="Mingguan" :error="form.errors.weekly_price" />
                            <CurrencyInput v-model="form.monthly_price" label="Bulanan" :error="form.errors.monthly_price" />
                            <CurrencyInput v-model="form.quarterly_price" label="3 Bulanan" :error="form.errors.quarterly_price" />
                            <CurrencyInput v-model="form.semiannual_price" label="6 Bulanan" :error="form.errors.semiannual_price" />
                            <CurrencyInput v-model="form.annual_price" label="Tahunan" :error="form.errors.annual_price" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.default_deposit" label="Deposit Default" :error="form.errors.default_deposit" />
                        <CurrencyInput v-model="form.administration_fee" label="Biaya Admin" :error="form.errors.administration_fee" />
                    </div>
                    <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300">Fasilitas</h3>
                            <button type="button" @click="addFacility" class="text-sm text-primary-600 hover:text-primary-800 inline-flex items-center space-x-1"><Plus class="h-3 w-3" /><span>Tambah</span></button>
                        </div>
                        <div v-for="(facility, index) in form.facilities" :key="index" class="flex items-start space-x-3 mb-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <div class="flex-1 grid grid-cols-3 gap-3">
                                <FormSelect v-model="facility.id" label="Fasilitas" :options="facilityOptions" />
                                <FormInput v-model="facility.quantity" label="Jumlah" type="number" min="1" />
                                <FormInput v-model="facility.notes" label="Catatan" />
                            </div>
                            <button type="button" @click="removeFacility(index)" class="mt-6 text-red-500 hover:text-red-700"><X class="h-4 w-4" /></button>
                        </div>
                    </div>
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('room-types.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
