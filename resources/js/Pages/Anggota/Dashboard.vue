<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    tasks: {
        type: Array,
        default: () => [],
    },
    workPrograms: {
        type: Array,
        default: () => [],
    },
    cashDues: {
        type: Array,
        default: () => [],
    },
    attendances: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const unpaidCash = computed(() => props.cashDues.filter((c) => c.status === 'belum_lunas'));
const hadirCount = computed(() => props.attendances.filter((a) => a.status === 'hadir').length);
const doneTasks = computed(() => props.tasks.filter((t) => t.status === 'done').length);

const taskPercent = computed(() =>
    props.tasks.length ? Math.round((doneTasks.value / props.tasks.length) * 100) : 0,
);

const attendPercent = computed(() =>
    props.attendances.length ? Math.round((hadirCount.value / props.attendances.length) * 100) : 0,
);

const updatingId = ref(null);

const updateTaskStatus = (taskId, newStatus) => {
    updatingId.value = taskId;
    router.post(
        route('anggota.tasks.update-status', taskId),
        { _method: 'patch', status: newStatus },
        {
            preserveScroll: true,
            onFinish: () => (updatingId.value = null),
        },
    );
};

const namaBulan = (month) => {
    const bulan = [
        '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    return bulan[Number(month)] || month;
};

const statusOptions = [
    { value: 'todo', label: 'Belum' },
    { value: 'in_progress', label: 'Berjalan' },
    { value: 'done', label: 'Selesai' },
];

const taskSourceLabel = (t) => {
    if (t.work_program?.title) {
        return `Proker Kadiv: ${t.work_program.title}`;
    }
    return t.category_label || 'Instruksi Kahim';
};

/* filter tugas */
const taskFilter = ref('all');
const taskChips = computed(() => [
    { key: 'all', label: 'Semua', count: props.tasks.length },
    ...statusOptions.map((s) => ({
        key: s.value,
        label: s.label,
        count: props.tasks.filter((t) => t.status === s.value).length,
    })),
]);

const visibleTasks = computed(() =>
    taskFilter.value === 'all'
        ? props.tasks
        : props.tasks.filter((t) => t.status === taskFilter.value),
);

const attendClass = (s) => {
    if (s === 'hadir') return 'is-ok';
    if (s === 'izin' || s === 'sakit') return 'is-info';
    if (s === 'alfa') return 'is-bad';
    return 'is-mute';
};

const prokerStatusLabel = (s) =>
    ({
        pending: 'Menunggu ACC',
        approved: 'Disetujui',
        revision: 'Revisi',
        rejected: 'Ditolak',
        completed: 'Selesai',
    }[s] || s);

const prokerStatusClass = (s) =>
    ({
        pending: 'is-warn',
        approved: 'is-ok',
        revision: 'is-warn',
        rejected: 'is-bad',
        completed: 'is-ok',
    }[s] || 'is-mute');

/* ---------- angka naik pelan saat halaman dibuka (sama seperti Kahim) ---------- */
const shown = reactive({
    tasks: 0,
    done: 0,
    hadir: 0,
    unpaid: 0,
    taskPct: 0,
    attendPct: 0,
});
let frame = null;

const targets = () => ({
    tasks: props.tasks.length,
    done: doneTasks.value,
    hadir: hadirCount.value,
    unpaid: unpaidCash.value.length,
    taskPct: taskPercent.value,
    attendPct: attendPercent.value,
});

const play = () => {
    const to = targets();
    const reduce =
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (frame) window.cancelAnimationFrame(frame);

    if (reduce) {
        Object.assign(shown, to);
        return;
    }

    const from = { ...shown };
    const start = performance.now();
    const duration = 1100;

    const tick = (now) => {
        const t = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - t, 4);

        Object.keys(to).forEach((key) => {
            shown[key] = Math.round(from[key] + (to[key] - from[key]) * eased);
        });

        frame = t < 1 ? window.requestAnimationFrame(tick) : null;
    };

    frame = window.requestAnimationFrame(tick);
};

onMounted(play);
watch(
    () => [props.tasks.length, doneTasks.value, hadirCount.value, unpaidCash.value.length],
    play,
);
onUnmounted(() => {
    if (frame) window.cancelAnimationFrame(frame);
});
</script>

