<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ inventory: Object, properties: Array });

const form = useForm({
    property_id: props.inventory.property_id ?? '',
    room_id: props.inventory.room_id ?? '',
    code: props.inventory.code, name: props.inventory.name,
    category: props.inventory.category || '', quantity: props.inventory.quantity ?? 0,
    unit: props.inventory.unit || '', condition: props.inventory.condition || '',
    purchase_date: props.inventory.purchase_date || '',
    purchase_price: props.inventory.purchase_price ?? 0,
    warranty_expired_at: props.inventory.warranty_expired_at || '',
    status: props.inventory.status || '', notes: props.inventory.notes || '',
});

const propertyOptions = computed(() => (props.properties || []).map(p => ({ value: p.id, label: p.name })));

function submit() { form.put(route('inventories.update', props.inventory.id)); }
</script>

<template>
    <DashboardLayout title="Edit Inventaris">
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Inventaris</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ inventory.name }} / Edit</p></div>
                <Link :href="route('inventories.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" required />
                        <FormInput v-model="form.room_id" label="Kamar (ID)" type="number" :error="form.errors.room_id" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.code" label="Kode Barang" :error="form.errors.code" required />
                        <FormInput v-model="form.name" label="Nama Barang" :error="form.errors.name" required />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormInput v-model="form.category" label="Kategori" :error="form.errors.category" />
                        <FormInput v-model="form.quantity" label="Jumlah" type="number" min="0" :error="form.errors.quantity" />
                        <FormInput v-model="form.unit" label="Satuan" :error="form.errors.unit" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.condition" label="Kondisi" :error="form.errors.condition" />
                        <FormInput v-model="form.status" label="Status" :error="form.errors.status" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <FormInput v-model="form.purchase_date" label="Tanggal Pembelian" type="date" :error="form.errors.purchase_date" />
                        <CurrencyInput v-model="form.purchase_price" label="Harga Beli" :error="form.errors.purchase_price" />
                        <FormInput v-model="form.warranty_expired_at" label="Garansi Berakhir" type="date" :error="form.errors.warranty_expired_at" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900"></textarea>
                    </div>
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('inventories.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
