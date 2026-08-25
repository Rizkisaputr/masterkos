<script setup>
import { ref, computed } from "vue";
import { Link, usePage, router } from "@inertiajs/vue3";
import { useFeatures } from '@/Composables/useFeatures';
import {
    LayoutDashboard,
    Building2,
    Users,
    Key,
    Wallet,
    Wrench,
    FileText,
    Settings,
    ChevronDown,
    Menu,
    X,
    LogOut,
    UserCircle,
    ShieldCheck,
} from "@lucide/vue";

const props = defineProps({
    open: Boolean,
    user: Object,
});

const emit = defineEmits(["close"]);

const page = usePage();
const openMenus = ref({});

const navigation = [
    {
        name: "Platform",
        icon: ShieldCheck,
        children: [
            { name: "Companies", href: "/platform/companies", platform: true },
        ],
    },
    {
        name: "Dashboard",
        href: route("dashboard"),
        icon: LayoutDashboard,
        current: (r) => r?.current("dashboard"),
        feature: 'dashboard',
        hideForPlatformAdmin: true,
    },
    {
        name: "Master Data",
        icon: Building2,
        children: [
            { name: "Lokasi Kos", href: "/properties", feature: 'properties', permission: "view properties" },
            { name: "Bangunan", href: "/buildings", feature: 'buildings', permission: "view buildings" },
            { name: "Lantai", href: "/floors", feature: 'floors', permission: "view floors" },
            { name: "Tipe Kamar", href: "/room-types", feature: 'room_types', permission: "view room types" },
            { name: "Fasilitas", href: "/facilities", feature: 'facilities', permission: "view facilities" },
            { name: "Kamar", href: "/rooms", feature: 'rooms', permission: "view rooms" },
            { name: "Kategori Pengeluaran", href: "/expense-categories", feature: 'expense_categories', permission: "view expense categories" },
            { name: "Metode Pembayaran", href: "/payment-methods", feature: 'payment_methods', permission: "view payment methods" },
        ],
    },
    {
        name: "Penyewa",
        icon: Users,
        children: [
            {
                name: "Calon Penghuni",
                href: "/prospective-tenants",
                feature: 'prospective_tenants',
                permission: "view prospective tenants",
            },
            { name: "Reservasi", href: "/reservations", feature: 'reservations', permission: "view reservations" },
            { name: "Data Penghuni", href: "/tenants", feature: 'tenants', permission: "view tenants" },
            { name: "Dokumen Penghuni", href: "/tenant-documents", feature: 'tenant_documents', permission: "view tenant documents" },
        ],
    },
    {
        name: "Sewa",
        icon: Key,
        children: [
            { name: "Kontrak", href: "/rental-contracts", feature: 'rental_contracts', permission: "view contracts" },
            { name: "Check-In", href: "/check-ins", feature: 'check_ins', permission: "view check-ins" },
            { name: "Check-Out", href: "/check-outs", feature: 'check_outs', permission: "view check-outs" },
            { name: "Perpanjangan Sewa", href: "/contract-extensions", feature: 'contract_extensions', permission: "view contract extensions" },
            { name: "Pindah Kamar", href: "/room-transfers", feature: 'room_transfers', permission: "view room transfers" },
        ],
    },
    {
        name: "Keuangan",
        icon: Wallet,
        children: [
            { name: "Tagihan", href: "/bills", feature: 'billing', permission: "view bills" },
            { name: "Pembayaran", href: "/payments", feature: 'payments', permission: "view payments" },
            { name: "Deposit", href: "/deposits", feature: 'deposits', permission: "view deposits" },
            { name: "Pengeluaran", href: "/expenses", feature: 'expenses', permission: "view expenses" },
            { name: "Meter Listrik & Air", href: "/meter-readings", feature: 'meter_readings', permission: "view meter readings" },
            { name: "Tunggakan", href: "/arrears", feature: 'arrears', permission: "view bills" },
        ],
    },
    {
        name: "Operasional",
        icon: Wrench,
        children: [
            {
                name: "Perawatan",
                href: "/maintenance-requests",
                feature: 'maintenance',
                permission: "view maintenance",
            },
            { name: "Inventaris", href: "/inventories", feature: 'inventory', permission: "view inventories" },
            { name: "Pengumuman", href: "/announcements", feature: 'announcements', permission: "view announcements" },
            { name: "Peraturan Kos", href: "/boarding-rules", feature: 'boarding_rules', permission: "view boarding rules" },
        ],
    },
    {
        name: "Laporan",
        icon: FileText,
        children: [
            {
                name: "Tingkat Hunian",
                href: "/reports/occupancy",
                feature: 'occupancy_reports',
                permission: "view reports",
            },
            {
                name: "Laporan Keuangan",
                href: "/reports/financial",
                feature: 'financial_reports',
                permission: "view reports",
            },
            {
                name: "Laporan Penghuni",
                href: "/reports/tenants",
                feature: 'tenant_reports',
                permission: "view reports",
            },
            {
                name: "Laporan Perawatan",
                href: "/reports/maintenance",
                feature: 'maintenance_reports',
                permission: "view reports",
            },
            { name: "Laporan Pembayaran", href: "/reports/payments", feature: 'payment_reports', permission: "view reports" },
            { name: "Laporan Laba Rugi", href: "/reports/profit-loss", feature: 'financial_reports', permission: "view reports" },
            { name: "Laporan Inventaris", href: "/reports/inventory", feature: 'inventory_reports', permission: "view reports" },
        ],
    },
    {
        name: "Pengaturan",
        icon: Settings,
        children: [
            { name: "Profil Bisnis", href: "/settings/business-profile", feature: 'company_profile', permission: "edit settings" },
            { name: "Pengguna", href: "/users", feature: 'company_users', permission: "view users" },
            { name: "Role & Permission", href: "/roles", feature: 'company_roles', permission: "view roles" },
            { name: "Rekening Pembayaran", href: "/settings/payment-accounts", feature: 'payment_accounts', permission: "edit settings" },
            { name: "Template Kontrak", href: "/settings/contract-template", feature: 'contract_templates', permission: "edit settings" },
            { name: "Pengaturan Denda", href: "/settings/late-fee", feature: 'late_fee_settings', permission: "edit settings" },
            { name: "Notifikasi", href: "/notifications", feature: 'notifications', permission: "view notifications" },
        ],
    },
];