<template>
    <Head title="Dashboard Anggota" />

    <DashboardLayout>
        <div class="ag space-y-6">
            <!-- Banner (identik style Kahim) -->
            <section class="ag-banner ag-in" style="--i: 0">
                <svg class="ag-banner-deco" viewBox="0 0 220 220" aria-hidden="true">
                    <g fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">
                        <rect x="60" y="20" width="70" height="70" rx="22" transform="rotate(45 95 55)" />
                        <rect x="110" y="20" width="70" height="70" rx="22" transform="rotate(45 145 55)" />
                        <rect x="60" y="70" width="70" height="70" rx="22" transform="rotate(45 95 105)" />
                        <rect x="110" y="70" width="70" height="70" rx="22" transform="rotate(45 145 105)" />
                    </g>
                </svg>

                <div class="ag-banner-text">
                    <span class="ag-eyebrow">
                        Dashboard Anggota • {{ user?.division?.name || 'HIMATIKA UUI' }}
                    </span>
                    <h1>Halo, {{ user?.name }}</h1>
                    <p>
                        Pantau penugasan program kerja dari Kadiv maupun instruksi pimpinan, status iuran kas pribadi, dan riwayat kehadiran rapatmu.
                    </p>
                </div>

                <a href="#daftar-tugas" class="ag-cta">
                    Lihat Daftar Tugas
                    <span class="ag-cta-badge">{{ tasks.length }}</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>
            </section>

            <!-- 4 Kartu Statistik (identik grid & style Kahim) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="ag-stat ag-in" style="--i: 1">
                    <div class="ag-stat-top">
                        <p>Total Tugas</p>
                        <span class="ag-icon ag-icon-amber">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="5" y="3.5" width="14" height="17" rx="3" />
                                <path d="M9 9h6M9 13h6M9 17h3" />
                            </svg>
                        </span>
                    </div>
                    <strong class="ag-num">{{ shown.tasks }}</strong>
                    <small>Progres penyelesaian {{ taskPercent }}%</small>
                    <div
                        class="ag-bar ag-bar-sm"
                        role="progressbar"
                        :aria-valuenow="shown.taskPct"
                        aria-valuemin="0"
                        aria-valuemax="100"
                    >
                        <span :style="{ width: shown.taskPct + '%' }"></span>
                    </div>
                </div>

                <div class="ag-stat ag-in" style="--i: 2">
                    <div class="ag-stat-top">
                        <p>Tugas Selesai</p>
                        <span class="ag-icon ag-icon-green">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m5 12.5 4.5 4.5L19 7.5" />
                            </svg>
                        </span>
                    </div>
                    <strong class="ag-num">{{ shown.done }}</strong>
                    <small>Dari {{ tasks.length }} penugasan aktif</small>
                </div>

                <div class="ag-stat ag-in" style="--i: 3">
                    <div class="ag-stat-top">
                        <p>Kehadiran Rapat</p>
                        <span class="ag-icon ag-icon-wine">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3.5" y="5" width="17" height="15" rx="3" />
                                <path d="M8 3v4M16 3v4M3.5 10h17" />
                                <path d="m9 15 2 2 4-4" />
                            </svg>
                        </span>
                    </div>
                    <strong class="ag-num">
                        {{ shown.hadir }}<span class="ag-num-sub"> / {{ attendances.length }}</span>
                    </strong>
                    <small>Partisipasi rapat {{ attendPercent }}%</small>
                    <div
                        class="ag-bar ag-bar-sm"
                        role="progressbar"
                        :aria-valuenow="shown.attendPct"
                        aria-valuemin="0"
                        aria-valuemax="100"
                    >
                        <span :style="{ width: shown.attendPct + '%' }"></span>
                    </div>
                </div>

                <div class="ag-stat ag-stat-dark ag-in" style="--i: 4">
                    <div class="ag-stat-top">
                        <p>Tunggakan Kas</p>
                        <span class="ag-icon ag-icon-light">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="6" width="18" height="13" rx="3" />
                                <path d="M3 10h18M16 14.5h2" />
                            </svg>
                        </span>
                    </div>
                    <strong class="ag-num ag-num-light">
                        {{ unpaidCash.length > 0 ? `${shown.unpaid} Bulan` : 'Lunas' }}
                    </strong>
                    <small>
                        {{ unpaidCash.length > 0 ? 'Segera konfirmasi ke Sekben' : 'Semua iuran kas terbayar' }}
                    </small>
                </div>
            </div>

            <!-- Konten dua kolom (identik layout Kahim) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Kolom Kiri (2/3): Daftar Tugas Saya -->
                <section id="daftar-tugas" class="ag-card lg:col-span-2 ag-in" style="--i: 5">
                    <div class="ag-card-head">
                        <h2>Daftar Tugas Saya</h2>
                        <span class="ag-head-count">{{ visibleTasks.length }} tugas</span>
                    </div>

                    <div v-if="tasks.length" class="ag-chips" role="tablist">
                        <button
                            v-for="c in taskChips"
                            :key="c.key"
                            type="button"
                            role="tab"
                            class="ag-chip"
                            :class="{ 'is-active': taskFilter === c.key }"
                            :aria-selected="taskFilter === c.key"
                            @click="taskFilter = c.key"
                        >
                            {{ c.label }}
                            <span>{{ c.count }}</span>
                        </button>
                    </div>

                    <TransitionGroup name="ag-item" tag="div" class="ag-list">
                        <article
                            v-for="t in visibleTasks"
                            :key="t.id"
                            class="ag-item"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="ag-item-meta">
                                    <span class="ag-chip-tag">
                                        {{ taskSourceLabel(t) }}
                                    </span>
                                    <span v-if="t.assigner?.name" class="ag-deadline">
                                        Dari: <b>{{ t.assigner.name }}</b>
                                    </span>
                                    <span v-if="t.deadline" class="ag-deadline">
                                        • Deadline: {{ $formatTanggal(t.deadline) }}
                                    </span>
                                </div>
                                <h3 :class="{ 'is-done': t.status === 'done' }">
                                    {{ t.task_name || t.title }}
                                </h3>
                                <p v-if="t.notes || t.description">{{ t.notes || t.description }}</p>
                            </div>

                            <div
                                class="ag-seg"
                                :class="[`is-${t.status}`, { 'is-busy': updatingId === t.id }]"
                                role="group"
                                :aria-label="`Status tugas ${t.task_name || t.title}`"
                            >
                                <button
                                    v-for="s in statusOptions"
                                    :key="s.value"
                                    type="button"
                                    :class="{ 'is-on': t.status === s.value }"
                                    :disabled="updatingId === t.id"
                                    :aria-pressed="t.status === s.value"
                                    @click="t.status !== s.value && updateTaskStatus(t.id, s.value)"
                                >
                                    {{ s.label }}
                                </button>
                            </div>
                        </article>
                    </TransitionGroup>

                    <div v-if="!visibleTasks.length" class="ag-empty">
                        <p v-if="tasks.length">Tidak ada tugas dengan status ini.</p>
                        <p v-else>Belum ada tugas yang diberikan kepadamu.</p>
                        <button
                            v-if="tasks.length"
                            type="button"
                            class="ag-reset"
                            @click="taskFilter = 'all'"
                        >
                            Tampilkan semua
                        </button>
                    </div>
                </section>

                <!-- Kolom Kanan (1/3): Proker Divisi, Kas Pribadi, Riwayat Rapat -->
                <div class="space-y-6">
                    <!-- Program Kerja Divisi -->
                    <section class="ag-card ag-in" style="--i: 6">
                        <div class="ag-card-head">
                            <h2>Program Kerja Divisi</h2>
                        </div>

                        <div class="space-y-3">
                            <div v-for="wp in workPrograms" :key="wp.id" class="ag-box">
                                <div class="ag-box-row">
                                    <div class="min-w-0">
                                        <p class="ag-box-title">{{ wp.title }}</p>
                                        <p class="ag-box-sub">
                                            Target: {{ $formatTanggal(wp.target_date) }}
                                        </p>
                                    </div>
                                    <span class="ag-badge" :class="prokerStatusClass(wp.status)">
                                        {{ prokerStatusLabel(wp.status) }}
                                    </span>
                                </div>
                                <div class="ag-box-prog">
                                    <div class="ag-bar">
                                        <span :style="{ width: Math.min(100, wp.progress ?? 0) + '%' }"></span>
                                    </div>
                                    <b>{{ wp.progress ?? 0 }}%</b>
                                </div>
                            </div>

                            <p v-if="workPrograms.length === 0" class="ag-muted">
                                Belum ada program kerja divisi.
                            </p>
                        </div>
                    </section>

                    <!-- Status Iuran Kas Pribadi -->
                    <section class="ag-card ag-in" style="--i: 7">
                        <div class="ag-card-head">
                            <h2>Status Iuran Kas Pribadi</h2>
                        </div>

                        <div class="space-y-3">
                            <div v-for="c in cashDues" :key="c.id" class="ag-box">
                                <div class="ag-box-row">
                                    <div class="min-w-0">
                                        <p class="ag-box-title">{{ namaBulan(c.month) }} {{ c.year }}</p>
                                        <p class="ag-box-sub">{{ $formatRupiah(c.amount) }}</p>
                                    </div>
                                    <span
                                        class="ag-badge"
                                        :class="c.status === 'lunas' ? 'is-ok' : 'is-warn'"
                                    >
                                        {{ c.status === 'lunas' ? 'Lunas' : 'Belum lunas' }}
                                    </span>
                                </div>
                            </div>

                            <p v-if="cashDues.length === 0" class="ag-muted">
                                Belum ada tagihan iuran kas.
                            </p>
                        </div>
                    </section>

                    <!-- Riwayat Kehadiran Rapat -->
                    <section class="ag-card ag-in" style="--i: 8">
                        <div class="ag-card-head">
                            <h2>Riwayat Kehadiran Rapat</h2>
                        </div>

                        <div class="space-y-3">
                            <article v-for="a in attendances" :key="a.id" class="ag-meeting">
                                <span class="ag-meeting-dot" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <h3>{{ a.meeting?.title || 'Rapat Himpunan' }}</h3>
                                    <p>{{ $formatTanggal(a.meeting?.meeting_date, true) }}</p>
                                </div>
                                <span class="ag-badge ag-caps" :class="attendClass(a.status)">
                                    {{ a.status }}
                                </span>
                            </article>

                            <p v-if="attendances.length === 0" class="ag-muted">
                                Belum ada riwayat kehadiran rapat.
                            </p>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.ag {
    --wine-950: #300313;
    --wine-900: #4b061e;
    --wine-800: #6a0a2c;
    --wine-700: #790d35;
    --wine-500: #a72c5b;
    --pink-50: #fdf3f7;
    --pink-100: #f9e8ef;
    --pink-200: #efc3d5;
    --line: #efdae4;
    --ink: #321321;
    --muted: #7d6272;
    --ease: cubic-bezier(0.2, 0.8, 0.2, 1);
    color: var(--ink);
}

