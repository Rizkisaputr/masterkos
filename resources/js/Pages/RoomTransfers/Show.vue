<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Trash2, Check, X } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ transfer: Object });
const confirmDeleteModal = ref(false);

function formatDate(val) { return val || '-'; }

function confirmDelete() {
    confirmDeleteModal.value = true;
}

function deleteRecord() {
    router.delete(route('room-transfers.destroy', props.transfer.id), {
        preserveScroll: true,
        onSuccess: () => { confirmDeleteModal.value = false; }
    });
}

function approve() {
    router.post(route('room-transfers.approve', props.transfer.id), {}, { preserveScroll: true });
}

function cancel() {
    router.post(route('room-transfers.cancel', props.transfer.id), {}, { preserveScroll: true });
}
</script>

<template>
    <DashboardLayout :title="'Transfer Kamar #' + transfer.id">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Transfer Kamar #{{ transfer.id }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Transfer Kamar / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('room-transfers.index')" class="btn-secondary inline-flex items-center space-x-1">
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
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.rental_contract?.contract_number || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.tenant?.name || transfer.rental_contract?.tenant?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Dari Kamar</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.from_room?.name || transfer.from_room?.code || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Ke Kamar</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.to_room?.name || transfer.to_room?.code || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Transfer</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(transfer.transfer_date) }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Riwayat">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Diajukan Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.createdBy?.name || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Diajukan Pada</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(transfer.created_at) }}</dd>
                        </div>
                        <div v-if="transfer.updatedBy">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Diperbarui Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.updatedBy?.name || '-' }}</dd>
                        </div>
                        <div v-if="transfer.approvedBy">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Disetujui Oleh</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.approvedBy?.name || '-' }}</dd>
                        </div>
                        <div v-if="transfer.approved_at">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Disetujui Pada</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(transfer.approved_at) }}</dd>
                        </div>
                    </dl>
                </Card>

                <Card title="Alasan & Catatan">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Alasan</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.reason || '-' }}</dd>
                        </div>
                        <div v-if="transfer.notes">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Catatan</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ transfer.notes }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <Card v-if="transfer.status === 'draft' || transfer.status === 'pending'" title="Aksi">
                <div class="flex items-center space-x-3">
                    <button v-if="transfer.status === 'pending'" @click="approve" class="btn-primary inline-flex items-center space-x-1">
                        <Check class="h-4 w-4" />
                        <span>Setujui</span>
                    </button>
                    <button @click="cancel" class="btn-secondary inline-flex items-center space-x-1">
                        <X class="h-4 w-4" />
                        <span>Batal</span>
                    </button>
                    <Link :href="route('room-transfers.edit', transfer.id)" class="btn-secondary inline-flex items-center space-x-1">
                        <Pencil class="h-4 w-4" />
                        <span>Edit</span>
                    </Link>
                </div>
            </Card>

            <ConfirmDialog v-if="confirmDeleteModal" title="Hapus Transfer" message="Apakah Anda yakin ingin menghapus transfer kamar ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="confirmDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>
