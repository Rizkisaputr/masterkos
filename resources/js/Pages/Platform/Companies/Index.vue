<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Plus } from '@lucide/vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';

const props = defineProps({ companies: Object, filters: Object, plans: Array, statuses: Array });
const search = ref(props.filters?.search || '');
const columns = [
    { key: 'name', label: 'Company', sortable: false }, { key: 'code', label: 'Code', sortable: false },
    { key: 'owner_name', label: 'Owner', sortable: false }, { key: 'plan', label: 'Plan Aktif', sortable: false },
    { key: 'members', label: 'Member', sortable: false }, { key: 'properties', label: 'Properti', sortable: false },
    { key: 'status', label: 'Status', sortable: false },
];
const rows = computed(() => (props.companies?.data || []).map(company => ({
    ...company, plan: company.plan_assignment?.status === 'active' ? company.plan_assignment?.plan?.name : '-',
    members: company.active_members_count, properties: company.properties_count,
})));
const meta = computed(() => { const { data, ...meta } = props.companies || {}; return data ? meta : null; });
function visit(extra = {}) { router.get(route('platform.companies.index'), { ...props.filters, search: search.value, ...extra }, { preserveState: true, replace: true }); }
</script>

<template>
    <Head title="Platform Companies" />
    <AuthenticatedLayout>
        <Card>
            <div class="mb-4 flex justify-end">
                <Link :href="route('platform.companies.create')" class="btn-primary inline-flex items-center gap-2"><Plus class="h-4 w-4" /> Tambah Company</Link>
            </div>
            <DataTable title="Platform Companies" description="Kelola plan, feature, dan membership setiap Company." :columns="columns" :rows="rows" :meta="meta" :search-value="search" search-placeholder="Cari nama, code, slug, atau owner..." @update:search-value="value => { search = value; visit({ page: 1 }) }" @page-change="page => visit({ page })">
                <template #filters>
                    <select :value="filters?.status || ''" @change="visit({ status: $event.target.value, page: 1 })" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        <option value="">Semua Status</option><option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <select :value="filters?.plan_id || ''" @change="visit({ plan_id: $event.target.value, page: 1 })" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        <option value="">Semua Plan</option><option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
                    </select>
                </template>
                <template #cell-name="{ row }"><div class="font-medium text-gray-900 dark:text-white">{{ row.name }}</div><div class="text-xs text-gray-500">{{ row.slug }}</div></template>
                <template #cell-status="{ row }"><Badge :type="row.status" /></template>
                <template #actions="{ row }"><Link :href="route('platform.companies.show', row.id)" class="inline-flex items-center gap-1 text-primary-600 hover:text-primary-800"><Eye class="h-4 w-4" /> Detail</Link></template>
            </DataTable>
        </Card>
    </AuthenticatedLayout>
</template>
