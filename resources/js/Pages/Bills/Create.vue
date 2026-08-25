<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import axios from 'axios';
import { ref, watch } from 'vue';

const props = defineProps({ tenants: Array });
const tenantContext = ref(null);
const lookupError = ref('');
const loadingContext = ref(false);
let lookupSequence = 0;

const form = useForm({
    tenant_id: '',
    subtotal: '',
    discount: 0,
    late_fee: 0,
    status: 'draft',
    notes: '',
});

watch(() => form.tenant_id, async tenantId => {
    const sequence = ++lookupSequence;
    tenantContext.value = null;
    lookupError.value = '';
    form.subtotal = '';
    form.clearErrors('tenant_id');
    if (!tenantId) return;

    loadingContext.value = true;
    try {
        const { data } = await axios.get(route('bills.tenant-context', tenantId));
        if (sequence !== lookupSequence) return;
        tenantContext.value = data;
        form.subtotal = data.suggested_subtotal;
    } catch (error) {
        if (sequence !== lookupSequence) return;
        lookupError.value = error.response?.data?.errors?.tenant_id?.[0] || 'Konteks tagihan penghuni tidak dapat dimuat.';
    } finally {
        if (sequence === lookupSequence) loadingContext.value = false;
    }
});

const formatDate = value => value
    ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${value}T00:00:00Z`))
    : '-';

function submit() {
    form.post(route('bills.store'));
}
</script>

<template>
    <DashboardLayout title="Buat Tagihan">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Buat Tagihan</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Tagihan / Buat</p>
                </div>
                <Link :href="route('bills.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormSelect v-model="form.tenant_id" label="Penghuni" :options="(tenants || []).map(t => ({value: t.id, label: t.name}))" :error="form.errors.tenant_id || lookupError" required />

                    <div v-if="loadingContext" class="rounded-lg border border-gray-200 p-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">Memuat kontrak dan jadwal tagihan...</div>

                    <div v-if="tenantContext" class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-900 dark:bg-emerald-950/20">
                        <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                            <div><p class="text-gray-500 dark:text-gray-400">Kontrak Aktif</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ tenantContext.contract.contract_number }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Properti / Kamar</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ tenantContext.property.name }} / {{ tenantContext.room.code }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Periode Tagihan</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ formatDate(tenantContext.billing_period_start) }} – {{ formatDate(tenantContext.billing_period_end) }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Jatuh Tempo</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ formatDate(tenantContext.due_date) }}</p></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <CurrencyInput v-model="form.subtotal" label="Subtotal" :error="form.errors.subtotal" required />
                        <CurrencyInput v-model="form.discount" label="Diskon" :error="form.errors.discount" />
                        <CurrencyInput v-model="form.late_fee" label="Denda" :error="form.errors.late_fee" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.status" label="Status" :options="[
                            {value: 'draft', label: 'Draft'},
                            {value: 'unpaid', label: 'Belum Bayar'},
                            {value: 'partial', label: 'Sebagian'},
                            {value: 'paid', label: 'Lunas'},
                            {value: 'overdue', label: 'Terlambat'},
                            {value: 'cancelled', label: 'Dibatalkan'},
                        ]" :error="form.errors.status" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('bills.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing || loadingContext || !tenantContext">
                            <Save class="h-4 w-4" />
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