/* muncul bergantian */
.ag-in {
    animation: agUp 0.7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 70ms);
}

/* ---------- banner (identik Kahim) ---------- */
.ag-banner {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 28px;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(120deg, var(--wine-950), var(--wine-700) 70%, var(--wine-500));
    border-radius: 22px;
    box-shadow: 0 24px 50px -28px rgba(75, 6, 30, 0.7);
}

.ag-banner::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 38%, rgba(255, 255, 255, 0.09) 50%, transparent 62%);
    transform: translateX(-100%);
    animation: agSheen 9s ease-in-out 2s infinite;
    pointer-events: none;
}

.ag-banner-deco {
    position: absolute;
    top: -40px;
    right: -30px;
    width: 230px;
    color: rgba(255, 255, 255, 0.14);
    pointer-events: none;
}

.ag-banner-text {
    position: relative;
    z-index: 1;
    max-width: 62ch;
}

.ag-eyebrow {
    display: inline-block;
    margin-bottom: 10px;
    padding: 4px 12px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--pink-200);
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 999px;
}

.ag-banner h1 {
    margin: 0;
    font-size: clamp(1.3rem, 2.6vw, 1.85rem);
    font-weight: 800;
    line-height: 1.25;
    letter-spacing: -0.01em;
}

.ag-banner p {
    margin: 8px 0 0;
    font-size: 0.9rem;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.78);
}

