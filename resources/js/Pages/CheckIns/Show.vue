<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ checkIn: Object });
const showDeleteModal = ref(false);

function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('check-ins.destroy', props.checkIn.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

function formatPrice(val) { return val ? 'Rp ' + Number(val).toLocaleString('id-ID') : '-'; }
</script>

<template>
    <DashboardLayout title="Detail Check-in">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Detail Check-in</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Check-in / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('check-ins.index')" class="btn-secondary inline-flex items-center space-x-1">
                        <ArrowLeft class="h-4 w-4" />
                        <span>Kembali</span>
                    </Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1">
                        <Trash2 class="h-4 w-4" />
                        <span>Hapus</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Check-in">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.tenant?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kontrak Sewa</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.rentalContract?.contract_number || checkIn.rental_contract_id || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kamar</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.room?.name || checkIn.room?.code || checkIn.room_id || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Waktu Check-in</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.check_in_at || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Ditangani Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.handledBy?.name || checkIn.handled_by || '-' }}</dd>
                        </div>
                    </dl>
                </Card>

                <Card title="Detail Teknis">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Meteran Listrik Awal</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.initial_electricity_meter ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Meteran Air Awal</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.initial_water_meter ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Jumlah Kunci</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkIn.key_quantity ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Deposit Diterima</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(checkIn.deposit_received) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kondisi Kamar</dt>
                            <dd class="text-sm text-gray-700 dark:text-gray-300">{{ checkIn.room_condition || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Catatan Inspeksi</dt>
                            <dd class="text-sm text-gray-700 dark:text-gray-300">{{ checkIn.inspection_notes || '-' }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Check-in" message="Yakin ingin menghapus data check-in ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
