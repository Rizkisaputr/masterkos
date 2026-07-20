<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, Phone, Mail, User, MapPin, Car, Briefcase, Building2, IdCard, Heart } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ tenant: Object });
const showDeleteModal = ref(false);

function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('tenants.destroy', props.tenant.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

function formatDate(val) { return val || '-'; }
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
                                {{ contract.start_date }} s/d {{ contract.end_date || '-' }}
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
