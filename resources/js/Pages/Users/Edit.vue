<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ user: Object, roles: Array, properties: Object });

const form = useForm({
    name: props.user.name, email: props.user.email,
    password: '', password_confirmation: '',
    phone: props.user.phone || '', is_active: props.user.is_active,
    role: props.user.roles?.[0]?.name || '',
    locations: (props.user.locations || []).map(l => l.property_id),
});

function submit() { form.put(route('users.update', props.user.id)); }
</script>

<template>
    <DashboardLayout title="Edit Pengguna">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Pengguna</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ user.name }} / Edit</p></div>
                <Link :href="route('users.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.name" label="Nama" :error="form.errors.name" required />
                        <FormInput v-model="form.email" label="Email" type="email" :error="form.errors.email" required />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.password" label="Password Baru" type="password" :error="form.errors.password" help="Kosongkan jika tidak ingin mengubah password" />
                        <FormInput v-model="form.password_confirmation" label="Konfirmasi Password" type="password" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.phone" label="No. Telepon" :error="form.errors.phone" />
                        <FormSelect v-model="form.role" label="Role" :options="(roles || []).map(r => ({value: r, label: r}))" :error="form.errors.role" />
                    </div>
                    <FormSelect v-model="form.is_active" label="Status" :options="[{value: true, label: 'Aktif'}, {value: false, label: 'Nonaktif'}]" />
                    <div v-if="Object.keys(properties).length">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Akses Lokasi</label>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Pilih properti yang dapat diakses oleh pengguna ini.</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            <label v-for="(name, id) in properties" :key="id" class="flex items-center space-x-2 p-2 rounded-lg border border-gray-200 dark:border-gray-600 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700">
                                <input type="checkbox" :value="id" v-model="form.locations" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ name }}</span>
                            </label>
                        </div>
                        <p v-if="form.errors.locations" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ form.errors.locations }}</p>
                    </div>
                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('users.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
