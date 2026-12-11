<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'patch',
    })).post(route('profile.update'));
};

const field =
    'mt-1.5 block w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const label = 'block text-xs font-bold text-[#321321]';
const errorText = 'mt-1.5 text-xs font-medium text-rose-600';
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-extrabold tracking-tight text-[#321321]">Informasi Profil</h2>

            <p class="mt-1 text-sm text-[#7d6272]">
                Perbarui nama dan alamat email akunmu.
            </p>
        </header>

        <form
            @submit.prevent="submit"
            class="mt-6 space-y-6"
        >
            <div>
                <label for="name" :class="label">Nama</label>

                <input
                    id="name"
                    type="text"
                    :class="field"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <p v-if="form.errors.name" :class="errorText">{{ form.errors.name }}</p>
            </div>

            <div>
                <label for="email" :class="label">Email</label>

                <input
                    id="email"
                    type="email"
                    :class="field"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <p v-if="form.errors.email" :class="errorText">{{ form.errors.email }}</p>
            </div>

            <div
                v-if="mustVerifyEmail && user.email_verified_at === null"
                class="rounded-xl border border-amber-200 bg-amber-50 p-4"
            >
                <p class="text-sm text-amber-800">
                    Alamat email kamu belum diverifikasi.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm font-bold text-[#790d35] underline transition hover:text-[#4b061e] focus:outline-none focus:ring-2 focus:ring-[#a72c5b] focus:ring-offset-2"
                    >
                        Klik di sini untuk mengirim ulang email verifikasi.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-semibold text-emerald-600"
                >
                    Link verifikasi baru sudah dikirim ke email kamu.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm font-semibold text-emerald-600">
                        Tersimpan.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>