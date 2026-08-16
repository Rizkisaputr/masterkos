<script setup>
import { ref, computed } from "vue";
import { Link, usePage, router } from "@inertiajs/vue3";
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
        name: "Dashboard",
        href: route("dashboard"),
        icon: LayoutDashboard,
        current: (r) => r?.current("dashboard"),
    },
    {
        name: "Master Data",
        icon: Building2,
        children: [
            { name: "Lokasi Kos", href: "/properties", permission: null },
            { name: "Bangunan", href: "/buildings", permission: null },
            { name: "Lantai", href: "/floors", permission: null },
            { name: "Tipe Kamar", href: "/room-types", permission: null },
            { name: "Fasilitas", href: "/facilities", permission: null },
            { name: "Kamar", href: "/rooms", permission: null },
            { name: "Kategori Pengeluaran", href: "/expense-categories", permission: null },
            { name: "Metode Pembayaran", href: "/payment-methods", permission: null },
        ],
    },
    {
        name: "Penyewa",
        icon: Users,
        children: [
            {
                name: "Calon Penghuni",
                href: "/prospective-tenants",
                permission: null,
            },
            { name: "Reservasi", href: "/reservations", permission: null },
            { name: "Data Penghuni", href: "/tenants", permission: null },
            { name: "Dokumen Penghuni", href: "/tenant-documents", permission: null },
        ],
    },
    {
        name: "Sewa",
        icon: Key,
        children: [
            { name: "Kontrak", href: "/rental-contracts", permission: null },
            { name: "Check-In", href: "/check-ins", permission: null },
            { name: "Check-Out", href: "/check-outs", permission: null },
            { name: "Perpanjangan Sewa", href: "/contract-extensions", permission: null },
            { name: "Pindah Kamar", href: "/room-transfers", permission: null },
        ],
    },
    {
        name: "Keuangan",
        icon: Wallet,
        children: [
            { name: "Tagihan", href: "/bills", permission: null },
            { name: "Pembayaran", href: "/payments", permission: null },
            { name: "Deposit", href: "/deposits", permission: null },
            { name: "Pengeluaran", href: "/expenses", permission: null },
            { name: "Meter Listrik & Air", href: "/meter-readings", permission: null },
            { name: "Tunggakan", href: "/arrears", permission: null },
        ],
    },
    {
        name: "Operasional",
        icon: Wrench,
        children: [
            {
                name: "Perawatan",
                href: "/maintenance-requests",
                permission: null,
            },
            { name: "Inventaris", href: "/inventories", permission: null },
            { name: "Pengumuman", href: "/announcements", permission: null },
            { name: "Peraturan Kos", href: "/boarding-rules", permission: null },
        ],
    },
    {
        name: "Laporan",
        icon: FileText,
        children: [
            {
                name: "Tingkat Hunian",
                href: "/reports/occupancy",
                permission: null,
            },
            {
                name: "Laporan Keuangan",
                href: "/reports/financial",
                permission: null,
            },
            {
                name: "Laporan Penghuni",
                href: "/reports/tenants",
                permission: null,
            },
            {
                name: "Laporan Perawatan",
                href: "/reports/maintenance",
                permission: null,
            },
            { name: "Laporan Pembayaran", href: "/reports/payments", permission: null },
            { name: "Laporan Laba Rugi", href: "/reports/profit-loss", permission: null },
            { name: "Laporan Inventaris", href: "/reports/inventory", permission: null },
        ],
    },
    {
        name: "Pengaturan",
        icon: Settings,
        children: [
            { name: "Profil Bisnis", href: "/settings/business-profile", permission: "edit settings" },
            { name: "Pengguna", href: "/users", permission: "view users" },
            { name: "Role & Permission", href: "/roles", permission: "view roles" },
            { name: "Rekening Pembayaran", href: "/settings/payment-accounts", permission: "edit settings" },
            { name: "Template Kontrak", href: "/settings/contract-template", permission: "edit settings" },
            { name: "Pengaturan Denda", href: "/settings/late-fee", permission: "edit settings" },
            { name: "Activity Log", href: "/activity-logs", permission: "view activity logs" },
            { name: "Notifikasi", href: "/notifications", permission: "view notifications" },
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
const userRole = computed(() => page.props.auth?.user?.roles?.[0] || "");

function hasPermission(permission) {
    if (!permission) return true;
    return permissions.value.includes(permission);
}
</script>

<template>
    <aside
        :class="[
            'fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 transition-transform duration-300 lg:translate-x-0',
            open ? 'translate-x-0' : '-translate-x-full',
        ]"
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
                class="lg:hidden text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
            >
                <X class="h-5 w-5" />
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-4 py-4 space-y-1">
            <template v-for="item in navigation" :key="item.name">
                <!-- Single menu item -->
                <Link
                    v-if="!item.children && item.current(route()) !== undefined"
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
                        item.children.some((c) => hasPermission(c.permission))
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
                                v-if="hasPermission(child.permission)"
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
