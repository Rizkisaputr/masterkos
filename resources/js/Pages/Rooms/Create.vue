<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { ImagePlus, X } from '@lucide/vue';
import axios from 'axios';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ properties: Object, roomTypes: Object });

const form = useForm({
    property_id: '', building_id: '', floor_id: '', room_type_id: '',
    code: '', room_number: '', name: '', size: '', capacity: '',
    current_price: '', deposit_amount: '', status: 'available', condition: 'good',
    description: '', is_active: true, images: [],
});

const imagePreviews = ref([]);
function onImageSelect(e) {
    const files = Array.from(e.target.files || []);
    form.images = files;
    imagePreviews.value = files.map(f => URL.createObjectURL(f));
}
function removeImage(idx) {
    imagePreviews.value.splice(idx, 1);
    form.images.splice(idx, 1);
}

const propertyOptions = computed(() => Object.entries(props.properties || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const roomTypeOptions = computed(() => Object.entries(props.roomTypes || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const buildingOptions = ref([]);
const floorOptions = ref([]);

const statusOptions = [
    { value: 'available', label: 'Tersedia' }, { value: 'reserved', label: 'Dipesan' },
    { value: 'occupied', label: 'Terisi' }, { value: 'maintenance', label: 'Perawatan' },
    { value: 'inactive', label: 'Nonaktif' },
];
const conditionOptions = [
    { value: 'good', label: 'Baik' }, { value: 'minor_damage', label: 'Rusak Ringan' },
    { value: 'major_damage', label: 'Rusak Berat' }, { value: 'renovation', label: 'Renovasi' },
];

watch(() => form.property_id, async (val) => {
    form.building_id = ''; form.floor_id = ''; buildingOptions.value = []; floorOptions.value = [];
    if (val) {
        const { data } = await axios.get(route('api.buildings.by-property', val));
        buildingOptions.value = data;
    }
});

watch(() => form.building_id, async (val) => {
    form.floor_id = ''; floorOptions.value = [];
    if (val) {
        const { data } = await axios.get(route('api.floors.by-building', val));
        floorOptions.value = data;
    }
});

function submit() { form.post(route('rooms.store')); }
</script>

<template>
    <DashboardLayout title="Tambah Kamar">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Kamar</h1><p class="text-sm text-gray-500 dark:text-gray-400">Kamar / Tambah</p></div>
                <Link :href="route('rooms.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" required />
                        <FormSelect v-model="form.room_type_id" label="Tipe Kamar" :options="roomTypeOptions" :error="form.errors.room_type_id" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.building_id" label="Bangunan" :options="buildingOptions" :error="form.errors.building_id" />
                        <FormSelect v-model="form.floor_id" label="Lantai" :options="floorOptions" :error="form.errors.floor_id" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormInput v-model="form.code" label="Kode Kamar" :error="form.errors.code" required />
                        <FormInput v-model="form.room_number" label="No. Kamar" :error="form.errors.room_number" />
                        <FormInput v-model="form.name" label="Nama Kamar" :error="form.errors.name" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormInput v-model="form.size" label="Luas (m²)" type="number" step="0.01" min="0" />
                        <FormInput v-model="form.capacity" label="Kapasitas" type="number" min="1" />
                        <CurrencyInput v-model="form.current_price" label="Harga Sewa" :error="form.errors.current_price" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <CurrencyInput v-model="form.deposit_amount" label="Deposit" :error="form.errors.deposit_amount" />
                        <FormSelect v-model="form.status" label="Status" :options="statusOptions" />
                        <FormSelect v-model="form.condition" label="Kondisi" :options="conditionOptions" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <FormSelect v-model="form.is_active" label="Status Aktif" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <!-- Image Upload -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Foto Kamar</label>
                        <div class="flex items-center gap-4">
                            <label class="btn-secondary cursor-pointer inline-flex items-center gap-2"><ImagePlus class="h-4 w-4" />Tambah Foto<input type="file" multiple accept="image/*" class="hidden" @input="onImageSelect" /></label>
                        </div>
                        <div v-if="imagePreviews.length" class="mt-3 flex flex-wrap gap-3">
                            <div v-for="(url, i) in imagePreviews" :key="i" class="relative w-24 h-24 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-600">
                                <img :src="url" class="w-full h-full object-cover" />
                                <button type="button" @click="removeImage(i)" class="absolute top-1 right-1 rounded-full bg-red-600 p-0.5 text-white"><X class="h-3 w-3" /></button>
                            </div>
                        </div>
                        <p v-if="form.errors.images" class="mt-1 text-xs text-red-600">{{ form.errors.images }}</p>
                    </div>
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('rooms.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
