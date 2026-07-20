<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ announcement: Object, properties: Object });

const form = useForm({
    title: props.announcement.title, content: props.announcement.content || '',
    target_type: props.announcement.target_type, property_id: props.announcement.property_id ?? '',
    published_at: props.announcement.published_at || '', expired_at: props.announcement.expired_at || '',
    is_active: props.announcement.is_active,
});

const targetOptions = [
    { value: 'all', label: 'Semua' },
    { value: 'property', label: 'Properti' },
    { value: 'building', label: 'Bangunan' },
    { value: 'floor', label: 'Lantai' },
    { value: 'room', label: 'Kamar' },
    { value: 'tenant', label: 'Penyewa' },
];

const propertyOptions = computed(() => Object.entries(props.properties || {}).map(([id, name]) => ({ value: Number(id), label: name })));

const showProperty = computed(() => ['property', 'building', 'floor'].includes(form.target_type));

function submit() { form.put(route('announcements.update', props.announcement.id)); }
</script>

<template>
    <DashboardLayout title="Edit Pengumuman">
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Pengumuman</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ announcement.title }} / Edit</p></div>
                <Link :href="route('announcements.index')" class="btn-secondary inline-flex items-center space-x-1"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormInput v-model="form.title" label="Judul" :error="form.errors.title" required />
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Konten</label>
                        <textarea v-model="form.content" rows="5" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900" required></textarea>
                        <p v-if="form.errors.content" class="text-xs text-red-600 mt-1">{{ form.errors.content }}</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.target_type" label="Target" :options="targetOptions" :error="form.errors.target_type" required />
                        <FormSelect v-if="showProperty" v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.published_at" label="Tanggal Terbit" type="datetime-local" :error="form.errors.published_at" />
                        <FormInput v-model="form.expired_at" label="Tanggal Berakhir" type="datetime-local" :error="form.errors.expired_at" />
                    </div>
                    <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('announcements.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
