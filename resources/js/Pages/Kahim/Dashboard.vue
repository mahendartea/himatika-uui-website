<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, onUnmounted, reactive, watch } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_pengurus: 0,
            pending_proker: 0,
            approved_proker: 0,
            avg_progress: 0,
            saldo_kas: 0,
        }),
    },
    recentPendingPrograms: {
        type: Array,
        default: () => [],
    },
    upcomingMeetings: {
        type: Array,
        default: () => [],
    },
    divisionsSummary: {
        type: Array,
        default: () => [],
    },
});

// ---------- angka naik pelan saat halaman dibuka ----------

const shown = reactive({ pending: 0, approved: 0, pengurus: 0, progress: 0 });
let frame = null;

const targets = () => ({
    pending: Number(props.stats.pending_proker) || 0,
    approved: Number(props.stats.approved_proker) || 0,
    pengurus: Number(props.stats.total_pengurus) || 0,
    progress: Math.min(100, Math.max(0, Number(props.stats.avg_progress) || 0)),
});

const play = () => {
    const to = targets();
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
watch(() => props.stats, play, { deep: true });
onUnmounted(() => {
    if (frame) window.cancelAnimationFrame(frame);
});

const percent = (item) => {
    const total = Number(item.total_proker) || 0;
    if (!total) return 0;
    return Math.min(100, Math.round(((Number(item.approved_proker) || 0) / total) * 100));
};
</script>

<template>
    <Head title="Dashboard Kahim" />

    <DashboardLayout>
        <div class="kh space-y-6">
            <!-- Banner -->
            <section class="kh-banner kh-in" style="--i: 0">
                <svg class="kh-banner-deco" viewBox="0 0 220 220" aria-hidden="true">
                    <g fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">
                        <rect x="60" y="20" width="70" height="70" rx="22" transform="rotate(45 95 55)" />
                        <rect x="110" y="20" width="70" height="70" rx="22" transform="rotate(45 145 55)" />
                        <rect x="60" y="70" width="70" height="70" rx="22" transform="rotate(45 95 105)" />
                        <rect x="110" y="70" width="70" height="70" rx="22" transform="rotate(45 145 105)" />
                    </g>
                </svg>

                <div class="kh-banner-text">
                    <span class="kh-eyebrow">Dashboard Kahim</span>
                    <h1>Ringkasan Eksekutif Ketua Himpunan</h1>
                    <p>
                        Pantau pengajuan program kerja divisi, progres realisasi, dan kondisi kas organisasi.
                    </p>
                </div>

                <Link :href="route('kahim.approvals.index')" class="kh-cta">
                    Tinjau Approval Proker
                    <span class="kh-cta-badge">{{ stats.pending_proker }}</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </Link>
            </section>

            <!-- Kartu statistik -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="kh-stat kh-in" style="--i: 1">
                    <div class="kh-stat-top">
                        <p>Menunggu ACC</p>
                        <span class="kh-icon kh-icon-amber">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kh-num">{{ shown.pending }}</strong>
                    <small>Proposal proker baru</small>
                </div>

                <div class="kh-stat kh-in" style="--i: 2">
                    <div class="kh-stat-top">
                        <p>Proker Disetujui</p>
                        <span class="kh-icon kh-icon-green">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m5 12.5 4.5 4.5L19 7.5" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kh-num">{{ shown.approved }}</strong>
                    <small>Rata-rata progres {{ stats.avg_progress }}%</small>
                    <div class="kh-bar kh-bar-sm" role="progressbar" :aria-valuenow="shown.progress" aria-valuemin="0" aria-valuemax="100">
                        <span :style="{ width: shown.progress + '%' }"></span>
                    </div>
                </div>

                <div class="kh-stat kh-in" style="--i: 3">
                    <div class="kh-stat-top">
                        <p>Pengurus Aktif</p>
                        <span class="kh-icon kh-icon-wine">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="9" cy="8" r="3.5" />
                                <path d="M2.5 20c.6-3.6 3.1-5.5 6.5-5.5s5.9 1.9 6.5 5.5" />
                                <path d="M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c2 .6 3.2 2.3 3.5 5.2" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kh-num">{{ shown.pengurus }}</strong>
                    <small>Seluruh divisi HIMATIKA</small>
                </div>

                <div class="kh-stat kh-stat-dark kh-in" style="--i: 4">
                    <div class="kh-stat-top">
                        <p>Saldo Kas Himpunan</p>
                        <span class="kh-icon kh-icon-light">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="6" width="18" height="13" rx="3" />
                                <path d="M3 10h18M16 14.5h2" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kh-num kh-num-money">{{ $formatRupiah(stats.saldo_kas) }}</strong>
                    <small>Update real-time Sekben</small>
                </div>
            </div>

            <!-- Konten dua kolom -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <section class="kh-card lg:col-span-2 kh-in" style="--i: 5">
                    <div class="kh-card-head">
                        <h2>Antrean Persetujuan Program Kerja</h2>
                        <Link :href="route('kahim.approvals.index')" class="kh-link">Kelola Semua →</Link>
                    </div>

                    <div class="space-y-3">
                        <article
                            v-for="item in recentPendingPrograms"
                            :key="item.id"
                            class="kh-item"
                        >
                            <div class="min-w-0">
                                <span class="kh-chip">{{ item.division?.name || 'Divisi' }}</span>
                                <h3>{{ item.title }}</h3>
                                <p>Target Pelaksanaan: {{ $formatTanggal(item.target_date) }}</p>
                            </div>

                            <Link :href="route('kahim.approvals.index')" class="kh-btn">Tinjau</Link>
                        </article>

                        <div v-if="recentPendingPrograms.length === 0" class="kh-empty">
                            Tidak ada program kerja yang menunggu persetujuan.
                        </div>
                    </div>
                </section>

                <div class="space-y-6">
                    <section class="kh-card kh-in" style="--i: 6">
                        <div class="kh-card-head">
                            <h2>Realisasi Proker Divisi</h2>
                        </div>

                        <div class="space-y-3">
                            <div v-for="div in divisionsSummary" :key="div.id" class="kh-division">
                                <div class="kh-division-row">
                                    <span>{{ div.name }}</span>
                                    <b>{{ div.approved_proker }} / {{ div.total_proker }} ACC</b>
                                </div>
                                <div class="kh-bar" role="progressbar" :aria-valuenow="percent(div)" aria-valuemin="0" aria-valuemax="100">
                                    <span :style="{ width: percent(div) + '%' }"></span>
                                </div>
                            </div>

                            <p v-if="divisionsSummary.length === 0" class="kh-muted">Belum ada data divisi.</p>
                        </div>
                    </section>

                    <section class="kh-card kh-in" style="--i: 7">
                        <div class="kh-card-head">
                            <h2>Agenda Rapat Terdekat</h2>
                        </div>

                        <div class="space-y-3">
                            <article v-for="m in upcomingMeetings" :key="m.id" class="kh-meeting">
                                <span class="kh-meeting-dot" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <h3>{{ m.title }}</h3>
                                    <p>{{ $formatTanggal(m.meeting_date, true) }} • {{ m.location }}</p>
                                </div>
                            </article>

                            <p v-if="upcomingMeetings.length === 0" class="kh-muted">
                                Belum ada jadwal rapat mendatang.
                            </p>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.kh {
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
.kh-in {
    animation: khUp 0.7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 70ms);
}

/* ---------- banner ---------- */
.kh-banner {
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

.kh-banner::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 38%, rgba(255, 255, 255, 0.09) 50%, transparent 62%);
    transform: translateX(-100%);
    animation: khSheen 9s ease-in-out 2s infinite;
    pointer-events: none;
}

