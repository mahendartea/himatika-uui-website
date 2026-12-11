<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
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

const unpaidCash = computed(() => props.cashDues.filter((c) => c.status === 'unpaid'));
const hadirCount = computed(() => props.attendances.filter((a) => a.status === 'hadir').length);

const updatingId = ref(null);

const updateTaskStatus = (taskId, newStatus) => {
    updatingId.value = taskId;
    router.post(
        route('anggota.tasks.update-status', taskId),
        { _method: 'patch', status: newStatus },
        {
            preserveScroll: true,
            onFinish: () => (updatingId.value = null),
        }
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
    taskFilter.value === 'all' ? props.tasks : props.tasks.filter((t) => t.status === taskFilter.value)
);

const doneTasks = computed(() => props.tasks.filter((t) => t.status === 'done').length);
const taskPercent = computed(() =>
    props.tasks.length ? Math.round((doneTasks.value / props.tasks.length) * 100) : 0
);

const attendPercent = computed(() =>
    props.attendances.length ? Math.round((hadirCount.value / props.attendances.length) * 100) : 0
);

const attendClass = (s) => {
    if (s === 'hadir') return 'is-ok';
    if (s === 'izin' || s === 'sakit') return 'is-info';
    if (s === 'alfa') return 'is-bad';
    return 'is-mute';
};

const prokerStatusLabel = (s) => ({
    pending: 'Menunggu ACC',
    approved: 'Disetujui',
    revision: 'Revisi',
    rejected: 'Ditolak',
    completed: 'Selesai',
}[s] || s);

const prokerStatusClass = (s) => ({
    pending: 'is-warn',
    approved: 'is-ok',
    revision: 'is-warn',
    rejected: 'is-bad',
    completed: 'is-ok',
}[s] || 'is-mute');

/* hitung naik */
const shown = reactive({ tasks: 0, unpaid: 0, hadir: 0 });
const animateKey = (key, to, duration = 900) => {
    const start = performance.now();
    const step = (now) => {
        const p = Math.min((now - start) / duration, 1);
        shown[key] = Math.round(to * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};
const runCounters = () => {
    animateKey('tasks', props.tasks.length);
    animateKey('unpaid', unpaidCash.value.length);
    animateKey('hadir', hadirCount.value);
};
onMounted(runCounters);
watch(() => [props.tasks.length, unpaidCash.value.length, hadirCount.value], runCounters);

const initials = computed(() =>
    (user.value?.name || '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join('')
);
</script>

<template>
    <Head title="Dashboard Anggota" />

    <DashboardLayout>
        <div class="ag">
            <!-- banner -->
            <section class="ag-banner">
                <div class="ag-shape"></div>
                <div class="ag-banner-main">
                    <div class="ag-avatar">{{ initials }}</div>
                    <div>
                        <h1>Halo, {{ user?.name }}</h1>
                        <p>
                            Divisi {{ user?.division?.name || '-' }}. Pantau tugas program kerja dari Kadiv maupun
                            instruksi pimpinan, status kas pribadi, dan kehadiran rapatmu.
                        </p>
                    </div>
                </div>
            </section>

            <!-- ringkasan -->
            <section class="ag-stats">
                <article class="ag-stat" style="--i: 0">
                    <div class="ag-stat-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="3.5" width="14" height="17" rx="3" />
                            <path d="m9 11 2 2 4-4M9 17h6" />
                        </svg>
                    </div>
                    <p class="ag-stat-label">Tugas saya</p>
                    <p class="ag-stat-value">{{ shown.tasks }}</p>
                    <div class="ag-progress" aria-hidden="true">
                        <span :style="{ width: taskPercent + '%' }"></span>
                    </div>
                    <p class="ag-stat-note">{{ doneTasks }} selesai, {{ taskPercent }}% dari total penugasan</p>
                </article>

                <article class="ag-stat" :class="{ 'is-alert': unpaidCash.length > 0, 'is-good': unpaidCash.length === 0 }" style="--i: 1">
                    <div class="ag-stat-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="6" width="18" height="12" rx="3" />
                            <circle cx="12" cy="12" r="2.6" />
                            <path d="M6.5 9.5v.01M17.5 14.5v.01" />
                        </svg>
                    </div>
                    <p class="ag-stat-label">Tunggakan kas</p>
                    <p class="ag-stat-value">{{ shown.unpaid }}<span class="ag-unit"> Bulan</span></p>
                    <p class="ag-stat-note">
                        {{ unpaidCash.length > 0 ? 'Segera konfirmasi ke Sekben' : 'Semua iuran kas lunas' }}
                    </p>
                </article>

                <article class="ag-stat" style="--i: 2">
                    <div class="ag-stat-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3.5" y="5" width="17" height="15" rx="3" />
                            <path d="M8 3v4M16 3v4M3.5 10h17" />
                            <path d="m9 15 2 2 4-4" />
                        </svg>
                    </div>
                    <p class="ag-stat-label">Kehadiran rapat</p>
                    <p class="ag-stat-value">
                        {{ shown.hadir }}<span class="ag-unit"> / {{ attendances.length }}</span>
                    </p>
                    <div class="ag-progress" aria-hidden="true">
                        <span :style="{ width: attendPercent + '%' }"></span>
                    </div>
                    <p class="ag-stat-note">{{ attendPercent }}% total rapat diikuti</p>
                </article>
            </section>

            <div class="ag-grid">
                <!-- tugas -->
                <section class="ag-card" style="--i: 0">
                    <div class="ag-card-head">
                        <h2>Daftar tugas saya</h2>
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
                        <article v-for="(t, i) in visibleTasks" :key="t.id" class="ag-task" :style="{ '--n': i }">
                            <div class="ag-task-main">
                                <div class="ag-task-meta">
                                    <span class="ag-tag">{{ t.work_program?.title || t.category_label || 'Instruksi Kahim' }}</span>
                                    <span v-if="t.deadline" class="ag-deadline">
                                        Deadline: {{ $formatTanggal(t.deadline) }}
                                    </span>
                                </div>
                                <h3 :class="{ 'is-done': t.status === 'done' }">{{ t.task_name || t.title }}</h3>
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
                        <div class="ag-empty-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="5" y="3.5" width="14" height="17" rx="3" />
                                <path d="M9 9h6M9 13h6M9 17h3" />
                            </svg>
                        </div>
                        <p v-if="tasks.length">Tidak ada tugas dengan status ini.</p>
                        <p v-else>Belum ada tugas yang diberikan kepadamu.</p>
                        <button v-if="tasks.length" type="button" class="ag-reset" @click="taskFilter = 'all'">
                            Tampilkan semua
                        </button>
                    </div>
                </section>

                <div class="ag-side">
                    <!-- proker divisi -->
                    <section class="ag-card" style="--i: 1">
                        <div class="ag-card-head">
                            <h2>Program kerja divisi</h2>
                        </div>
                        <div class="ag-rows">
                            <div v-for="(wp, i) in workPrograms" :key="wp.id" class="ag-row" :style="{ '--n': i }">
                                <div class="min-w-0">
                                    <p class="ag-row-title truncate">{{ wp.title }}</p>
                                    <p class="ag-row-sub">
                                        Target: {{ $formatTanggal(wp.target_date) }} • Progres {{ wp.progress ?? 0 }}%
                                    </p>
                                </div>
                                <span class="ag-badge" :class="prokerStatusClass(wp.status)">
                                    {{ prokerStatusLabel(wp.status) }}
                                </span>
                            </div>
                            <p v-if="workPrograms.length === 0" class="ag-none">Belum ada program kerja divisi.</p>
                        </div>
                    </section>

                    <!-- kas -->
                    <section class="ag-card" style="--i: 2">
                        <div class="ag-card-head">
                            <h2>Status iuran kas pribadi</h2>
                        </div>
                        <div class="ag-rows">
                            <div v-for="(c, i) in cashDues" :key="c.id" class="ag-row" :style="{ '--n': i }">
                                <div>
                                    <p class="ag-row-title">{{ namaBulan(c.month) }} {{ c.year }}</p>
                                    <p class="ag-row-sub">{{ $formatRupiah(c.amount) }}</p>
                                </div>
                                <span class="ag-badge" :class="c.status === 'paid' ? 'is-ok' : 'is-warn'">
                                    {{ c.status === 'paid' ? 'Lunas' : 'Belum lunas' }}
                                </span>
                            </div>
                            <p v-if="cashDues.length === 0" class="ag-none">Belum ada tagihan iuran kas.</p>
                        </div>
                    </section>

                    <!-- absensi -->
                    <section class="ag-card" style="--i: 3">
                        <div class="ag-card-head">
                            <h2>Riwayat kehadiran rapat</h2>
                        </div>
                        <div class="ag-rows">
                            <div v-for="(a, i) in attendances" :key="a.id" class="ag-row" :style="{ '--n': i }">
                                <div>
                                    <p class="ag-row-title">{{ a.meeting?.title || 'Rapat Himpunan' }}</p>
                                    <p class="ag-row-sub">{{ $formatTanggal(a.meeting?.meeting_date, true) }}</p>
                                </div>
                                <span class="ag-badge ag-caps" :class="attendClass(a.status)">{{ a.status }}</span>
                            </div>
                            <p v-if="attendances.length === 0" class="ag-none">Belum ada riwayat kehadiran rapat.</p>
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
    --wine-800: #5b0928;
    --wine-700: #790d35;
    --wine-600: #9b1346;
    --wine-100: #f7dde8;
    --wine-50: #fffafd;
    --ink: #2a1520;
    --muted: #7d6571;
    --line: #efdde5;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: var(--ink);
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* banner */
.ag-banner {
    position: relative;
    overflow: hidden;
    padding: 32px 36px;
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-950), var(--wine-800));
    animation: agIn 0.6s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ag-shape {
    position: absolute;
    right: -70px;
    top: -90px;
    width: 300px;
    height: 300px;
    border-radius: 38% 62% 55% 45%;
    background: rgba(255, 255, 255, 0.07);
    animation: agMorph 14s ease-in-out infinite;
}
.ag-banner-main {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 18px;
}
.ag-avatar {
    flex-shrink: 0;
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--wine-800);
    background: linear-gradient(135deg, #fff, var(--wine-100));
    border-radius: 18px;
}
.ag-banner h1 {
    margin: 0 0 6px;
    font-size: clamp(1.35rem, 3vw, 1.85rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.2;
}
.ag-banner p {
    margin: 0;
    max-width: 560px;
    font-size: 0.9rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.75);
}

/* statistik */
.ag-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}
.ag-stat {
    padding: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 14px 34px -26px rgba(75, 6, 30, 0.45);
    transition: transform 0.3s, box-shadow 0.3s, border-color 0.3s;
    animation: agIn 0.6s calc(var(--i) * 0.08s + 0.1s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ag-stat:hover {
    transform: translateY(-5px);
    border-color: #e6c3d2;
    box-shadow: 0 24px 40px -26px rgba(75, 6, 30, 0.6);
}
.ag-stat-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    margin-bottom: 16px;
    background: var(--wine-100);
    border-radius: 14px;
    transition: transform 0.3s, background 0.3s;
}
.ag-stat-icon svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: var(--wine-700);
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: stroke 0.3s;
}
.ag-stat:hover .ag-stat-icon {
    transform: rotate(-6deg) scale(1.06);
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
}
.ag-stat:hover .ag-stat-icon svg {
    stroke: #fff;
}
.ag-stat-label {
    margin: 0;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--muted);
}
.ag-stat-value {
    margin: 4px 0 8px;
    font-size: 2.1rem;
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: -0.02em;
    color: var(--wine-900);
    font-variant-numeric: tabular-nums;
}
.ag-unit {
    font-size: 1.05rem;
    font-weight: 700;
    color: #b9a3ae;
}
.ag-stat-note {
    margin: 0;
    font-size: 0.78rem;
    color: var(--muted);
}
.ag-stat.is-alert {
    border-color: #f0c98f;
}
.ag-stat.is-alert .ag-stat-value {
    color: #a5600b;
}
.ag-stat.is-good .ag-stat-value {
    color: #1f7a52;
}
.ag-progress {
    height: 6px;
    margin-bottom: 10px;
    overflow: hidden;
    background: #f5e9ef;
    border-radius: 999px;
}
.ag-progress span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, var(--wine-700), #d6336c);
    transform-origin: left;
    animation: agGrow 1.1s 0.4s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}

