<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import DashboardLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import FormInput from '@/Components/FormInput.vue';

const props = defineProps({ role: Object, permissionGroups: Object });

const form = useForm({
    name: props.role.name,
    permissions: (props.role.permissions || []).map(p => p.name),
});

const groupKeys = computed(() => Object.keys(props.permissionGroups || {}));

function togglePermission(perm) {
    const idx = form.permissions.indexOf(perm);
    if (idx > -1) { form.permissions.splice(idx, 1); }
    else { form.permissions.push(perm); }
}

function toggleGroup(groupName) {
    const perms = props.permissionGroups[groupName] || [];
    const allSelected = perms.every(p => form.permissions.includes(p));
    if (allSelected) {
        perms.forEach(p => { const idx = form.permissions.indexOf(p); if (idx > -1) form.permissions.splice(idx, 1); });
    } else {
        perms.forEach(p => { if (!form.permissions.includes(p)) form.permissions.push(p); });
    }
}

function isGroupSelected(groupName) {
    const perms = props.permissionGroups[groupName] || [];
    return perms.length > 0 && perms.every(p => form.permissions.includes(p));
}

function isGroupPartiallySelected(groupName) {
    const perms = props.permissionGroups[groupName] || [];
    const selected = perms.filter(p => form.permissions.includes(p));
    return selected.length > 0 && selected.length < perms.length;
}

function submit() { form.put(route('roles.update', props.role.id)); }
</script>

<template>
    <DashboardLayout title="Edit Role">
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <div><h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Role</h1><p class="text-sm text-gray-500 dark:text-gray-400">{{ role.name }} / Edit</p></div>
                <Link :href="route('roles.index')" class="btn-secondary"><ArrowLeft class="h-4 w-4" /><span>Kembali</span></Link>
            </div>
            <Card>
                <form @submit.prevent="submit" class="space-y-6">
                    <FormInput v-model="form.name" label="Nama Role" :error="form.errors.name" required />

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Izin Akses</label>
                        <p v-if="form.errors.permissions" class="text-xs text-red-600 dark:text-red-400 mb-2">{{ form.errors.permissions }}</p>
                        <div class="space-y-4">
                            <div v-for="group in groupKeys" :key="group" class="border border-gray-200 dark:border-gray-600 rounded-lg overflow-hidden">
                                <button type="button" @click="toggleGroup(group)" class="flex items-center justify-between w-full px-4 py-3 bg-gray-50 dark:bg-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors">
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">{{ group }}</span>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ permissionGroups[group].length }} izin</span>
                                        <span class="h-4 w-4 rounded border-2 flex items-center justify-center"
                                            :class="isGroupSelected(group) ? 'bg-primary-600 border-primary-600' : isGroupPartiallySelected(group) ? 'border-primary-400 bg-primary-100 dark:bg-primary-900' : 'border-gray-300 dark:border-gray-500'">
                                            <span v-if="isGroupSelected(group)" class="text-white text-xs">✓</span>
                                            <span v-else-if="isGroupPartiallySelected(group)" class="text-primary-600 dark:text-primary-300 text-xs">-</span>
                                        </span>
                                    </div>
                                </button>
                                <div class="px-4 py-2 space-y-1">
                                    <label v-for="perm in permissionGroups[group]" :key="perm" class="flex items-center space-x-2 py-1 cursor-pointer">
                                        <input type="checkbox" :checked="form.permissions.includes(perm)" @change="togglePermission(perm)" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ perm }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end space-x-3">
                        <Link :href="route('roles.index')" class="btn-secondary">Batal</Link>
                        <button type="submit" class="btn-primary" :disabled="form.processing"><Save class="h-4 w-4" /><span>Simpan</span></button>
                    </div>
                </form>
            </Card>
        </div>
    </DashboardLayout>
</template>
