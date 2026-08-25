<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import axios from 'axios';
import { computed, ref, watch } from 'vue';

const props = defineProps({ tenants: Array, paymentMethods: Array });
const tenantContext = ref(null);
const lookupError = ref('');
const loadingContext = ref(false);
let lookupSequence = 0;

const form = useForm({
    bill_id: '',
    tenant_id: '',
    payment_method_id: '',
    payment_date: '',
    amount: '',
    reference_number: '',
    notes: '',
});

const billOptions = computed(() => (tenantContext.value?.bills || []).map(bill => ({
    value: bill.id,
    label: `${bill.bill_number} • Sisa Rp${Number(bill.remaining_amount).toLocaleString('id-ID')} • Jatuh tempo ${formatDate(bill.due_date)}`,
})));

const formatDate = value => value
    ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${value}T00:00:00Z`))
    : '-';

watch(() => form.tenant_id, async tenantId => {
    const sequence = ++lookupSequence;
    tenantContext.value = null;
    lookupError.value = '';
    form.bill_id = '';
    form.clearErrors('tenant_id', 'bill_id');
    if (!tenantId) return;

    loadingContext.value = true;
    try {
        const { data } = await axios.get(route('payments.tenant-context', tenantId));
        if (sequence !== lookupSequence) return;
        tenantContext.value = data;
        if (data.bills.length === 1) form.bill_id = data.bills[0].id;
    } catch (error) {
        if (sequence !== lookupSequence) return;
        lookupError.value = error.response?.data?.errors?.tenant_id?.[0] || 'Konteks pembayaran penghuni tidak dapat dimuat.';
    } finally {
        if (sequence === lookupSequence) loadingContext.value = false;
    }
});

function submit() {
    form.post(route('payments.store'));
}
</script>

<template>
    <DashboardLayout title="Catat Pembayaran">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Catat Pembayaran</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Pembayaran / Buat</p>
                </div>
                <Link :href="route('payments.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormSelect v-model="form.tenant_id" label="Penghuni" :options="(tenants || []).map(t => ({value: t.id, label: t.name}))" :error="form.errors.tenant_id || lookupError" required />

                    <div v-if="loadingContext" class="rounded-lg border border-gray-200 p-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">Memuat kontrak aktif dan tagihan...</div>

                    <div v-if="tenantContext" class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-900 dark:bg-emerald-950/20">
                        <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-3">
                            <div><p class="text-gray-500 dark:text-gray-400">Kontrak Aktif</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ tenantContext.contract.contract_number }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Properti</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ tenantContext.property.name }}</p></div>
                            <div><p class="text-gray-500 dark:text-gray-400">Kamar</p><p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ tenantContext.room.code }}<span v-if="tenantContext.room.name !== tenantContext.room.code"> — {{ tenantContext.room.name }}</span></p></div>
                        </div>
                    </div>

                    <FormSelect v-if="tenantContext?.bills.length" v-model="form.bill_id" label="Tagihan" :options="billOptions" :error="form.errors.bill_id" required />
                    <div v-else-if="tenantContext" class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">Tidak ada tagihan yang belum dibayar untuk penghuni ini.</div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.payment_method_id" label="Metode Pembayaran" :options="(paymentMethods || []).map(m => ({value: m.id, label: m.name}))" :error="form.errors.payment_method_id" required />
                        <FormInput v-model="form.payment_date" label="Tanggal Bayar" :error="form.errors.payment_date" type="date" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.amount" label="Jumlah" :error="form.errors.amount" required />
                        <FormInput v-model="form.reference_number" label="No. Referensi" :error="form.errors.reference_number" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('payments.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing || loadingContext || !tenantContext || !form.bill_id">
                            <Save class="h-4 w-4" />
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