.kh-banner-deco {
    position: absolute;
    top: -40px;
    right: -30px;
    width: 230px;
    color: rgba(255, 255, 255, 0.14);
    pointer-events: none;
}

.kh-banner-text {
    position: relative;
    z-index: 1;
    max-width: 62ch;
}

.kh-eyebrow {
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

.kh-banner h1 {
    margin: 0;
    font-size: clamp(1.3rem, 2.6vw, 1.85rem);
    font-weight: 800;
    line-height: 1.25;
    letter-spacing: -0.01em;
}

.kh-banner p {
    margin: 8px 0 0;
    font-size: 0.9rem;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.78);
}

.kh-cta {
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

.kh-cta:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 32px -14px rgba(0, 0, 0, 0.55);
}

.kh-cta:active {
    transform: translateY(0) scale(0.98);
}

.kh-cta-badge {
    min-width: 24px;
    padding: 2px 8px;
    font-size: 0.75rem;
    font-weight: 800;
    text-align: center;
    color: #fff;
    background: var(--wine-700);
    border-radius: 999px;
}

.kh-cta svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.3s var(--ease);
}

.kh-cta:hover svg {
    transform: translateX(4px);
}

/* ---------- kartu statistik ---------- */
.kh-stat {
    display: flex;
    flex-direction: column;
    padding: 20px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 18px;
    transition: transform 0.35s var(--ease), box-shadow 0.35s, border-color 0.35s;
}

.kh-stat:hover {
    transform: translateY(-4px);
    border-color: #e3bfd0;
    box-shadow: 0 20px 40px -22px rgba(75, 6, 30, 0.35);
}