.ag-cta {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: 10px;
    padding: 12px 18px;
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--wine-900);
    text-decoration: none;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 14px 28px -14px rgba(0, 0, 0, 0.5);
    transition: transform 0.3s var(--ease), box-shadow 0.3s;
}

.ag-cta:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 32px -14px rgba(0, 0, 0, 0.55);
}

.ag-cta:active {
    transform: translateY(0) scale(0.98);
}

.ag-cta-badge {
    min-width: 24px;
    padding: 2px 8px;
    font-size: 0.75rem;
    font-weight: 800;
    text-align: center;
    color: #fff;
    background: var(--wine-700);
    border-radius: 999px;
}

.ag-cta svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.3s var(--ease);
}

.ag-cta:hover svg {
    transform: translateX(4px);
}

/* ---------- kartu statistik (identik Kahim) ---------- */
.ag-stat {
    display: flex;
    flex-direction: column;
    padding: 20px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 18px;
    transition: transform 0.35s var(--ease), box-shadow 0.35s, border-color 0.35s;
}

.ag-stat:hover {
    transform: translateY(-4px);
    border-color: #e3bfd0;
    box-shadow: 0 20px 40px -22px rgba(75, 6, 30, 0.35);
}

.ag-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.ag-stat-top p {
    margin: 0;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
}

