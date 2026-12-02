<script setup>
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

const show = ref(false);

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Konfirmasi Password" />

        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-[#790d35] ring-1 ring-rose-100">
            <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="5" y="11" width="14" height="9" rx="2" />
                <path d="M8 11V8a4 4 0 0 1 8 0v3" />
            </svg>
            Area aman
        </span>

        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">Konfirmasi password</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
            Ini adalah area aman. Masukkan password Anda untuk melanjutkan.
        </p>

        <form @submit.prevent="submit" class="mt-6 space-y-5">
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
                <div class="relative mt-1.5">
                    <input
                        id="password"
                        v-model="form.password"
                        :type="show ? 'text' : 'password'"
                        required
                        autofocus
                        autocomplete="current-password"
                        class="block w-full rounded-xl border-slate-300 pr-12 text-sm focus:border-[#790d35] focus:ring-[#790d35]"
                    />
                    <button
                        type="button"
                        @click="show = !show"
                        :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-[#790d35]"
                    >
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                            <circle cx="12" cy="12" r="3" />
                            <path v-if="show" d="M4 4l16 16" />
                        </svg>
                    </button>
                </div>
                <p v-if="form.errors.password" class="mt-1.5 text-xs text-rose-600">{{ form.errors.password }}</p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#9b1346] to-[#5b0928] px-4 py-3 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/30 transition hover:-translate-y-0.5 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
            >
                <span v-if="form.processing" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                {{ form.processing ? 'Memeriksa...' : 'Konfirmasi' }}
            </button>
        </form>
    </GuestLayout>
</template>