.kh-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.kh-stat-top p {
    margin: 0;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--muted);
}

.kh-num {
    margin-top: 12px;
    font-size: 2.1rem;
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: -0.02em;
    color: var(--wine-800);
    font-variant-numeric: tabular-nums;
}

.kh-num-money {
    font-size: 1.55rem;
    color: #fff;
}

.kh-stat small {
    margin-top: 6px;
    font-size: 0.78rem;
    color: var(--muted);
}

.kh-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 11px;
}

.kh-icon svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.kh-icon-amber { color: #b45309; background: #fef3c7; }
.kh-icon-green { color: #047857; background: #d1fae5; }
.kh-icon-wine { color: var(--wine-700); background: var(--pink-100); }
.kh-icon-light { color: #fff; background: rgba(255, 255, 255, 0.14); }

.kh-stat-dark {
    background: linear-gradient(145deg, var(--wine-950), var(--wine-800));
    border-color: transparent;
}

.kh-stat-dark .kh-stat-top p { color: var(--pink-200); }
.kh-stat-dark small { color: rgba(255, 255, 255, 0.65); }

/* ---------- kartu konten ---------- */
.kh-card {
    padding: 24px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
}

.kh-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
}

.kh-card-head h2 {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
    color: var(--ink);
}

.kh-link {
    flex-shrink: 0;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--wine-700);
    text-decoration: none;
}

.kh-link:hover {
    text-decoration: underline;
    text-underline-offset: 3px;
}

.kh-item {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 16px;
    transition: border-color 0.3s, transform 0.3s var(--ease), box-shadow 0.3s;
}

.kh-item:hover {
    border-color: #dcaec3;
    transform: translateX(4px);
    box-shadow: 0 12px 28px -20px rgba(75, 6, 30, 0.45);
}

.kh-chip {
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

.kh-item h3 {
    margin: 8px 0 0;
    font-size: 0.92rem;
    font-weight: 700;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.kh-item p {
    margin: 4px 0 0;
    font-size: 0.78rem;
    color: var(--muted);
}

.kh-btn {
    align-self: flex-start;
    flex-shrink: 0;
    padding: 9px 18px;
    font-size: 0.78rem;
    font-weight: 700;
    color: #fff;
    text-align: center;
    text-decoration: none;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    border-radius: 10px;
    box-shadow: 0 10px 20px -12px rgba(121, 13, 53, 0.9);
    transition: transform 0.3s var(--ease), box-shadow 0.3s;
}

.kh-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 24px -12px rgba(121, 13, 53, 1);
}

.kh-empty {
    padding: 36px 16px;
    font-size: 0.8rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed #e3c3d3;
    border-radius: 16px;
}

.kh-muted {
    margin: 0;
    padding: 8px 0;
    font-size: 0.8rem;
    text-align: center;
    color: var(--muted);
}

/* progres divisi */
.kh-division {
    padding: 12px 14px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 14px;
}

.kh-division-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
}

.kh-division-row span {
    font-size: 0.85rem;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.kh-division-row b {
    flex-shrink: 0;
    font-size: 0.72rem;
    font-weight: 800;
    color: var(--wine-700);
}

.kh-bar {
    height: 7px;
    overflow: hidden;
    background: #f0dbe5;
    border-radius: 999px;
}

.kh-bar-sm {
    height: 5px;
    margin-top: 12px;
}

.kh-bar span {
    display: block;
    height: 100%;
    background: linear-gradient(90deg, var(--wine-700), var(--wine-500));
    border-radius: 999px;
    transition: width 1.1s var(--ease);
}

/* rapat */
.kh-meeting {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 14px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 14px;
}

.kh-meeting-dot {
    flex-shrink: 0;
    width: 9px;
    height: 9px;
    margin-top: 6px;
    background: var(--wine-700);
    border-radius: 50%;
    box-shadow: 0 0 0 4px var(--pink-100);
}

.kh-meeting h3 {
    margin: 0;
    font-size: 0.88rem;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.kh-meeting p {
    margin: 3px 0 0;
    font-size: 0.76rem;
    color: var(--muted);
}

@media (min-width: 640px) {
    .kh-banner {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: 32px 36px;
    }

    .kh-cta {
        align-self: center;
        flex-shrink: 0;
    }

    .kh-item {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }

    .kh-btn {
        align-self: center;
    }
}

@keyframes khUp {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: none; }
}

@keyframes khSheen {
    0% { transform: translateX(-100%); }
    40%, 100% { transform: translateX(100%); }
}

@media (prefers-reduced-motion: reduce) {
    .kh *,
    .kh *::before,
    .kh *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>