/* grid */
.ag-grid {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 18px;
    align-items: start;
}
.ag-side {
    display: flex;
    flex-direction: column;
    gap: 18px;
    min-width: 0;
}
.ag-card {
    min-width: 0;
    padding: 24px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 14px 34px -26px rgba(75, 6, 30, 0.45);
    animation: agIn 0.6s calc(var(--i) * 0.1s + 0.3s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ag-card-head h2 {
    margin: 0 0 16px;
    font-size: 1.02rem;
    font-weight: 800;
    color: var(--wine-900);
}

/* filter */
.ag-chips {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}
.ag-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    font: inherit;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--wine-800);
    background: var(--wine-50);
    border: 1.5px solid var(--line);
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s, border-color 0.2s, transform 0.2s;
}
.ag-chip span {
    min-width: 20px;
    padding: 1px 6px;
    font-size: 0.7rem;
    text-align: center;
    background: var(--wine-100);
    border-radius: 999px;
}
.ag-chip:hover {
    transform: translateY(-2px);
    border-color: #e0b8cb;
}
.ag-chip.is-active {
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
    border-color: transparent;
}
.ag-chip.is-active span {
    color: #fff;
    background: rgba(255, 255, 255, 0.22);
}

/* tugas */
.ag-list {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.ag-task {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding: 16px 18px;
    background: var(--wine-50);
    border: 1px solid var(--line);
    border-radius: 16px;
    transition: transform 0.25s, border-color 0.25s, background 0.25s;
    animation: agIn 0.5s calc(var(--n) * 0.05s + 0.3s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ag-task:hover {
    transform: translateX(4px);
    background: #fff;
    border-color: #e6c3d2;
}
.ag-task-main {
    flex: 1;
    min-width: 180px;
}
.ag-task-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.ag-tag {
    display: inline-block;
    padding: 3px 10px;
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--wine-700);
    background: var(--wine-100);
    border-radius: 999px;
}
.ag-deadline {
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--muted);
}
.ag-task h3 {
    margin: 8px 0 0;
    font-size: 0.93rem;
    font-weight: 800;
    color: var(--wine-900);
    transition: color 0.2s;
}
.ag-task h3.is-done {
    color: #a58b98;
    text-decoration: line-through;
    text-decoration-thickness: 1.5px;
}
.ag-task-main p {
    margin: 4px 0 0;
    font-size: 0.8rem;
    line-height: 1.5;
    color: var(--muted);
}

/* segmented status */
.ag-seg {
    display: inline-flex;
    padding: 4px;
    gap: 2px;
    background: #f5e9ef;
    border-radius: 12px;
    transition: opacity 0.2s;
}
.ag-seg.is-busy {
    opacity: 0.6;
}
.ag-seg button {
    padding: 8px 13px;
    font: inherit;
    font-size: 0.74rem;
    font-weight: 700;
    color: var(--muted);
    background: transparent;
    border: 0;
    border-radius: 9px;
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

/* baris */
.ag-rows {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ag-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 16px;
    background: var(--wine-50);
    border: 1px solid #f6eaf0;
    border-radius: 14px;
    transition: transform 0.25s, border-color 0.25s;
    animation: agIn 0.5s calc(var(--n) * 0.05s + 0.4s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ag-row:hover {
    transform: translateX(4px);
    border-color: #e6c3d2;
}
.ag-row-title {
    margin: 0;
    font-size: 0.88rem;
    font-weight: 800;
    color: var(--wine-900);
}
.ag-row-sub {
    margin: 2px 0 0;
    font-size: 0.76rem;
    color: var(--muted);
}
.ag-badge {
    flex-shrink: 0;
    padding: 5px 13px;
    font-size: 0.74rem;
    font-weight: 800;
    border-radius: 999px;
    white-space: nowrap;
}
.ag-caps {
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ag-badge.is-ok {
    color: #1f7a52;
    background: #dff5ea;
}
.ag-badge.is-warn {
    color: #a5600b;
    background: #fdf0d5;
}
.ag-badge.is-info {
    color: #1c6ea4;
    background: #deeefa;
}
.ag-badge.is-bad {
    color: #c2255c;
    background: #fdecf2;
}
.ag-badge.is-mute {
    color: var(--muted);
    background: #f7eef2;
}
.ag-none {
    margin: 0;
    padding: 18px 10px;
    font-size: 0.82rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed #e3c4d3;
    border-radius: 14px;
}

/* transisi */
.ag-item-enter-active,
.ag-item-leave-active {
    transition: opacity 0.3s, transform 0.3s;
}
.ag-item-leave-active {
    position: absolute;
    width: 100%;
}
.ag-item-move {
    transition: transform 0.3s;
}
.ag-item-enter-from,
.ag-item-leave-to {
    opacity: 0;
    transform: translateY(12px);
}

/* kosong */
.ag-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 30px 16px 34px;
    text-align: center;
    font-size: 0.86rem;
    color: var(--muted);
    border: 1px dashed #e3c4d3;
    border-radius: 16px;
}
.ag-empty p {
    margin: 0;
}
.ag-empty-icon {
    display: grid;
    place-items: center;
    width: 54px;
    height: 54px;
    background: var(--wine-100);
    border-radius: 16px;
}
.ag-empty-icon svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: var(--wine-700);
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.ag-reset {
    padding: 8px 18px;
    font: inherit;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--wine-700);
    background: var(--wine-100);
    border: 0;
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}
.ag-reset:hover {
    color: #fff;
    background: var(--wine-700);
}
.ag-chip:focus-visible,
.ag-seg button:focus-visible,
.ag-reset:focus-visible {
    outline: 3px solid rgba(155, 19, 70, 0.4);
    outline-offset: 2px;
}

@keyframes agIn {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes agGrow {
    from {
        transform: scaleX(0);
    }
    to {
        transform: scaleX(1);
    }
}
@keyframes agMorph {
    0%,
    100% {
        border-radius: 38% 62% 55% 45%;
        transform: rotate(0);
    }
    50% {
        border-radius: 58% 42% 40% 60%;
        transform: rotate(14deg) translate(-10px, 10px);
    }
}

@media (max-width: 1024px) {
    .ag-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 720px) {
    .ag-stats {
        grid-template-columns: 1fr;
    }
    .ag-banner {
        padding: 26px 22px;
    }
    .ag-banner-main {
        align-items: flex-start;
    }
    .ag-card {
        padding: 18px;
    }
    .ag-seg {
        width: 100%;
    }
    .ag-seg button {
        flex: 1;
        padding: 9px 6px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .ag *,
    .ag *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>