.ag-num {
    margin-top: 12px;
    font-size: 2.1rem;
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: -0.02em;
    color: var(--wine-800);
    font-variant-numeric: tabular-nums;
}

.ag-num-sub {
    font-size: 1.05rem;
    font-weight: 700;
    color: #b49aa8;
}

.ag-num-light {
    font-size: 1.65rem;
    color: #fff;
}

.ag-stat small {
    margin-top: 6px;
    font-size: 0.78rem;
    color: var(--muted);
}

.ag-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 11px;
}

.ag-icon svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.ag-icon-amber { color: #b45309; background: #fef3c7; }
.ag-icon-green { color: #047857; background: #d1fae5; }
.ag-icon-wine { color: var(--wine-700); background: var(--pink-100); }
.ag-icon-light { color: #fff; background: rgba(255, 255, 255, 0.14); }

.ag-stat-dark {
    background: linear-gradient(145deg, var(--wine-950), var(--wine-800));
    border-color: transparent;
}

.ag-stat-dark .ag-stat-top p { color: var(--pink-200); }
.ag-stat-dark small { color: rgba(255, 255, 255, 0.65); }

/* ---------- kartu konten (identik Kahim) ---------- */
.ag-card {
    padding: 24px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
}

.ag-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
}

.ag-card-head h2 {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
    color: var(--ink);
}

.ag-head-count {
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--wine-700);
}

/* filter chips */
.ag-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}

.ag-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    font: inherit;
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--wine-700);
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s, border-color 0.2s, transform 0.2s;
}

.ag-chip span {
    min-width: 19px;
    padding: 1px 6px;
    font-size: 0.68rem;
    text-align: center;
    background: var(--pink-100);
    border-radius: 999px;
}

.ag-chip:hover {
    transform: translateY(-1px);
    border-color: #dcaec3;
}

.ag-chip.is-active {
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    border-color: transparent;
}

.ag-chip.is-active span {
    color: #fff;
    background: rgba(255, 255, 255, 0.22);
}

/* daftar item tugas */
.ag-list {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.ag-item {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 16px;
    transition: border-color 0.3s, transform 0.3s var(--ease), box-shadow 0.3s;
}

.ag-item:hover {
    border-color: #dcaec3;
    transform: translateX(4px);
    box-shadow: 0 12px 28px -20px rgba(75, 6, 30, 0.45);
}

.ag-item-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.ag-chip-tag {
    display: inline-block;
    padding: 3px 11px;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--wine-700);
    background: var(--pink-100);
    border-radius: 999px;
}

.ag-deadline {
    font-size: 0.74rem;
    font-weight: 600;
    color: var(--muted);
}

