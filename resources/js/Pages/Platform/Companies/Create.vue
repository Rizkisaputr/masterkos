<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';

defineProps({ plans: Array, users: Array, statuses: Array });
const form = useForm({ name: '', code: '', slug: '', status: 'active', email: '', phone: '', address: '', owner_user_id: '', plan_id: '', starts_at: '', ends_at: '' });
function submit() { form.post(route('platform.companies.store')); }
</script>

<template>
    <Head title="Tambah Platform Company" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Company</h1><p class="text-sm text-gray-500">Buat company, owner, dan plan awal.</p></div>
                <Link :href="route('platform.companies.index')" class="btn-secondary inline-flex items-center gap-2"><ArrowLeft class="h-4 w-4" /> Kembali</Link>
            </div>
            <Card>
                <form class="space-y-6" @submit.prevent="submit">
                    <div class="grid gap-5 md:grid-cols-2">
                        <FormInput v-model="form.name" label="Nama Company" :error="form.errors.name" required />
                        <FormInput v-model="form.code" label="Code" :error="form.errors.code" required placeholder="COMPANY-001" />
                        <FormInput v-model="form.slug" label="Slug" :error="form.errors.slug" required placeholder="nama-company" />
                        <FormSelect v-model="form.status" label="Status" :options="statuses" :error="form.errors.status" required />
                        <FormInput v-model="form.email" label="Email Company" type="email" :error="form.errors.email" />
                        <FormInput v-model="form.phone" label="Telepon" :error="form.errors.phone" />
                    </div>
                    <div><label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Alamat</label><textarea v-model="form.address" rows="3" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea><p v-if="form.errors.address" class="mt-1 text-sm text-red-600">{{ form.errors.address }}</p></div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <FormSelect v-model="form.owner_user_id" label="Owner" :options="users" option-value="id" option-label="email" :error="form.errors.owner_user_id" required />
                        <FormSelect v-model="form.plan_id" label="Plan Awal" :options="plans" option-value="id" option-label="name" :error="form.errors.plan_id" required />
                        <FormInput v-model="form.starts_at" label="Mulai Plan" type="date" :error="form.errors.starts_at" />
                        <FormInput v-model="form.ends_at" label="Berakhir Plan" type="date" :error="form.errors.ends_at" />
                    </div>
                    <div class="flex justify-end gap-3"><Link :href="route('platform.companies.index')" class="btn-secondary">Batal</Link><button class="btn-primary inline-flex items-center gap-2" :disabled="form.processing"><Save class="h-4 w-4" /> Simpan Company</button></div>
                </form>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>
