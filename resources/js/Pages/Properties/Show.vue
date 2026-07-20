<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, Building2, MapPin, Phone, Mail, User } from '@lucide/vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { ref } from 'vue';

const props = defineProps({
    property: Object,
});

const showDeleteModal = ref(false);

function confirmDelete() {
    showDeleteModal.value = true;
}

function deleteProperty() {
    router.delete(route('properties.destroy', props.property.id), {
        preserveScroll: true,
        onSuccess: () => { showDeleteModal.value = false; },
    });
}
</script>

<template>
    <DashboardLayout :title="property.name">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ property.name }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ property.code }} / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('properties.index')" class="btn-secondary inline-flex items-center space-x-1">
                        <ArrowLeft class="h-4 w-4" />
                        <span>Kembali</span>
                    </Link>
                    <Link :href="route('properties.edit', property.id)" class="btn-primary inline-flex items-center space-x-1">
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
                    <Card title="Informasi Umum">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Kode</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ property.code }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Nama</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ property.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Pengelola</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ property.manager_name || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt>
                                <dd><Badge :type="property.is_active ? 'active' : 'inactive'" /></dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Alamat">
                        <p class="text-sm text-gray-700 dark:text-gray-300">
                            {{ property.address || '-' }}<br v-if="property.address" />
                            <template v-if="property.village">{{ property.village }}, </template>
                            <template v-if="property.district">{{ property.district }}, </template>
                            <template v-if="property.city">{{ property.city }}</template>
                            <template v-if="property.province"><br />{{ property.province }}</template>
                            <template v-if="property.postal_code"> - {{ property.postal_code }}</template>
                        </p>
                    </Card>

                    <Card title="Kontak">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex items-center space-x-2">
                                <Phone class="h-4 w-4 text-gray-400" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ property.phone || '-' }}</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <Mail class="h-4 w-4 text-gray-400" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ property.email || '-' }}</span>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Deskripsi" v-if="property.description">
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ property.description }}</p>
                    </Card>
                </div>

                <div class="space-y-6">
                    <Card title="Statistik">
                        <dl class="space-y-4">
                            <div class="flex items-center justify-between">
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Bangunan</dt>
                                <dd class="text-lg font-bold text-gray-900 dark:text-white">{{ property.buildings ? property.buildings.length : 0 }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Total Kamar</dt>
                                <dd class="text-lg font-bold text-gray-900 dark:text-white">{{ property.rooms ? property.rooms.length : 0 }}</dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Bangunan" v-if="property.buildings && property.buildings.length">
                        <ul class="space-y-2">
                            <li v-for="building in property.buildings" :key="building.id" class="flex items-center space-x-2 text-sm">
                                <Building2 class="h-4 w-4 text-gray-400" />
                                <Link :href="route('buildings.show', building.id)" class="text-primary-600 hover:text-primary-800 dark:text-primary-400">
                                    {{ building.name }}
                                </Link>
                                <Badge type="active" v-if="building.is_active" />
                                <Badge type="inactive" v-else />
                            </li>
                        </ul>
                    </Card>
                </div>
            </div>

            <ConfirmDialog
                v-if="showDeleteModal"
                title="Hapus Properti"
                message="Apakah Anda yakin ingin menghapus properti ini? Semua data terkait akan ikut terhapus."
                confirm-text="Hapus"
                cancel-text="Batal"
                @confirm="deleteProperty"
                @cancel="showDeleteModal = false"
            />
        </div>
    </DashboardLayout>
</template>
