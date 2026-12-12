<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const showCurrent = ref(false);
const showPassword = ref(false);
const showConfirm = ref(false);

const rules = computed(() => [
    { label: 'Minimal 8 karakter', ok: form.password.length >= 8 },
    { label: 'Mengandung huruf', ok: /[A-Za-z]/.test(form.password) },
    { label: 'Mengandung angka', ok: /\d/.test(form.password) },
]);

const strength = computed(() => rules.value.filter((r) => r.ok).length);
const strengthLabel = computed(() => ['', 'Lemah', 'Cukup', 'Kuat'][strength.value]);
const strengthColor = computed(() => ['bg-slate-200', 'bg-rose-500', 'bg-amber-500', 'bg-emerald-500'][strength.value]);

const confirmState = computed(() => {
    if (!form.password_confirmation) return null;
    return form.password === form.password_confirmation;
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('password.force.update'), {
        onFinish: () => form.reset('current_password', 'password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Wajib Ganti Password Baru" />

    <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
        <!-- latar foto kampus -->
        <div class="absolute inset-0 -z-20 scale-105 bg-cover bg-center" style="background-image: url('/images/login-campus.jpg')"></div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-[#300313]/90 via-[#5b0928]/80 to-[#790d35]/70"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 -z-10 h-80 w-80 rounded-full bg-white/5 blur-2xl"></div>
        <div class="pointer-events-none absolute -right-20 -top-24 -z-10 h-72 w-72 rounded-full bg-pink-300/10 blur-2xl"></div>

        <div class="w-full max-w-md rounded-3xl border border-white/40 bg-white/95 p-6 shadow-2xl backdrop-blur sm:p-8">
            <!-- logo -->
            <div class="mb-6 flex items-center gap-3">
                <img src="/images/logo-uui.png" alt="Logo UUI" class="h-10 w-10 object-contain" />
                <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" class="h-11 w-11 object-contain" />
                <div class="leading-tight">
                    <p class="text-sm font-extrabold tracking-wider text-[#4b061e]">HIMATIKA</p>
                    <p class="text-xs text-slate-500">Informatika UUI</p>
                </div>
            </div>

            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-[#790d35] ring-1 ring-rose-100">
                <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="5" y="11" width="14" height="9" rx="2" />
                    <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                </svg>
                Keamanan Akun
            </span>

            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">Buat password baru</h1>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                Anda masih memakai password sementara dari Super Admin. Masukkan sandi sementara lalu buat password pribadi sebelum masuk ke dashboard.
            </p>

            <form @submit.prevent="submit" class="mt-6 space-y-5">
                <!-- password sementara saat ini -->
                <div>
                    <label for="current_password" class="block text-sm font-semibold text-slate-700">Password sementara saat ini</label>
                    <div class="relative mt-1.5">
                        <input
                            id="current_password"
                            v-model="form.current_password"
                            :type="showCurrent ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            class="block w-full rounded-xl border-slate-300 pr-12 text-sm focus:border-[#790d35] focus:ring-[#790d35]"
                        />
                        <button
                            type="button"
                            @click="showCurrent = !showCurrent"
                            :aria-label="showCurrent ? 'Sembunyikan password' : 'Tampilkan password'"
                            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-[#790d35]"
                        >
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                <circle cx="12" cy="12" r="3" />
                                <path v-if="showCurrent" d="M4 4l16 16" />
                            </svg>
                        </button>
                    </div>
                    <p v-if="form.errors.current_password" class="mt-1.5 text-xs text-rose-600">{{ form.errors.current_password }}</p>
                </div>

                <!-- password baru -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700">Password baru</label>
                    <div class="relative mt-1.5">
                        <input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="new-password"
                            class="block w-full rounded-xl border-slate-300 pr-12 text-sm focus:border-[#790d35] focus:ring-[#790d35]"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-[#790d35]"
                        >
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                <circle cx="12" cy="12" r="3" />
                                <path v-if="showPassword" d="M4 4l16 16" />
                            </svg>
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1.5 text-xs text-rose-600">{{ form.errors.password }}</p>

                    <!-- kekuatan -->
                    <div v-if="form.password" class="mt-3">
                        <div class="flex gap-1.5">
                            <span v-for="n in 3" :key="n" class="h-1.5 flex-1 rounded-full transition-colors" :class="n <= strength ? strengthColor : 'bg-slate-200'"></span>
                        </div>
                        <p class="mt-1.5 text-xs font-semibold text-slate-500">Kekuatan: {{ strengthLabel || '-' }}</p>
                    </div>
                    <ul class="mt-2 space-y-1">
                        <li v-for="rule in rules" :key="rule.label" class="flex items-center gap-2 text-xs" :class="rule.ok ? 'text-emerald-600' : 'text-slate-400'">
                            <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path v-if="rule.ok" d="m5 12.5 4.5 4.5L19 7.5" />
                                <circle v-else cx="12" cy="12" r="4" />
                            </svg>
                            {{ rule.label }}
                        </li>
                    </ul>
                </div>

                <!-- konfirmasi -->
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">Konfirmasi password baru</label>
                    <div class="relative mt-1.5">
                        <input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            required
                            autocomplete="new-password"
                            class="block w-full rounded-xl border-slate-300 pr-12 text-sm focus:border-[#790d35] focus:ring-[#790d35]"
                        />
                        <button
                            type="button"
                            @click="showConfirm = !showConfirm"
                            :aria-label="showConfirm ? 'Sembunyikan password' : 'Tampilkan password'"
                            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-[#790d35]"
                        >
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                <circle cx="12" cy="12" r="3" />
                                <path v-if="showConfirm" d="M4 4l16 16" />
                            </svg>
                        </button>
                    </div>
                    <p v-if="confirmState === false" class="mt-1.5 text-xs text-rose-600">Password belum sama.</p>
                    <p v-else-if="confirmState === true" class="mt-1.5 text-xs text-emerald-600">Password sama.</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#9b1346] to-[#5b0928] px-4 py-3 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/30 transition hover:-translate-y-0.5 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                >
                    <span v-if="form.processing" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    {{ form.processing ? 'Menyimpan...' : 'Simpan password & lanjut ke dashboard' }}
                </button>
            </form>
        </div>
    </div>
</template>