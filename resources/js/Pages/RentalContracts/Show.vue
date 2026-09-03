<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ contract: Object });
const showDeleteModal = ref(false);

function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('rental-contracts.destroy', props.contract.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }

const cycleLabels = { daily: 'Harian', weekly: 'Mingguan', monthly: 'Bulanan', quarterly: '3 Bulanan', semiannual: '6 Bulanan', annual: 'Tahunan' };
function formatPrice(val) { return val ? 'Rp ' + Number(val).toLocaleString('id-ID') : '-'; }
</script>

<template>
    <DashboardLayout :title="contract.contract_number">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ contract.contract_number }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Kontrak Sewa / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('rental-contracts.index')" class="btn-secondary inline-flex items-center space-x-1">
                        <ArrowLeft class="h-4 w-4" />
                        <span>Kembali</span>
                    </Link>
                    <Link :href="route('rental-contracts.edit', contract.id)" class="btn-primary inline-flex items-center space-x-1">
                        <Pencil class="h-4 w-4" />
                        <span>Edit</span>
                    </Link>
                    <button @click="confirmDelete" class="btn-danger inline-flex items-center space-x-1">
                        <Trash2 class="h-4 w-4" />
                        <span>Hapus</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Informasi Kontrak">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">No. Kontrak</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ contract.contract_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ contract.tenant?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Properti</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ contract.property?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kamar</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ contract.room?.name || contract.room_id || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt>
                            <dd><Badge :type="contract.status" /></dd>
                        </div>
                    </dl>
                </Card>

                <Card title="Detail Sewa">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Periode Sewa</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ contract.start_date || '-' }} s/d {{ contract.end_date || 'Tidak ditentukan' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Siklus Sewa</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ cycleLabels[contract.rental_cycle] || contract.rental_cycle }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Durasi</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ contract.rental_duration || '-' }} bulan</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Harga Sewa</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(contract.rental_price) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Deposit</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(contract.deposit_amount) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Biaya Administrasi</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(contract.administration_fee) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Jatuh Tempo</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ contract.due_day ? 'Tanggal ' + contract.due_day : '-' }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <Card title="Catatan" v-if="contract.notes">
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ contract.notes }}</p>
            </Card>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Kontrak" message="Yakin ingin menghapus kontrak ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
