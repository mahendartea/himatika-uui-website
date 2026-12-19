<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_meetings: 0,
            total_documents: 0,
            saldo_kas: 0,
            unpaid_dues: 0,
            paid_dues: 0,
        }),
    },
    recentMeetings: {
        type: Array,
        default: () => [],
    },
    recentFinances: {
        type: Array,
        default: () => [],
    },
});

const card =
    'rounded-2xl border border-[#efd7e2] bg-white p-5 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-[#e3bfd0] hover:shadow-lg hover:shadow-[#4b061e]/10';

const cardLabel = 'text-xs font-bold uppercase tracking-wider text-[#7d6272]';

const panel = 'rounded-2xl border border-[#efd7e2] bg-white p-6 shadow-sm';

const rowItem =
    'rounded-xl border border-[#f3e3ea] bg-[#fffafd] p-3.5 transition hover:border-[#e3bfd0] hover:bg-[#fdf3f7]';

const panelLink =
    'text-xs font-bold text-[#790d35] transition hover:underline';
</script>

<template>
    <Head title="Dashboard Sekben" />

    <DashboardLayout>
        <div class="space-y-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-[#321321] sm:text-2xl">
                        Panel Administrasi &amp; Keuangan (Sekben)
                    </h1>
                    <p class="mt-1 text-sm text-[#7d6272]">
                        Pusat kendali rapat, absensi pengurus, arsip surat, dan pembukuan kas HIMATIKA.
                    </p>
                    <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('sekben.meetings.index')"
                        class="inline-flex min-h-[40px] items-center rounded-xl border border-[#e3bfd0] bg-white px-4 py-2 text-xs font-bold text-[#790d35] transition hover:-translate-y-0.5 hover:border-[#790d35] hover:bg-[#790d35] hover:text-white"
                    >
                        + Jadwal Rapat
                    </Link>
                    <Link
                        :href="route('sekben.finances.index')"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-4 py-2 text-xs font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98]"
                    >
                        + Catat Kas
                    </Link>
                </div>
            </div>

            <!-- 4 Kartu Statistik -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    class="rounded-2xl bg-gradient-to-br from-[#360416] to-[#790d35] p-5 text-white shadow-lg shadow-[#4b061e]/25 transition duration-300 hover:-translate-y-0.5 hover:shadow-xl"
                >
                    <p class="text-xs font-bold uppercase tracking-wider text-[#e7a9c3]">Saldo Kas Himpunan</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight">{{ $formatRupiah(stats.saldo_kas) }}</p>
                    <p class="mt-1 text-xs text-white/70">Pemasukan dikurangi pengeluaran</p>
                </div>

                <div :class="card">
                    <p :class="cardLabel">Iuran Kas Belum Lunas</p>
                    <p class="mt-2 text-3xl font-extrabold tracking-tight text-amber-600 tabular-nums">{{ stats.unpaid_dues }}</p>
                    <p class="mt-1 text-xs text-[#7d6272]">{{ stats.paid_dues }} tagihan sudah lunas</p>
                </div>

                <div :class="card">
                    <p :class="cardLabel">Agenda Rapat</p>
                    <p class="mt-2 text-3xl font-extrabold tracking-tight text-[#790d35] tabular-nums">{{ stats.total_meetings }}</p>
                    <p class="mt-1 text-xs text-[#7d6272]">Tercatat dalam sistem</p>
                </div>

                <div :class="card">
                    <p :class="cardLabel">Arsip Surat &amp; Berkas</p>
                    <p class="mt-2 text-3xl font-extrabold tracking-tight text-emerald-600 tabular-nums">{{ stats.total_documents }}</p>
                    <p class="mt-1 text-xs text-[#7d6272]">Dokumen tersimpan aman</p>
                </div>
            </div>

            <!-- Rapat Terbaru & Transaksi Kas Terbaru -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div :class="panel">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-bold text-[#321321]">Jadwal Rapat Terakhir</h2>
                        <Link :href="route('sekben.meetings.index')" :class="panelLink">Semua Rapat →</Link>
                    </div>

                    <div class="space-y-3">
                        <div v-for="m in recentMeetings" :key="m.id" :class="[rowItem, 'flex items-center justify-between gap-3']">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[#321321]">{{ m.title }}</p>
                                <p class="mt-0.5 text-xs text-[#7d6272]">
                                    {{ $formatTanggal(m.meeting_date, true) }} • {{ m.location }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-[#f9e8ef] px-2.5 py-1 text-xs font-bold text-[#790d35]">
                                {{ m.attendances_count }} Hadir
                            </span>
                        </div>

                        <p
                            v-if="recentMeetings.length === 0"
                            class="rounded-xl border border-dashed border-[#e3c3d3] py-8 text-center text-xs text-[#7d6272]"
                        >
                            Belum ada data rapat.
                        </p>
                    </div>
                </div>

                <div :class="panel">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-bold text-[#321321]">Transaksi Kas Terakhir</h2>
                        <Link :href="route('sekben.finances.index')" :class="panelLink">Buku Kas →</Link>
                    </div>

                    <div class="space-y-3">
                        <div v-for="f in recentFinances" :key="f.id" :class="[rowItem, 'flex items-center justify-between gap-3']">
                            <div class="min-w-0">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                                    :class="f.type === 'pemasukan' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                >
                                    {{ f.type === 'pemasukan' ? 'Masuk' : 'Keluar' }}
                                </span>
                                <p class="mt-1.5 truncate text-sm font-bold text-[#321321]">{{ f.description }}</p>
                                <p class="text-xs text-[#a88b9b]">{{ $formatTanggal(f.transaction_date) }}</p>
                            </div>
                            <p
                                class="whitespace-nowrap text-sm font-extrabold tabular-nums"
                                :class="f.type === 'pemasukan' ? 'text-emerald-600' : 'text-rose-600'"
                            >
                                {{ f.type === 'pemasukan' ? '+' : '-' }} {{ $formatRupiah(f.amount) }}
                            </p>
                        </div>

                        <p
                            v-if="recentFinances.length === 0"
                            class="rounded-xl border border-dashed border-[#e3c3d3] py-8 text-center text-xs text-[#7d6272]"
                        >
                            Belum ada catatan transaksi kas.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>