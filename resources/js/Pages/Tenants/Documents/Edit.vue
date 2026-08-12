<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ document: Object, documentTypes: Object, tenants: Object });

const form = useForm({
    tenant_id: props.document.tenant_id,
    document_type: props.document.document_type,
    document_number: props.document.document_number || '',
    file: null,
    expired_at: props.document.expired_at || '',
    notes: props.document.notes || '',
});

function submit() {
    form.put(route('tenant-documents.update', props.document.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('file'),
    });
}
</script>

<template>
    <DashboardLayout title="Edit Dokumen Penghuni">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Dokumen Penghuni</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Dokumen / Edit</p>
                </div>
                <Link :href="route('tenant-documents.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6" enctype="multipart/form-data">
                    <FormSelect v-model="form.tenant_id" label="Penghuni" :options="Object.entries(props.tenants || {}).map(([value, label]) => ({ value, label }))" :error="form.errors.tenant_id" required />

                    <FormSelect v-model="form.document_type" label="Jenis Dokumen" :options="Object.entries(documentTypes || {}).map(([value, label]) => ({ value, label }))" :error="form.errors.document_type" required />

                    <FormInput v-model="form.document_number" label="Nomor Dokumen" :error="form.errors.document_number" />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">File Dokumen</label>
                        <input type="file" @input="form.file = $event.target.files[0]" class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300" :class="{ 'border-red-500': form.errors.file }" />
                        <p v-if="form.errors.file" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.file }}</p>
                        <p v-if="document.file_path" class="mt-1 text-xs text-gray-500">File saat ini: {{ document.file_path }}</p>
                        <p class="mt-1 text-xs text-gray-500">Kosongkan jika tidak ingin mengganti file. Maksimal ukuran file 10 MB</p>
                    </div>

                    <FormInput v-model="form.expired_at" label="Tanggal Kadaluwarsa" type="date" :error="form.errors.expired_at" />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400" :class="{ 'border-red-500': form.errors.notes }" />
                        <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.notes }}</p>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('tenant-documents.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing">
                            <Save class="h-4 w-4" />
                            <span>Perbarui</span>
                        </button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>