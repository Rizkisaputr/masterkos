<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Building2, Eye, EyeOff, LoaderCircle, LockKeyhole, Mail } from '@lucide/vue';
import { ref } from 'vue';

defineProps({ canResetPassword: Boolean, status: String, error: String });

const showPassword = ref(false);
const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <div class="min-h-dvh overflow-x-hidden bg-gradient-to-br from-slate-50 via-blue-50/70 to-indigo-100/60 px-4 py-8 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950 sm:px-6">
        <Head title="Masuk | KosManager" />

        <main class="mx-auto flex min-h-[calc(100dvh-4rem)] min-w-0 max-w-md items-center justify-center">
            <section class="box-border min-w-0 w-full rounded-2xl border border-white/80 bg-white p-6 shadow-xl shadow-slate-900/5 dark:border-slate-700 dark:bg-slate-900 sm:p-8" aria-labelledby="login-title">
                <div class="text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/20" aria-hidden="true">
                        <Building2 class="h-6 w-6" />
                    </div>
                    <p class="mt-4 text-lg font-bold tracking-tight text-indigo-700 dark:text-indigo-300">KosManager</p>
                    <h1 id="login-title" class="mt-5 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-[1.7rem]">Selamat Datang di Sistem KosManager</h1>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Silakan masuk untuk melanjutkan.</p>
                </div>

                <div v-if="status" class="mt-6 rounded-lg border border-green-200 bg-green-50 p-3 text-sm font-medium text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200" role="status">{{ status }}</div>
                <div v-if="error" class="mt-6 rounded-lg border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">{{ error }}</div>

                <form class="mt-7 min-w-0 space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Email / Login</label>
                        <div class="relative">
                            <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <input id="email" v-model="form.email" type="email" inputmode="email" autocomplete="username" placeholder="nama@contoh.com" required autofocus class="block min-h-12 w-full max-w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-4 text-base text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-600 dark:bg-slate-800 dark:text-white dark:placeholder-slate-500" />
                        </div>
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">Password</label>
                        <div class="relative">
                            <LockKeyhole class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required class="block min-h-12 w-full max-w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-12 text-base text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-600 dark:bg-slate-800 dark:text-white" />
                            <button type="button" class="absolute right-1.5 top-1/2 flex min-h-10 min-w-10 -translate-y-1/2 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:bg-slate-700" :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'" @click="showPassword = !showPassword">
                                <EyeOff v-if="showPassword" class="h-5 w-5" /><Eye v-else class="h-5 w-5" />
                            </button>
                        </div>
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="flex min-h-10 cursor-pointer items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                            <Checkbox name="remember" v-model:checked="form.remember" />
                            <span>Ingat saya</span>
                        </label>
                        <Link v-if="canResetPassword" :href="route('password.request')" class="rounded-md text-sm font-semibold text-indigo-600 hover:text-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:text-indigo-400">Lupa password?</Link>
                    </div>

                    <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-base font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/30 disabled:cursor-not-allowed disabled:opacity-60" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-5 w-5 animate-spin" aria-hidden="true" />
                        <span>{{ form.processing ? 'Memproses...' : 'Masuk' }}</span>
                    </button>
                </form>

                <p class="mt-7 text-center text-xs text-slate-400 dark:text-slate-500">© 2026 KosManager</p>
            </section>
        </main>
    </div>
</template>
