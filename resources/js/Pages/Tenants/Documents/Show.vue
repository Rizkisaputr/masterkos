<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Download, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({ document: Object });
const showDeleteModal = ref(false);

function confirmDelete() { showDeleteModal.value = true; }
function deleteRecord() { router.delete(route('tenant-documents.destroy', props.document.id), { preserveScroll: true, onSuccess: () => { showDeleteModal.value = false; } }); }
function downloadFile() { window.open('/storage/' + props.document.file_path, '_blank'); }
function formatDate(val) { return val || '-'; }
</script>

<template>
    <DashboardLayout :title="document.document_type_label">
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ document.document_type_label }}</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Dokumen / Detail</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Link :href="route('tenant-documents.index')" class="btn-secondary inline-flex items-center space-x-1">
                        <ArrowLeft class="h-4 w-4" />
                        <span>Kembali</span>
                    </Link>
                    <button @click="downloadFile" class="btn-primary inline-flex items-center space-x-1">
                        <Download class="h-4 w-4" />
                        <span>Unduh</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <Card title="Informasi Dokumen">
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Jenis Dokumen</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ document.document_type_label }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Nomor Dokumen</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ document.document_number || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Penghuni</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ document.tenant?.name || '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Kadaluwarsa</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(document.expired_at) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">Tanggal Upload</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(document.created_at) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500 dark:text-gray-400">File</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">
                                    <a :href="'/storage/' + document.file_path" target="_blank" class="text-primary-600 hover:text-primary-800 dark:text-primary-400">{{ document.file_path }}</a>
                                </dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Catatan" v-if="document.notes">
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ document.notes }}</p>
                    </Card>
                </div>
            </div>

            <ConfirmDialog v-if="showDeleteModal" title="Hapus Dokumen" message="Apakah Anda yakin ingin menghapus dokumen ini?" confirm-text="Hapus" cancel-text="Batal" @confirm="deleteRecord" @cancel="showDeleteModal = false" />
        </div>
    </DashboardLayout>
</template>