.ag-item h3 {
    margin: 8px 0 0;
    font-size: 0.92rem;
    font-weight: 700;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.ag-item h3.is-done {
    color: #a58b98;
    text-decoration: line-through;
    text-decoration-thickness: 1.5px;
}

.ag-item p {
    margin: 4px 0 0;
    font-size: 0.78rem;
    line-height: 1.5;
    color: var(--muted);
}

/* segmented status */
.ag-seg {
    display: inline-flex;
    align-self: flex-start;
    flex-shrink: 0;
    padding: 4px;
    gap: 2px;
    background: #f2e1e9;
    border-radius: 11px;
    transition: opacity 0.2s;
}

.ag-seg.is-busy {
    opacity: 0.6;
}

.ag-seg button {
    padding: 7px 12px;
    font: inherit;
    font-size: 0.74rem;
    font-weight: 700;
    color: var(--muted);
    background: transparent;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s, box-shadow 0.2s;
}

.ag-seg button:hover:not(:disabled):not(.is-on) {
    color: var(--wine-800);
    background: rgba(255, 255, 255, 0.7);
}

.ag-seg button:disabled {
    cursor: wait;
}

.ag-seg button.is-on {
    color: #fff;
    box-shadow: 0 8px 14px -8px rgba(75, 6, 30, 0.7);
}

.ag-seg.is-todo button.is-on {
    background: #9a7f8c;
}

.ag-seg.is-in_progress button.is-on {
    background: linear-gradient(135deg, #e08a12, #f4b942);
}

.ag-seg.is-done button.is-on {
    background: linear-gradient(135deg, #2f9e6b, #51cf9a);
}

/* kotak kanan */
.ag-box {
    padding: 12px 14px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 14px;
}

.ag-box-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.ag-box-title {
    margin: 0;
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--ink);
    overflow-wrap: anywhere;
}

.ag-box-sub {
    margin: 2px 0 0;
    font-size: 0.75rem;
    color: var(--muted);
}

.ag-box-prog {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 9px;
}

.ag-box-prog .ag-bar {
    flex: 1;
}

.ag-box-prog b {
    flex-shrink: 0;
    font-size: 0.72rem;
    font-weight: 800;
    color: var(--wine-700);
    font-variant-numeric: tabular-nums;
}

.ag-bar {
    height: 7px;
    overflow: hidden;
    background: #f0dbe5;
    border-radius: 999px;
}

.ag-bar-sm {
    height: 5px;
    margin-top: 12px;
}

.ag-bar span {
    display: block;
    height: 100%;
    background: linear-gradient(90deg, var(--wine-700), var(--wine-500));
    border-radius: 999px;
    transition: width 1.1s var(--ease);
}

/* badge status */
.ag-badge {
    flex-shrink: 0;
    padding: 4px 11px;
    font-size: 0.7rem;
    font-weight: 800;
    border-radius: 999px;
    white-space: nowrap;
}

.ag-caps {
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.ag-badge.is-ok { color: #047857; background: #d1fae5; }
.ag-badge.is-warn { color: #b45309; background: #fef3c7; }
.ag-badge.is-info { color: #1d4ed8; background: #dbeafe; }
.ag-badge.is-bad { color: #be123c; background: #ffe4e6; }
.ag-badge.is-mute { color: var(--muted); background: #f3e6ec; }

/* rapat (identik Kahim) */
.ag-meeting {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 14px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 14px;
}

.ag-meeting-dot {
    flex-shrink: 0;
    width: 9px;
    height: 9px;
    margin-top: 6px;
    background: var(--wine-700);
    border-radius: 50%;
    box-shadow: 0 0 0 4px var(--pink-100);
}

.ag-meeting h3 {
    margin: 0;
    font-size: 0.86rem;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.ag-meeting p {
    margin: 3px 0 0;
    font-size: 0.75rem;
    color: var(--muted);
}

/* empty & transisi */
.ag-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 36px 16px;
    font-size: 0.82rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed #e3c3d3;
    border-radius: 16px;
}

.ag-empty p {
    margin: 0;
}

.ag-reset {
    padding: 7px 16px;
    font: inherit;
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--wine-700);
    background: var(--pink-100);
    border: 0;
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}

.ag-reset:hover {
    color: #fff;
    background: var(--wine-700);
}

.ag-muted {
    margin: 0;
    padding: 8px 0;
    font-size: 0.8rem;
    text-align: center;
    color: var(--muted);
}

.ag-item-enter-active,
.ag-item-leave-active {
    transition: opacity 0.28s, transform 0.28s;
}

.ag-item-leave-active {
    position: absolute;
    width: 100%;
}

.ag-item-move {
    transition: transform 0.28s;
}

.ag-item-enter-from,
.ag-item-leave-to {
    opacity: 0;
    transform: translateY(10px);
}

@media (min-width: 640px) {
    .ag-banner {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: 32px 36px;
    }

    .ag-cta {
        align-self: center;
        flex-shrink: 0;
    }

    .ag-item {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }

    .ag-seg {
        align-self: center;
    }
}

@keyframes agUp {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: none; }
}

@keyframes agSheen {
    0% { transform: translateX(-100%); }
    40%, 100% { transform: translateX(100%); }
}

@media (prefers-reduced-motion: reduce) {
    .ag *,
    .ag *::before,
    .ag *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>