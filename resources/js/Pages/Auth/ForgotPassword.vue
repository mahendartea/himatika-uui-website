<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Password" />

        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-[#790d35] ring-1 ring-rose-100">
            <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="2" />
                <path d="m3 7 9 6 9-6" />
            </svg>
            Atur ulang password
        </span>

        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">Lupa password?</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
            Masukkan alamat email Anda. Kami akan mengirim tautan untuk membuat password baru.
        </p>

        <div
            v-if="status"
            class="mt-5 flex items-start gap-2.5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-100"
            role="status"
        >
            <svg viewBox="0 0 24 24" class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m5 12.5 4.5 4.5L19 7.5" />
            </svg>
            <span>{{ status }}</span>
        </div>

        <form @submit.prevent="submit" class="mt-6 space-y-5">
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="nama@email.com"
                    class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-[#790d35] focus:ring-[#790d35]"
                />
                <p v-if="form.errors.email" class="mt-1.5 text-xs text-rose-600">{{ form.errors.email }}</p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#9b1346] to-[#5b0928] px-4 py-3 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/30 transition hover:-translate-y-0.5 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
            >
                <span v-if="form.processing" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                {{ form.processing ? 'Mengirim...' : 'Kirim tautan reset' }}
            </button>

            <p class="text-center text-sm text-slate-500">
                Ingat password Anda?
                <Link :href="route('login')" class="font-semibold text-[#790d35] hover:underline">Kembali ke login</Link>
            </p>
        </form>
    </GuestLayout>
</template>