function toggleMenu(name) {
    openMenus.value[name] = !openMenus.value[name];
}

function isMenuOpen(name) {
    return openMenus.value[name] === true;
}

function isChildActive(children) {
    if (!children) return false;
    return children.some((child) => {
        if (!child.href || child.href === "#") return false;
        return route().current(child.href.replace(/^\//, ""));
    });
}

const permissions = computed(() => page.props.auth?.user?.all_permissions || []);
const { hasFeature } = useFeatures();
const userRole = computed(() => page.props.auth?.user?.roles?.[0] || "");

function hasPermission(permission) {
    if (!permission) return true;
    return permissions.value.includes(permission);
}

function isVisible(item) {
    if (item.platform) {
        return page.props.auth?.user?.is_platform_super_admin === true;
    }

    if (item.hideForPlatformAdmin && page.props.auth?.user?.is_platform_super_admin === true) {
        return false;
    }

    return hasFeature(item.feature) && hasPermission(item.permission);
}
</script>

<template>
    <aside
        :class="[
            'fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 transition-transform duration-300 lg:translate-x-0',
            open ? 'translate-x-0' : '-translate-x-full',
        ]"
        aria-label="Navigasi utama"
    >
        <!-- Logo -->
        <div
            class="flex h-16 items-center justify-between px-6 border-b border-gray-200 dark:border-gray-700"
        >
            <Link
                :href="route('dashboard')"
                class="flex items-center space-x-2"
            >
                <div
                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-600"
                >
                    <span class="text-sm font-bold text-white">K</span>
                </div>
                <span class="text-lg font-bold text-gray-900 dark:text-white"
                    >KosManager</span
                >
            </Link>
            <button
                @click="$emit('close')"
                class="flex h-11 w-11 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 lg:hidden dark:text-gray-300 dark:hover:bg-gray-700"
                aria-label="Tutup menu navigasi"
            >
                <X class="h-5 w-5" />
            </button>
        </div>

        <!-- Navigation -->
        <nav class="sidebar-scroll flex-1 overflow-y-auto px-4 py-4 space-y-1">
            <template v-for="item in navigation" :key="item.name">
                <!-- Single menu item -->
                <Link
                    v-if="!item.children && item.current(route()) !== undefined && isVisible(item)"
                    :href="item.href"
                    class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition-colors"
                    :class="
                        item.current(route())
                            ? 'bg-primary-50 text-primary-700 dark:bg-primary-900/50 dark:text-primary-300'
                            : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'
                    "
                >
                    <component
                        :is="item.icon"
                        class="mr-3 h-5 w-5 flex-shrink-0"
                    />
                    {{ item.name }}
                </Link>

                <!-- Menu with children -->
                <div
                    v-else-if="
                        item.children &&
                        item.children.some((c) => isVisible(c))
                    "
                >
                    <button
                        @click="toggleMenu(item.name)"
                        class="flex w-full items-center justify-between px-3 py-2.5 text-sm font-medium rounded-lg transition-colors"
                        :class="
                            isChildActive(item.children)
                                ? 'bg-primary-50 text-primary-700 dark:bg-primary-900/50 dark:text-primary-300'
                                : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'
                        "
                    >
                        <span class="flex items-center">
                            <component
                                :is="item.icon"
                                class="mr-3 h-5 w-5 flex-shrink-0"
                            />
                            {{ item.name }}
                        </span>
                        <ChevronDown
                            class="h-4 w-4 transition-transform duration-200"
                            :class="isMenuOpen(item.name) ? 'rotate-180' : ''"
                        />
                    </button>

                    <div
                        v-show="isMenuOpen(item.name)"
                        class="mt-1 space-y-1 pl-11"
                    >
                        <template
                            v-for="child in item.children"
                            :key="child.name"
                        >
                            <Link
                                v-if="isVisible(child)"
                                :href="child.href"
                                class="block px-3 py-2 text-sm rounded-lg transition-colors"
                                :class="
                                    route().current(
                                        child.href?.replace(/^\//, ''),
                                    )
                                        ? 'bg-primary-50 text-primary-700 dark:bg-primary-900/50 dark:text-primary-300 font-medium'
                                        : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700'
                                "
                            >
                                {{ child.name }}
                            </Link>
                        </template>
                    </div>
                </div>
            </template>
        </nav>

        <!-- User footer -->
        <div class="border-t border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center space-x-3">
                <div
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-200 dark:bg-gray-600"
                >
                    <UserCircle
                        class="h-5 w-5 text-gray-500 dark:text-gray-400"
                    />
                </div>
                <div class="flex-1 min-w-0">
                    <p
                        class="text-sm font-medium text-gray-900 dark:text-white truncate"
                    >
                        {{ user?.name }}
                    </p>
                    <p
                        class="text-xs text-gray-500 dark:text-gray-400 truncate"
                    >
                        {{ user?.email }}
                    </p>
                </div>
                <button
                    @click="router.post(route('logout'))"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                    title="Keluar"
                >
                    <LogOut class="h-5 w-5" />
                </button>
            </div>
        </div>
    </aside>
</template>
