<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ properties: Array, rooms: Array, tenants: Array, staff: Array });

const form = useForm({
    property_id: '',
    room_id: '',
    tenant_id: '',
    category: '',
    title: '',
    description: '',
    priority: 'medium',
    assigned_to: '',
    scheduled_at: '',
    estimated_cost: '',
});

function submit() {
    form.post(route('maintenance-requests.store'));
}
</script>

<template>
    <DashboardLayout title="Buat Permintaan Perawatan">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Buat Permintaan Perawatan</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Perawatan / Buat</p>
                </div>
                <Link :href="route('maintenance-requests.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.property_id" label="Properti" :options="(properties || []).map(p => ({value: p.id, label: p.name}))" :error="form.errors.property_id" />
                        <FormSelect v-model="form.room_id" label="Kamar" :options="(rooms || []).map(r => ({value: r.id, label: r.name || r.code}))" :error="form.errors.room_id" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.tenant_id" label="Penghuni" :options="(tenants || []).map(t => ({value: t.id, label: t.name}))" :error="form.errors.tenant_id" />
                        <FormInput v-model="form.category" label="Kategori" :error="form.errors.category" />
                    </div>

                    <FormInput v-model="form.title" label="Judul" :error="form.errors.title" required />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                        <textarea v-model="form.description" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.priority" label="Prioritas" :options="[
                            {value: 'low', label: 'Rendah'},
                            {value: 'medium', label: 'Sedang'},
                            {value: 'high', label: 'Tinggi'},
                            {value: 'urgent', label: 'Urgent'},
                        ]" :error="form.errors.priority" />
                        <FormSelect v-model="form.assigned_to" label="Ditugaskan Ke" :options="(staff || []).map(s => ({value: s.id, label: s.name}))" :error="form.errors.assigned_to" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.scheduled_at" label="Jadwal" :error="form.errors.scheduled_at" type="datetime-local" />
                        <CurrencyInput v-model="form.estimated_cost" label="Estimasi Biaya" :error="form.errors.estimated_cost" />
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('maintenance-requests.index')" class="btn-secondary">Batal</Link>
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
