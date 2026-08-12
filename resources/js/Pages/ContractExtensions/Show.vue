<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Check, X, Trash2, Copy } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ extension: Object });
const confirmDeleteModal = ref(false);

function formatDate(val) { return val || '-'; }
function formatPrice(val) { return val ? 'Rp ' + Number(val).toLocaleString('id-ID') : '-'; }

function confirmDelete() {
    confirmDeleteModal.value = true;
}

function deleteRecord() {
    router.delete(route('contract-extensions.destroy', props.extension.id), {
        preserveScroll: true,
        onSuccess: () => { confirmDeleteModal.value = false; }
    });
}

function approve() {
    router.post(route('contract-extensions.approve', props.extension.id), {}, { preserveScroll: true });
}

function reject() {
    router.post(route('contract-extensions.reject', props.extension.id), {}, { preserveScroll: true });
}

function cancel() {
    router.post(route('contract-extensions.cancel', props.extension.id), {}, { preserveScroll: true });
}
</script>

<template>
    <DashboardLayout :title="'Perpanjangan Sewa #' + extension.id">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Perpanjangan Sewa #{{ extension.id }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Perpanjangan Sewa / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('contract-extensions.index')" class="btn-secondary inline-flex items-center space-x-1">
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
                <Card title="Informasi Kontrak">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">No. Kontrak</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ extension.rental_contract?.contract_number || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ extension.rental_contract?.tenant?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Kamar</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ extension.rental_contract?.room?.name || extension.rental_contract?.room?.code || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Properti</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ extension.rental_contract?.property?.name || '-' }}</dd>
                        </div>
                    </dl>
                </Card>

                <Card title="Detail Perpanjangan">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Status</dt>
                            <dd><Badge :type="extension.status" /></dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Berakhir (Sebelumnya)</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(extension.previous_end_date) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Berakhir (Baru)</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(extension.new_end_date) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Durasi Perpanjangan</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ extension.extension_duration ? extension.extension_duration + ' bulan' : '-' }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Harga Sewa">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Harga Sewa (Sebelumnya)</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(extension.previous_price) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Harga Sewa (Baru)</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatPrice(extension.new_price) }}</dd>
                        </div>
                    </dl>
                </Card>

                <Card title="Riwayat">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Diajukan Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ extension.createdBy?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Diajukan Pada</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(extension.created_at) }}</dd>
                        </div>
                        <div v-if="extension.updatedBy">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Diperbarui Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ extension.updatedBy?.name || '-' }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <Card title="Catatan" v-if="extension.notes">
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ extension.notes }}</p>
            </Card>

            <Card v-if="extension.status === 'pending'" title="Aksi">
                <div class="flex items-center space-x-3">
                    <button @click="approve" class="btn-primary inline-flex items-center space-x-1">
                        <Check class="h-4 w-4" />
                        <span>Setujui</span>
                    </button>
                    <button @click="reject" class="btn-danger inline-flex items-center space-x-1">
                        <X class="h-4 w-4" />
                        <span>Tolak</span>
                    </button>
                    <button @click="cancel" class="btn-secondary inline-flex items-center space-x-1">
                        <X class="h-4 w-4" />
                        <span>Batal</span>
                    </button>
                </div>
            </Card>

            <ConfirmDialog v-if="confirmDeleteModal" title="Hapus Perpanjangan" message="Apakah Anda yakin ingin menghapus perpanjangan sewa ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="confirmDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
