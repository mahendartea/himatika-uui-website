<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({ meetings: Array });

const page = usePage();
const isKahim = computed(() => page.props.auth.user?.role === 'kahim');
const prefix = computed(() => (isKahim.value ? 'kahim.meetings' : 'sekben.meetings'));

const form = useForm({ title: '', agenda: '', meeting_date: '', location: '' });

const submit = () => {
    form.post(route(`${prefix.value}.store`), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const remove = (id) => {
    if (confirm('Hapus jadwal rapat ini?')) {
        router.post(
            route(`${prefix.value}.destroy`, id),
            { _method: 'delete' },
            { preserveScroll: true }
        );
    }
};

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const label = 'mb-1.5 block text-xs font-bold text-[#321321]';
</script>

<template>
    <Head title="Jadwal & Absensi Rapat" />
    <DashboardLayout>
        <div class="mb-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#321321]">Jadwal Rapat &amp; Presensi Pengurus</h1>
            <p class="mt-1 text-sm text-[#7d6272]">Atur jadwal rapat, lalu pantau absensi dan notulensinya.</p>
            <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
        </div>

        <form
            @submit.prevent="submit"
            class="mb-10 space-y-5 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
        >
            <h2 class="text-base font-bold text-[#321321]">Buat jadwal rapat</h2>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label :class="label">Judul Rapat</label>
                    <input v-model="form.title" type="text" required placeholder="Misal: Rapat Pleno 1" :class="field" />
                </div>
                <div>
                    <label :class="label">Waktu Rapat</label>
                    <input v-model="form.meeting_date" type="datetime-local" required :class="field" />
                </div>
                <div>
                    <label :class="label">Lokasi</label>
                    <input v-model="form.location" type="text" required placeholder="Ruang Rapat / Google Meet" :class="field" />
                </div>
            </div>

            <div>
                <label :class="label">Agenda Pembahasan</label>
                <textarea
                    v-model="form.agenda"
                    rows="3"
                    required
                    placeholder="Agenda pembahasan rapat..."
                    :class="[field, 'resize-y leading-relaxed']"
                ></textarea>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
            >
                {{ form.processing ? 'Menyimpan...' : '+ Buat Jadwal Rapat' }}
            </button>
        </form>

        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-[#321321]">Daftar rapat</h2>
            <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-bold text-[#790d35]">
                {{ meetings?.length ?? 0 }} rapat
            </span>
        </div>

        <div class="divide-y divide-[#f3e3ea] overflow-hidden rounded-2xl border border-[#efd7e2] bg-white shadow-sm">
            <div
                v-for="m in meetings"
                :key="m.id"
                class="flex flex-col gap-3 p-4 transition hover:bg-[#fdf3f7] sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-6 sm:py-5"
            >
                <div class="min-w-0">
                    <h3 class="truncate text-sm font-bold text-[#321321]">{{ m.title }}</h3>
                    <p class="mt-0.5 text-xs text-[#7d6272]">
                        {{ m.location }} •
                        <span class="font-semibold">{{ m.attendances_count }} data absensi</span>
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Link
                        :href="route(`${prefix}.show`, m.id)"
                        class="inline-flex items-center rounded-lg bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-3.5 py-2 text-xs font-bold text-white shadow-md shadow-[#4b061e]/20 transition hover:-translate-y-0.5 hover:shadow-lg active:translate-y-0 active:scale-[.98]"
                    >
                        {{ isKahim ? 'Lihat Rekap & Notulensi' : 'Absensi & Notulensi' }}
                    </Link>
                    <button
                        v-if="!isKahim"
                        @click="remove(m.id)"
                        class="rounded-lg border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white"
                    >
                        Hapus
                    </button>
                </div>
            </div>

            <p v-if="!meetings?.length" class="p-10 text-center text-sm text-[#7d6272]">Belum ada jadwal rapat.</p>
        </div>
    </DashboardLayout>
</template>