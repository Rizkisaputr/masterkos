<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';
import FormSelect from '@/Components/FormSelect.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import { computed, watch } from 'vue';

const props = defineProps({
    tenants: Object,
    properties: Object,
    rooms: Array,
    onboarding: Object,
});

const form = useForm({
    tenant_id: props.onboarding?.tenant_id || '',
    property_id: props.onboarding?.property_id || '',
    room_id: props.onboarding?.room_id || '',
    start_date: '',
    lease_term_type: 'fixed_term',
    end_date: '',
    rental_cycle: 'monthly',
    rental_duration: '',
    rental_price: '',
    deposit_amount: '',
    administration_fee: '',
    due_day: '',
    billing_anchor_date: '',
    billing_interval_months: 1,
    next_due_date: '',
    late_fee_type: 'percentage',
    late_fee_amount: '',
    status: 'draft',
    notes: '',
    onboarding: props.onboarding?.active || false,
});

const tenantOptions = computed(() => Object.entries(props.tenants || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const propertyOptions = computed(() => Object.entries(props.properties || {}).map(([id, name]) => ({ value: Number(id), label: name })));
const roomOptions = computed(() => (props.rooms || [])
    .filter(room => !form.property_id || room.property_id === Number(form.property_id))
    .map(room => ({ value: room.id, label: room.name ? `${room.code} - ${room.name}` : room.code })));

watch(() => form.room_id, roomId => {
    const room = (props.rooms || []).find(item => item.id === Number(roomId));
    if (room && !form.rental_price) form.rental_price = Number(room.current_price);
});

watch(() => form.rental_cycle, cycle => {
    const intervals = { monthly: 1, quarterly: 3, semiannual: 6, annual: 12 };
    if (intervals[cycle]) form.billing_interval_months = intervals[cycle];
    else {
        form.billing_anchor_date = '';
        form.billing_interval_months = '';
        form.next_due_date = '';
    }
});

watch(() => form.lease_term_type, type => {
    if (type === 'open_ended') {
        form.end_date = '';
        form.rental_cycle = 'monthly';
        form.billing_interval_months = 1;
        form.status = 'active';
        if (!form.billing_anchor_date) form.billing_anchor_date = form.start_date;
    }
});

watch(() => form.start_date, value => {
    if (form.lease_term_type === 'open_ended' && !form.billing_anchor_date) form.billing_anchor_date = value;
});

function submit() {
    form.post(route('rental-contracts.store'));
}
</script>

<template>
    <DashboardLayout title="Tambah Kontrak Sewa">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Kontrak Sewa</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Kontrak Sewa / Tambah</p>
                </div>
                <Link :href="route('rental-contracts.index')" class="btn-secondary inline-flex items-center space-x-1">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Kembali</span>
                </Link>
            </div>

            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <div v-if="onboarding?.active" class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/30 dark:text-blue-100">
                        <strong>Current agreement saat onboarding.</strong> Isi tanggal mulai dan berakhir sesuai kesepakatan yang berlaku sekarang. Jangan memakai tanggal masuk historis bila tanggal kontrak lama tidak diketahui.
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.tenant_id" label="Penghuni" :options="tenantOptions" :error="form.errors.tenant_id" required />
                        <FormSelect v-model="form.property_id" label="Properti" :options="propertyOptions" :error="form.errors.property_id" required />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.room_id" label="Kamar" :options="roomOptions" :error="form.errors.room_id" required />
                        <CurrencyInput v-model="form.rental_price" label="Harga Sewa" :error="form.errors.rental_price" required />
                    </div>

                    <FormSelect v-model="form.lease_term_type" label="Jenis Masa Sewa" :options="[
                        {value: 'open_ended', label: 'Bulanan Berjalan / Tanpa Tanggal Akhir'},
                        {value: 'fixed_term', label: 'Kontrak dengan Tanggal Berakhir'},
                    ]" :error="form.errors.lease_term_type" required />

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.start_date" label="Tanggal Mulai" :error="form.errors.start_date" type="date" />
                        <FormInput v-if="form.lease_term_type === 'fixed_term'" v-model="form.end_date" label="Tanggal Berakhir" :error="form.errors.end_date" type="date" />
                        <div v-else class="rounded-lg bg-gray-50 p-3 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">Tanggal berakhir: <strong>Tidak ditentukan</strong></div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormSelect v-model="form.rental_cycle" label="Siklus Sewa" :disabled="form.lease_term_type === 'open_ended'" :options="[
                            {value: 'daily', label: 'Harian'},
                            {value: 'weekly', label: 'Mingguan'},
                            {value: 'monthly', label: 'Bulanan'},
                            {value: 'quarterly', label: '3 Bulanan'},
                            {value: 'semiannual', label: '6 Bulanan'},
                            {value: 'annual', label: 'Tahunan'},
                        ]" :error="form.errors.rental_cycle" />
                        <FormInput v-model="form.rental_duration" label="Durasi Sewa" :error="form.errors.rental_duration" type="number" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.deposit_amount" label="Deposit" :error="form.errors.deposit_amount" />
                        <CurrencyInput v-model="form.administration_fee" label="Biaya Administrasi" :error="form.errors.administration_fee" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <FormInput v-model="form.due_day" label="Tanggal Jatuh Tempo (1-31)" :error="form.errors.due_day" type="number" min="1" max="31" />
                        <FormSelect v-model="form.late_fee_type" label="Tipe Denda" :options="[{value: 'percentage', label: 'Persentase'}, {value: 'fixed', label: 'Nominal Tetap'}]" :error="form.errors.late_fee_type" />
                    </div>

                    <div v-if="['monthly','quarterly','semiannual','annual'].includes(form.rental_cycle)" class="rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/30">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Jadwal tagihan otomatis</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Isi ketiganya agar tagihan dapat diterbitkan otomatis. Tanggal anchor menjaga tanggal asli, termasuk aturan akhir bulan.</p>
                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                            <FormInput v-model="form.billing_anchor_date" label="Tanggal anchor" :error="form.errors.billing_anchor_date" type="date" />
                            <FormInput v-model="form.billing_interval_months" label="Interval (bulan)" :error="form.errors.billing_interval_months" type="number" min="1" max="120" />
                            <FormInput v-model="form.next_due_date" label="Jatuh tempo berikutnya" :error="form.errors.next_due_date" type="date" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <CurrencyInput v-model="form.late_fee_amount" label="Jumlah Denda" :error="form.errors.late_fee_amount" />
                        <FormSelect v-model="form.status" label="Status" :options="[
                            {value: 'draft', label: 'Draft'},
                            {value: 'active', label: 'Aktif'},
                            {value: 'completed', label: 'Selesai'},
                            {value: 'cancelled', label: 'Dibatalkan'},
                        ]" :error="form.errors.status" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                        <textarea v-model="form.notes" rows="3" class="block w-full rounded-lg border px-3 py-2 text-sm shadow-sm transition-colors focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:bg-gray-700 dark:text-gray-100 dark:border-gray-600 border-gray-300 text-gray-900 placeholder-gray-400"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('rental-contracts.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary inline-flex items-center space-x-1" :disabled="form.processing">
                            <Save class="h-4 w-4" />
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
