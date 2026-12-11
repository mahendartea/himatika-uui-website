<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({ meeting: Object, users: Array });

const page = usePage();
const isKahim = computed(() => page.props.auth.user?.role === 'kahim');
const prefix = computed(() => (isKahim.value ? 'kahim.meetings' : 'sekben.meetings'));

const noteForm = useForm({
    title: props.meeting.title,
    agenda: props.meeting.agenda,
    meeting_date: props.meeting.meeting_date?.slice(0, 16),
    location: props.meeting.location,
    notulensi: props.meeting.notulensi || '',
});

const attendanceForm = useForm({
    attendances: props.users.map((u) => {
        const existing = props.meeting.attendances?.find((a) => a.user_id === u.id);
        return {
            user_id: u.id,
            name: u.name,
            nim: u.nim,
            division: u.division?.name || '-',
            status: existing ? existing.status : 'hadir',
            note: existing?.note || '',
        };
    }),
});

const saveNotulensi = () => {
    if (isKahim.value) return;
    noteForm.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route(`${prefix.value}.update`, props.meeting.id), { preserveScroll: true });
};

const saveAttendances = () => {
    if (isKahim.value) return;
    attendanceForm.post(route(`${prefix.value}.attendances.sync`, props.meeting.id), { preserveScroll: true });
};

const goBack = () => window.history.back();

const statusColor = {
    hadir: 'border-emerald-300 bg-emerald-50 text-emerald-700',
    izin: 'border-sky-300 bg-sky-50 text-sky-700',
    sakit: 'border-amber-300 bg-amber-50 text-amber-700',
    alfa: 'border-rose-300 bg-rose-50 text-rose-700',
};

const summary = computed(() => {
    const rows = attendanceForm.attendances;
    const count = (s) => rows.filter((r) => r.status === s).length;
    return [
        { key: 'hadir', label: 'Hadir', value: count('hadir'), dot: 'bg-emerald-500' },
        { key: 'izin', label: 'Izin', value: count('izin'), dot: 'bg-sky-500' },
        { key: 'sakit', label: 'Sakit', value: count('sakit'), dot: 'bg-amber-500' },
        { key: 'alfa', label: 'Alfa', value: count('alfa'), dot: 'bg-rose-500' },
    ];
});

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const btn =
    'inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0';
</script>

<template>
    <Head :title="`Rapat: ${meeting.title}`" />
    <DashboardLayout>
        <div class="mb-8">
            <button
                type="button"
                @click="goBack"
                class="mb-3 inline-flex items-center gap-1 text-xs font-bold text-[#790d35] transition hover:gap-2"
            >
                ← Kembali
            </button>
            <h1 class="text-2xl font-extrabold tracking-tight text-[#321321]">{{ meeting.title }}</h1>
            <p class="mt-1 text-sm text-[#7d6272]">
                <span v-if="meeting.location">{{ meeting.location }}</span>
                <span v-if="meeting.location && meeting.agenda"> • </span>
                <span v-if="meeting.agenda">{{ meeting.agenda }}</span>
            </p>
            <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
        </div>

        <!-- Notulensi -->
        <form
            @submit.prevent="saveNotulensi"
            class="mb-8 space-y-4 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
        >
            <h2 class="text-base font-bold text-[#321321]">Notulensi Hasil Rapat</h2>
            <textarea
                v-model="noteForm.notulensi"
                rows="6"
                :readonly="isKahim"
                :placeholder="isKahim ? 'Notulensi belum diisi oleh Sekretaris.' : 'Catat poin-poin keputusan rapat di sini...'"
                :class="[field, 'resize-y leading-relaxed']"
            ></textarea>
            <button v-if="!isKahim" type="submit" :disabled="noteForm.processing" :class="btn">
                {{ noteForm.processing ? 'Menyimpan...' : 'Simpan Notulensi' }}
            </button>
        </form>

        <!-- Presensi -->
        <form
            @submit.prevent="saveAttendances"
            class="rounded-2xl border border-[#efd7e2] bg-white p-6 shadow-sm sm:p-8"
        >
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-[#321321]">Daftar Presensi Pengurus</h2>
                <button v-if="!isKahim" type="submit" :disabled="attendanceForm.processing" :class="btn">
                    {{ attendanceForm.processing ? 'Menyimpan...' : 'Simpan Presensi' }}
                </button>
            </div>

            <div class="mb-5 flex flex-wrap gap-2">
                <span
                    v-for="s in summary"
                    :key="s.key"
                    class="inline-flex items-center gap-2 rounded-full bg-[#fdf3f7] px-3 py-1 text-xs font-bold text-[#321321]"
                >
                    <span class="h-2 w-2 rounded-full" :class="s.dot"></span>
                    {{ s.label }}
                    <span class="tabular-nums text-[#790d35]">{{ s.value }}</span>
                </span>
            </div>

            <div class="divide-y divide-[#f3e3ea] overflow-hidden rounded-xl border border-[#f0dfe7]">
                <div
                    v-for="row in attendanceForm.attendances"
                    :key="row.user_id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 transition hover:bg-[#fdf3f7]"
                >
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-[#321321]">{{ row.name }}</p>
                        <p class="text-xs text-[#7d6272]">{{ row.nim }} • {{ row.division }}</p>
                    </div>

                    <div class="flex w-full items-center gap-2 sm:w-auto">
                        <select
                            v-model="row.status"
                            :disabled="isKahim"
                            class="rounded-xl border px-3 py-2 text-xs font-bold transition focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15 disabled:opacity-90"
                            :class="statusColor[row.status]"
                        >
                            <option value="hadir">Hadir</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="alfa">Alfa</option>
                        </select>
                        <input
                            v-model="row.note"
                            type="text"
                            :readonly="isKahim"
                            placeholder="Keterangan..."
                            class="min-w-0 flex-1 rounded-xl border border-[#e9cbd9] bg-white px-3 py-2 text-xs text-[#321321] placeholder:text-[#b59aa9] transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15 sm:w-52 sm:flex-none"
                        />
                    </div>
                </div>

                <p v-if="!attendanceForm.attendances.length" class="p-8 text-center text-sm text-[#7d6272]">
                    Belum ada data pengurus.
                </p>
            </div>
        </form>
    </DashboardLayout>
</template>