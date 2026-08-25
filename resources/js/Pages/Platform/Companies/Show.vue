<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Trash2 } from '@lucide/vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import Badge from '@/Components/Badge.vue';
import FormSelect from '@/Components/FormSelect.vue';

const props = defineProps({ company: Object, features: Array, plans: Array, availableUsers: Array });
const planForm = useForm({ plan_id: props.company.plan_assignment?.plan_id || '', starts_at: props.company.plan_assignment?.starts_at?.slice(0, 10) || '', ends_at: props.company.plan_assignment?.ends_at?.slice(0, 10) || '', notes: props.company.plan_assignment?.notes || '' });
const memberForm = useForm({ user_id: '', membership_type: 'customer', is_default: false });
const overrideForms = ref(Object.fromEntries(props.features.map(feature => [feature.id, { enabled: feature.override ?? true, reason: feature.override_reason || '' }])));
const membershipForms = ref(Object.fromEntries((props.company.memberships || []).map(member => [member.id, { membership_type: member.membership_type, status: member.status, is_default: member.is_default }])));
const options = values => values.map(value => ({ value, label: value.charAt(0).toUpperCase() + value.slice(1) }));
function savePlan() { planForm.put(route('platform.companies.plan.update', props.company.id), { preserveScroll: true }); }
function saveOverride(feature) { router.put(route('platform.companies.feature-overrides.update', props.company.id), { feature_id: feature.id, ...overrideForms.value[feature.id] }, { preserveScroll: true }); }
function removeOverride(feature) { router.delete(route('platform.companies.feature-overrides.destroy', [props.company.id, feature.id]), { preserveScroll: true }); }
function addMember() { memberForm.post(route('platform.companies.memberships.store', props.company.id), { preserveScroll: true, onSuccess: () => memberForm.reset() }); }
function saveMember(member) { router.put(route('platform.companies.memberships.update', [props.company.id, member.id]), membershipForms.value[member.id], { preserveScroll: true }); }
</script>

<template>
    <Head :title="`Company ${company.name}`" />
    <AuthenticatedLayout>
        <div class="space-y-6">
            <div><Link :href="route('platform.companies.index')" class="inline-flex items-center gap-2 text-sm text-primary-600"><ArrowLeft class="h-4 w-4" /> Kembali ke Companies</Link><h1 class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ company.name }}</h1></div>

            <Card title="Informasi Company">
                <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"><div><dt class="text-xs text-gray-500">Code</dt><dd class="font-medium dark:text-white">{{ company.code }}</dd></div><div><dt class="text-xs text-gray-500">Owner</dt><dd class="font-medium dark:text-white">{{ company.owner_name || '-' }}</dd></div><div><dt class="text-xs text-gray-500">Status</dt><dd><Badge :type="company.status" /></dd></div><div><dt class="text-xs text-gray-500">Properti</dt><dd class="font-medium dark:text-white">{{ company.properties_count }}</dd></div></dl>
            </Card>

            <Card title="Plan Aktif">
                <form class="grid gap-4 md:grid-cols-4" @submit.prevent="savePlan"><FormSelect v-model="planForm.plan_id" label="Plan" :options="plans" option-value="id" option-label="name" :error="planForm.errors.plan_id" required /><div><label class="text-sm dark:text-gray-300">Mulai</label><input v-model="planForm.starts_at" type="date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" /></div><div><label class="text-sm dark:text-gray-300">Berakhir</label><input v-model="planForm.ends_at" type="date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" /></div><div class="flex items-end"><button class="btn-primary" :disabled="planForm.processing">Simpan Plan</button></div><p v-if="planForm.errors.ends_at" class="text-sm text-red-600">{{ planForm.errors.ends_at }}</p></form>
            </Card>

            <Card title="Feature Matrix">
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700"><thead><tr class="text-left text-xs uppercase text-gray-500"><th class="p-3">Feature</th><th class="p-3">Plan</th><th class="p-3">Override</th><th class="p-3">Effective</th><th class="p-3">Dependency</th><th class="p-3">Aksi</th></tr></thead><tbody class="divide-y dark:divide-gray-700"><tr v-for="feature in features" :key="feature.id"><td class="p-3"><div class="font-medium dark:text-white">{{ feature.name }}</div><div class="text-xs text-gray-500">{{ feature.key }}</div></td><td class="p-3"><Badge :type="feature.plan_enabled ? 'active' : 'inactive'">{{ feature.plan_enabled ? 'ON' : 'OFF' }}</Badge></td><td class="p-3"><select v-model="overrideForms[feature.id].enabled" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"><option :value="true">ON</option><option :value="false">OFF</option></select></td><td class="p-3"><span :class="feature.effective ? 'text-green-600' : 'text-gray-500'">{{ feature.effective ? 'ON' : 'OFF' }}</span></td><td class="p-3 text-xs text-gray-600 dark:text-gray-300"><span v-if="!feature.dependencies.length">—</span><span v-else>{{ feature.dependencies.map(item => item.name).join(', ') }}</span></td><td class="p-3"><div class="flex gap-2"><button @click="saveOverride(feature)" class="text-sm text-primary-600">Simpan</button><button v-if="feature.override !== null" @click="removeOverride(feature)" class="text-red-600" title="Hapus override"><Trash2 class="h-4 w-4" /></button></div><p v-if="$page.props.errors?.enabled" class="mt-1 max-w-xs text-xs text-red-600">{{ $page.props.errors.enabled }}</p></td></tr></tbody></table></div>
            </Card>

            <Card title="Membership">
                <form class="mb-6 grid gap-4 md:grid-cols-4" @submit.prevent="addMember"><FormSelect v-model="memberForm.user_id" label="User" :options="availableUsers" option-value="id" option-label="email" :error="memberForm.errors.user_id" required /><FormSelect v-model="memberForm.membership_type" label="Tipe" :options="options(['customer','operator'])" required /><label class="flex items-center gap-2 pt-7 text-sm dark:text-gray-300"><input v-model="memberForm.is_default" type="checkbox" /> Default</label><div class="flex items-end"><button class="btn-primary" :disabled="memberForm.processing">Tambah Member</button></div></form>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700"><thead><tr class="text-left text-xs uppercase text-gray-500"><th class="p-3">User</th><th class="p-3">Tipe</th><th class="p-3">Status</th><th class="p-3">Default</th><th class="p-3">Joined At</th><th class="p-3">Aksi</th></tr></thead><tbody class="divide-y dark:divide-gray-700"><tr v-for="member in company.memberships" :key="member.id"><td class="p-3"><div class="font-medium dark:text-white">{{ member.user?.name || 'User tidak tersedia' }}</div><div class="text-xs text-gray-500">{{ member.user?.email || '-' }}</div></td><td class="p-3"><select v-model="membershipForms[member.id].membership_type" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"><option value="customer">Customer</option><option value="operator">Operator</option></select></td><td class="p-3"><select v-model="membershipForms[member.id].status" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"><option value="active">Aktif</option><option value="suspended">Suspend</option><option value="revoked">Revoke</option></select></td><td class="p-3"><input v-model="membershipForms[member.id].is_default" type="checkbox" /></td><td class="p-3 text-sm dark:text-gray-300">{{ member.joined_at ? new Date(member.joined_at).toLocaleDateString('id-ID') : '-' }}</td><td class="p-3"><button @click="saveMember(member)" class="text-sm text-primary-600">Simpan</button></td></tr></tbody></table></div>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>
