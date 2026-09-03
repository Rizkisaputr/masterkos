<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, Phone, User, Car, CheckCircle2, Circle, ShieldCheck, Printer } from '@lucide/vue';
import { computed, ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ tenant: Object, onboarding: Object });
const showDeleteModal = ref(false);
const actionForm = useForm({});
const page = usePage();
const copiedMessage = ref('');
const accessResult = computed(() => page.props.flash?.portal_access || null);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('tenants.destroy', props.tenant.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

function formatDate(val) { return val || '-'; }
function portalAction(action) { actionForm.post(route(`tenants.portal.${action}`, props.tenant.id), { preserveScroll: true }); }
function resetPassword() {
    if (window.confirm('Password lama akan langsung tidak berlaku. Buat password baru untuk Tenant ini?')) {
        portalAction('reset-password');
    }
}
async function copyText(value, message) {
    if (!value) return;
    await navigator.clipboard.writeText(value);
    copiedMessage.value = message;
    window.setTimeout(() => { copiedMessage.value = ''; }, 2500);
}

function accessText() {
    const companyName = page.props.auth?.current_company?.name || onboarding.contract?.property?.name || 'KosManager';
    return `KosManager — ${companyName}\nNama: ${props.tenant.name}\nLogin: ${accessResult.value.login}\nPassword Awal: ${accessResult.value.initial_password}`;
}

const readinessItems = [
    ['tenant_data', 'Data Penghuni'], ['room', 'Kamar'], ['active_contract', 'Kontrak Aktif'],
    ['billing_schedule', 'Billing Schedule'], ['login_configuration', 'Konfigurasi Login'], ['portal_account', 'Portal Account'],
];
</script>

<template>
    <DashboardLayout :title="tenant.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ tenant.name }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ tenant.tenant_number || '-' }} / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('tenants.index')" class="btn-secondary inline-flex items-center space-x-1">
                        <ArrowLeft class="h-4 w-4" />
                        <span>Kembali</span>
                    </Link>
                    <Link :href="route('tenants.edit', tenant.id)" class="btn-primary inline-flex items-center space-x-1">
                        <Pencil class="h-4 w-4" />
                        <span>Edit</span>
                    </Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1">
                        <Trash2 class="h-4 w-4" />
                        <span>Hapus</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <Card title="Status Onboarding">
                    <div class="mb-4 inline-flex rounded-full px-3 py-1 text-sm font-semibold" :class="onboarding.minimum_ready ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200'">
                        {{ onboarding.label }}
                    </div>
                    <ul class="space-y-3" aria-label="Kesiapan onboarding penghuni">
                        <li v-for="([key, label]) in readinessItems" :key="key" class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-200">
                            <CheckCircle2 v-if="onboarding.checks[key]" class="h-5 w-5 shrink-0 text-green-600" aria-hidden="true" />
                            <Circle v-else class="h-5 w-5 shrink-0 text-gray-400" aria-hidden="true" />
                            <span>{{ label }}</span><span class="sr-only">{{ onboarding.checks[key] ? 'lengkap' : 'belum lengkap' }}</span>
                        </li>
                    </ul>
                    <Link v-if="!onboarding.checks.active_contract" :href="route('rental-contracts.create', { tenant_id: tenant.id, onboarding: 1 })" class="btn-secondary mt-5 inline-flex min-h-11 w-full items-center justify-center sm:w-auto">Buat Current Agreement</Link>
                </Card>

                <Card title="Akses Tenant Portal">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <ShieldCheck class="h-6 w-6 text-primary-600" aria-hidden="true" />
                            <div><p class="text-xs text-gray-500 dark:text-gray-400">Status</p><p class="font-semibold text-gray-900 dark:text-white">{{ tenant.portal_access_status === 'active' ? 'Aktif' : tenant.portal_access_status === 'deactivated' ? 'Dinonaktifkan' : 'Belum Aktif' }}</p></div>
                        </div>

                        <div v-if="tenant.portal_access_status !== 'active' && tenant.portal_access_status !== 'deactivated'" class="space-y-3">
                            <p class="text-sm text-gray-600 dark:text-gray-300">Login internal akan dibuat otomatis dari nama penghuni dan kode Company. Email kontak tidak akan diubah.</p>
                            <p v-if="actionForm.errors.portal" class="mt-1 text-sm text-red-600" role="alert">{{ actionForm.errors.portal }}</p>
                            <p v-if="!onboarding.feature_enabled" class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">Tenant Portal tidak tersedia pada paket Company ini.</p>
                            <button type="button" class="btn-primary min-h-11 w-full sm:w-auto" :disabled="actionForm.processing || !onboarding.minimum_ready || !onboarding.feature_enabled" @click="portalAction('activate')">Aktifkan Portal</button>
                        </div>

                        <div v-else-if="tenant.portal_access_status === 'active'" class="space-y-4">
                            <div><p class="text-xs text-gray-500 dark:text-gray-400">Login Portal</p><p class="break-all font-medium text-gray-900 dark:text-white">{{ tenant.user?.email }}</p></div>
                            <p v-if="actionForm.errors.portal || actionForm.errors.email" class="text-sm text-red-600" role="alert">{{ actionForm.errors.portal || actionForm.errors.email }}</p>
                            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                                <button type="button" class="btn-secondary min-h-11" :disabled="actionForm.processing" @click="resetPassword">Reset Password</button>
                                <button type="button" class="btn-danger min-h-11" :disabled="actionForm.processing" @click="portalAction('deactivate')">Nonaktifkan Portal</button>
                            </div>
                        </div>
                        <div v-else-if="tenant.portal_access_status === 'deactivated'" class="space-y-4">
                            <div><p class="text-xs text-gray-500 dark:text-gray-400">Login Portal</p><p class="break-all font-medium text-gray-900 dark:text-white">{{ tenant.user?.email }}</p></div>
                            <button type="button" class="btn-primary min-h-11 w-full sm:w-auto" :disabled="actionForm.processing || !onboarding.minimum_ready || !onboarding.feature_enabled" @click="portalAction('reactivate')">Aktifkan Kembali</button>
                        </div>
                        <div v-if="accessResult" class="rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-900 dark:bg-green-950/30">
                            <p class="font-semibold text-green-900 dark:text-green-100">Akses Baru Berhasil Dibuat</p>
                            <dl class="mt-3 text-sm">
                                <div><dt class="text-gray-500">Login</dt><dd class="break-all font-medium text-gray-900 dark:text-white">{{ accessResult.login }}</dd></div>
                                <div class="mt-3"><dt class="text-gray-500">Password Awal / Baru</dt><dd class="break-all font-mono text-lg font-bold tracking-wide text-gray-900 dark:text-white">{{ accessResult.initial_password }}</dd></div>
                            </dl>
                            <p class="mt-4 rounded-lg bg-amber-100 p-3 text-sm font-medium text-amber-900 dark:bg-amber-950 dark:text-amber-200">Password hanya ditampilkan sekali. Simpan atau berikan kepada penghuni sekarang.</p>
                            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                                <button type="button" class="btn-primary min-h-11" @click="copyText(accessText(), 'Data akses Tenant berhasil disalin.')">Salin Akses</button>
                                <form :action="route('tenants.portal.print-access', tenant.id)" method="post" target="_blank" class="w-full sm:w-auto">
                                    <input type="hidden" name="_token" :value="csrfToken" />
                                    <input type="hidden" name="login" :value="accessResult.login" />
                                    <input type="hidden" name="initial_password" :value="accessResult.initial_password" />
                                    <button type="submit" class="btn-secondary inline-flex min-h-11 w-full items-center justify-center gap-2 sm:w-auto">
                                        <Printer class="h-4 w-4" aria-hidden="true" />
                                        Cetak Akses
                                    </button>
                                </form>
                            </div>
                        </div>
                        <p v-if="copiedMessage" class="rounded-lg bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200" role="status">{{ copiedMessage }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Admin tidak dapat melihat password lama. Jika penghuni lupa, gunakan Reset Password untuk membuat password baru.</p>
                    </div>
                </Card>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <Card title="Informasi Pribadi">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Nama</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">No. Penghuni</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.tenant_number || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Telepon</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.phone || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Email</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.email || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">No. Identitas</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.identity_number || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Jenis Kelamin</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.gender === 'male' ? 'Laki-laki' : tenant.gender === 'female' ? 'Perempuan' : '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Tempat, Tanggal Lahir</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.birth_place ? tenant.birth_place + ', ' : '' }}{{ formatDate(tenant.birth_date) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt>
                                <dd><Badge :type="tenant.status" /></dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Alamat Asal" v-if="tenant.origin_address">
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ tenant.origin_address }}</p>
                    </Card>

                    <Card title="Pekerjaan & Pendidikan">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Pekerjaan</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.occupation || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Institusi</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ tenant.institution || '-' }}</dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Kontrak Aktif" v-if="tenant.rental_contracts && tenant.rental_contracts.length">
                        <div v-for="contract in tenant.rental_contracts" :key="contract.id" class="border-b border-gray-100 dark:border-gray-700 last:border-0 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center justify-between">
                                <div>
                                    <Link :href="route('rental-contracts.show', contract.id)" class="text-sm font-medium text-primary-600 hover:text-primary-800 dark:text-primary-400">{{ contract.contract_number }}</Link>
                                    <p class="text-xs text-gray-500">{{ contract.property?.name || '-' }} - {{ contract.room?.name || '-' }}</p>
                                </div>
                                <Badge :type="contract.status" />
                            </div>
                            <div class="mt-1 text-xs text-gray-500">
                                {{ contract.start_date }} s/d {{ contract.end_date || 'Tidak ditentukan' }}
                            </div>
                        </div>
                    </Card>

                    <Card title="Catatan" v-if="tenant.notes">
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ tenant.notes }}</p>
                    </Card>
                </div>

                <div class="space-y-6">
                    <Card title="Kontak Darurat">
                        <dl class="space-y-4">
                            <div class="flex items-center space-x-2">
                                <User class="h-4 w-4 text-gray-400" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ tenant.emergency_contact_name || '-' }}</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <Phone class="h-4 w-4 text-gray-400" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ tenant.emergency_contact_phone || '-' }}</span>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Kendaraan" v-if="tenant.vehicle_number">
                        <div class="flex items-center space-x-2">
                            <Car class="h-4 w-4 text-gray-400" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ tenant.vehicle_number }}</span>
                        </div>
                    </Card>
                </div>
            </div>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Penghuni" message="Apakah Anda yakin ingin menghapus penghuni ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
