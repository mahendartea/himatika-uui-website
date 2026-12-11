<script setup>
import Modal from '@/Components/Modal.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.transform((data) => ({
        ...data,
        _method: 'delete',
    })).post(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};

const field =
    'mt-1 block w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-rose-500 focus:outline-none focus:ring-4 focus:ring-rose-500/15 sm:w-3/4';

const dangerBtn =
    'inline-flex min-h-[44px] items-center justify-center rounded-xl bg-rose-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-rose-600/25 transition hover:-translate-y-0.5 hover:bg-rose-700 hover:shadow-xl active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0';

const cancelBtn =
    'inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#e3bfd0] bg-white px-6 py-2.5 text-sm font-bold text-[#790d35] transition hover:border-[#790d35] hover:bg-[#fdf3f7] active:scale-[.98]';
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-extrabold tracking-tight text-rose-700">Hapus Akun</h2>

            <p class="mt-1 text-sm text-[#7d6272]">
                Setelah akun dihapus, seluruh data dan sumber dayanya akan terhapus permanen.
                Sebelum menghapus akun, unduh dulu data atau informasi yang ingin kamu simpan.
            </p>
        </header>

        <button type="button" :class="dangerBtn" @click="confirmUserDeletion">Hapus Akun</button>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6 sm:p-8">
                <div class="mb-4 grid h-11 w-11 place-items-center rounded-full bg-rose-50 text-xl font-extrabold text-rose-600">
                    !
                </div>

                <h2 class="text-lg font-extrabold tracking-tight text-[#321321]">
                    Yakin ingin menghapus akunmu?
                </h2>

                <p class="mt-1.5 text-sm leading-relaxed text-[#7d6272]">
                    Setelah akun dihapus, seluruh data dan sumber dayanya akan terhapus permanen.
                    Masukkan password untuk mengonfirmasi bahwa kamu ingin menghapus akun secara permanen.
                </p>

                <div class="mt-6">
                    <label for="password" class="sr-only">Password</label>

                    <input
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        :class="field"
                        placeholder="Password"
                        @keyup.enter="deleteUser"
                    />

                    <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-rose-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" :class="cancelBtn" @click="closeModal">Batal</button>

                    <button
                        type="button"
                        :class="dangerBtn"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        {{ form.processing ? 'Menghapus...' : 'Hapus Akun' }}
                    </button>
                </div>
            </div>
        </Modal>
    </section>
</template>