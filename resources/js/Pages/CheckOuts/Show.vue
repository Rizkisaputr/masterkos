<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ checkOut: Object });
const showDeleteModal = ref(false);

function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('check-outs.destroy', props.checkOut.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

function formatPrice(val) { return val ? 'Rp ' + Number(val).toLocaleString('id-ID') : '-'; }
</script>

<template>
    <DashboardLayout title="Detail Check-out">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Detail Check-out</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Check-out / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('check-outs.index')" class="btn-secondary inline-flex items-center space-x-1">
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
                <Card title="Informasi Check-out">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkOut.tenant?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kontrak Sewa</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkOut.rentalContract?.contract_number || checkOut.rental_contract_id || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kamar</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkOut.room?.name || checkOut.room?.code || checkOut.room_id || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Waktu Check-out</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkOut.check_out_at || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Ditangani Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkOut.handledBy?.name || checkOut.handled_by || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kondisi Kamar</dt>
                            <dd class="text-sm text-gray-700 dark:text-gray-300">{{ checkOut.room_condition || '-' }}</dd>
                        </div>
                    </dl>
                </Card>

                <Card title="Detail Keuangan">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Meteran Listrik Akhir</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkOut.final_electricity_meter ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Meteran Air Akhir</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ checkOut.final_water_meter ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Biaya Kerusakan</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(checkOut.damage_cost) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Tagihan Belum Dibayar</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(checkOut.unpaid_bill_amount) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Jumlah Deposit</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(checkOut.deposit_amount) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Potongan Deposit</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(checkOut.deposit_deduction) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Refund Deposit</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(checkOut.deposit_refund) }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <Card title="Catatan Inspeksi" v-if="checkOut.inspection_notes">
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ checkOut.inspection_notes }}</p>
            </Card>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Check-out" message="Yakin ingin menghapus data check-out ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
