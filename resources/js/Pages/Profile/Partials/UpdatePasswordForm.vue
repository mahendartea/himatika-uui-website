<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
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
            <h2 class="text-lg font-extrabold tracking-tight text-[#321321]">Ubah Password</h2>

            <p class="mt-1 text-sm text-[#7d6272]">
                Gunakan password yang panjang dan acak agar akunmu tetap aman.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
            <div>
                <label for="current_password" :class="label">Password Saat Ini</label>

                <input
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    :class="field"
                    autocomplete="current-password"
                />

                <p v-if="form.errors.current_password" :class="errorText">{{ form.errors.current_password }}</p>
            </div>

            <div>
                <label for="password" :class="label">Password Baru</label>

                <input
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    :class="field"
                    autocomplete="new-password"
                />

                <p v-if="form.errors.password" :class="errorText">{{ form.errors.password }}</p>
            </div>

            <div>
                <label for="password_confirmation" :class="label">Konfirmasi Password Baru</label>

                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    :class="field"
                    autocomplete="new-password"
                />

                <p v-if="form.errors.password_confirmation" :class="errorText">{{ form.errors.password_confirmation }}</p>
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