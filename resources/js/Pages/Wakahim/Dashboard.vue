<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_pengurus: 0,
            pending_proker: 0,
            total_meetings: 0,
            total_alfa: 0,
            done_tasks: 0,
            total_tasks: 0,
        }),
    },
    topActiveUsers: {
        type: Array,
        default: () => [],
    },
});

const search = ref('');

const filteredUsers = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.topActiveUsers;
    return props.topActiveUsers.filter((u) =>
        [u.name, u.nim, u.division?.name, u.role].some((v) => (v || '').toString().toLowerCase().includes(q))
    );
});

const taskPercent = computed(() => {
    const total = Number(props.stats.total_tasks) || 0;
    if (!total) return 0;
    return Math.round((Number(props.stats.done_tasks) / total) * 100);
});

const maxHadir = computed(() =>
    Math.max(1, ...props.topActiveUsers.map((u) => Number(u.hadir_count) || 0))
);
const hadirWidth = (u) => `${Math.round(((Number(u.hadir_count) || 0) / maxHadir.value) * 100)}%`;

const initials = (name) =>
    (name || '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join('');

/* hitung naik */
const shown = reactive({
    total_pengurus: 0,
    total_meetings: 0,
    done_tasks: 0,
    pending_proker: 0,
});

const animateTo = (key, to, duration = 1000) => {
    const start = performance.now();
    const step = (now) => {
        const p = Math.min((now - start) / duration, 1);
        shown[key] = Math.round(Number(to) * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};

const runCounters = () => {
    Object.keys(shown).forEach((k) => animateTo(k, props.stats[k] || 0));
};

onMounted(runCounters);
watch(() => props.stats, runCounters, { deep: true });
</script>

<template>
    <Head title="Dashboard Wakahim" />

    <DashboardLayout>
        <div class="wk">
            <!-- banner -->
            <section class="wk-banner">
                <div class="wk-shape"></div>
                <div class="wk-banner-text">
                    <h1>Dashboard Wakil Ketua Himpunan</h1>
                    <p>
                        Monitoring keaktifan pengurus, kedisiplinan rapat, dan cadangan approval program
                        kerja.
                    </p>
                </div>
                <div class="wk-banner-actions">
                    <Link :href="route('wakahim.approvals.index')" class="wk-btn wk-btn-light">
                        Approval proker
                        <span class="wk-pill" :class="{ 'is-alert': stats.pending_proker > 0 }">
                            {{ stats.pending_proker }}
                        </span>
                    </Link>
                    <Link :href="route('wakahim.evaluations.index')" class="wk-btn wk-btn-solid">
                        Rekap evaluasi pengurus
                    </Link>
                </div>
            </section>

            <!-- statistik -->
            <section class="wk-stats">
                <article class="wk-stat" style="--i: 0">
                    <div class="wk-stat-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="9" cy="8" r="3.5" />
                            <path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5" />
                            <path d="M16 4.8a3.5 3.5 0 0 1 0 6.4" />
                            <path d="M18 14.8c2 .6 3.2 2.3 3.5 5.2" />
                        </svg>
                    </div>
                    <p class="wk-stat-label">Total pengurus</p>
                    <p class="wk-stat-value">{{ shown.total_pengurus }}</p>
                    <p class="wk-stat-note">Pengurus aktif periode ini</p>
                </article>

                <article class="wk-stat" style="--i: 1">
                    <div class="wk-stat-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3.5" y="5" width="17" height="15" rx="3" />
                            <path d="M8 3v4M16 3v4M3.5 10h17" />
                            <path d="m9 15 2 2 4-4" />
                        </svg>
                    </div>
                    <p class="wk-stat-label">Rapat terlaksana</p>
                    <p class="wk-stat-value">{{ shown.total_meetings }}</p>
                    <p class="wk-stat-note">Total catatan alfa: {{ stats.total_alfa }}</p>
                </article>

                <article class="wk-stat" style="--i: 2">
                    <div class="wk-stat-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="8.5" />
                            <path d="m8.5 12.3 2.4 2.4 4.6-5" />
                        </svg>
                    </div>
                    <p class="wk-stat-label">Penyelesaian tugas</p>
                    <p class="wk-stat-value">
                        {{ shown.done_tasks }}<span class="wk-stat-total"> / {{ stats.total_tasks }}</span>
                    </p>
                    <div class="wk-progress" aria-hidden="true">
                        <span :style="{ width: taskPercent + '%' }"></span>
                    </div>
                    <p class="wk-stat-note">{{ taskPercent }}% tugas proker divisi selesai</p>
                </article>

                <article class="wk-stat" :class="{ 'is-alert': stats.pending_proker > 0 }" style="--i: 3">
                    <div class="wk-stat-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M7 3.5h10v4.2a5 5 0 0 1-2 4l-1 .8 1 .8a5 5 0 0 1 2 4v3.2H7v-3.2a5 5 0 0 1 2-4l1-.8-1-.8a5 5 0 0 1-2-4Z" />
                        </svg>
                    </div>
                    <p class="wk-stat-label">Antrean approval</p>
                    <p class="wk-stat-value">{{ shown.pending_proker }}</p>
                    <p class="wk-stat-note">Proker menunggu peninjauan</p>
                </article>
            </section>

            <!-- tabel -->
            <section class="wk-card">
                <div class="wk-card-head">
                    <div>
                        <h2>Ringkasan kehadiran rapat pengurus</h2>
                        <p>{{ filteredUsers.length }} pengurus ditampilkan</p>
                    </div>
                    <div class="wk-head-right">
                        <div class="wk-search">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" />
                            </svg>
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama, NIM, divisi"
                                aria-label="Cari pengurus"
                            />
                        </div>
                        <Link :href="route('wakahim.evaluations.index')" class="wk-link">
                            Lihat evaluasi lengkap
                        </Link>
                    </div>
                </div>

                <div class="wk-table-wrap">
                    <table class="wk-table">
                        <thead>
                            <tr>
                                <th>Nama pengurus</th>
                                <th>Divisi dan role</th>
                                <th>Hadir rapat</th>
                                <th class="wk-center">Alfa</th>
                            </tr>
                        </thead>
                        <TransitionGroup name="wk-row" tag="tbody">
                            <tr v-for="(u, i) in filteredUsers" :key="u.id" :style="{ '--i': i }">
                                <td>
                                    <div class="wk-person">
                                        <div class="wk-avatar">{{ initials(u.name) }}</div>
                                        <div>
                                            <p class="wk-person-name">{{ u.name }}</p>
                                            <p class="wk-person-nim">{{ u.nim }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="wk-division">{{ u.division?.name || '-' }}</span>
                                    <span class="wk-role">{{ u.role }}</span>
                                </td>
                                <td>
                                    <div class="wk-hadir">
                                        <span class="wk-badge wk-badge-ok">{{ u.hadir_count }}x</span>
                                        <div class="wk-bar" aria-hidden="true">
                                            <span :style="{ width: hadirWidth(u) }"></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="wk-center">
                                    <span
                                        class="wk-badge"
                                        :class="u.alfa_count > 0 ? 'wk-badge-bad' : 'wk-badge-mute'"
                                    >
                                        {{ u.alfa_count }}x
                                    </span>
                                </td>
                            </tr>
                        </TransitionGroup>
                    </table>
                </div>

                <div v-if="!filteredUsers.length" class="wk-empty">
                    <div class="wk-empty-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3.5" y="5" width="17" height="15" rx="3" />
                            <path d="M8 3v4M16 3v4M3.5 10h17" />
                        </svg>
                    </div>
                    <p v-if="search">Tidak ada pengurus yang cocok dengan "{{ search }}".</p>
                    <p v-else>Belum ada data kehadiran pengurus.</p>
                    <button v-if="search" type="button" class="wk-reset" @click="search = ''">
                        Reset pencarian
                    </button>
                </div>
            </section>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.wk {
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
    gap: 22px;
}

/* banner */
.wk-banner {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    flex-wrap: wrap;
    padding: 34px 36px;
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-950), var(--wine-800));
    animation: wkIn 0.6s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.wk-shape {
    position: absolute;
    right: -70px;
    top: -90px;
    width: 300px;
    height: 300px;
    border-radius: 38% 62% 55% 45%;
    background: rgba(255, 255, 255, 0.07);
    animation: wkMorph 14s ease-in-out infinite;
}
.wk-banner-text,
.wk-banner-actions {
    position: relative;
    z-index: 1;
}
.wk-banner-text {
    max-width: 560px;
}
.wk-banner h1 {
    margin: 0 0 8px;
    font-size: clamp(1.4rem, 3vw, 1.9rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.2;
}
.wk-banner p {
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.75);
}
.wk-banner-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.wk-btn {
    position: relative;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    border-radius: 12px;
    transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
}
.wk-btn::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, 0.4) 50%, transparent 70%);
    transform: translateX(-120%);
}
.wk-btn:hover {
    transform: translateY(-2px);
}
.wk-btn:hover::after {
    transform: translateX(120%);
    transition: transform 0.7s;
}
.wk-btn-light {
    color: #fff;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(6px);
}
.wk-btn-light:hover {
    background: rgba(255, 255, 255, 0.2);
}
.wk-btn-solid {
    color: var(--wine-800);
    background: #fff;
    box-shadow: 0 12px 24px -14px rgba(0, 0, 0, 0.6);
}
.wk-pill {
    min-width: 24px;
    padding: 2px 8px;
    font-size: 0.74rem;
    text-align: center;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 999px;
}
.wk-pill.is-alert {
    color: #fff;
    background: #e64980;
    animation: wkPulse 2s infinite;
}

/* statistik */
.wk-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}
.wk-stat {
    position: relative;
    padding: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 14px 34px -26px rgba(75, 6, 30, 0.45);
    transition: transform 0.3s, box-shadow 0.3s, border-color 0.3s;
    animation: wkIn 0.6s calc(var(--i) * 0.08s + 0.1s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.wk-stat:hover {
    transform: translateY(-5px);
    border-color: #e6c3d2;
    box-shadow: 0 24px 40px -26px rgba(75, 6, 30, 0.6);
}
.wk-stat-icon {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    margin-bottom: 16px;
    background: var(--wine-100);
    border-radius: 14px;
    transition: transform 0.3s, background 0.3s;
}
.wk-stat-icon svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: var(--wine-700);
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: stroke 0.3s;
}
.wk-stat:hover .wk-stat-icon {
    transform: rotate(-6deg) scale(1.06);
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
}
.wk-stat:hover .wk-stat-icon svg {
    stroke: #fff;
}
.wk-stat-label {
    margin: 0;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--muted);
}
.wk-stat-value {
    margin: 4px 0 6px;
    font-size: 2.1rem;
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: -0.02em;
    color: var(--wine-900);
    font-variant-numeric: tabular-nums;
}
.wk-stat-total {
    font-size: 1.15rem;
    font-weight: 700;
    color: #b9a3ae;
}
.wk-stat-note {
    margin: 0;
    font-size: 0.78rem;
    color: var(--muted);
}
.wk-stat.is-alert {
    border-color: #f0b6cc;
}
.wk-stat.is-alert .wk-stat-value {
    color: #c2255c;
}
.wk-progress {
    height: 6px;
    margin: 4px 0 10px;
    overflow: hidden;
    background: #f5e9ef;
    border-radius: 999px;
}
.wk-progress span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, var(--wine-700), #d6336c);
    transform-origin: left;
    animation: wkGrow 1.1s 0.4s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}

/* card tabel */
.wk-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 14px 34px -26px rgba(75, 6, 30, 0.45);
    animation: wkIn 0.6s 0.4s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.wk-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding: 22px 24px 8px;
}
.wk-card-head h2 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--wine-900);
}
.wk-card-head p {
    margin: 3px 0 0;
    font-size: 0.8rem;
    color: var(--muted);
}
.wk-head-right {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}
.wk-search {
    position: relative;
    width: min(260px, 100%);
}
.wk-search svg {
    position: absolute;
    left: 13px;
    top: 50%;
    width: 17px;
    height: 17px;
    transform: translateY(-50%);
    fill: none;
    stroke: var(--muted);
    stroke-width: 2;
    stroke-linecap: round;
}
.wk-search input {
    width: 100%;
    height: 40px;
    padding: 0 14px 0 38px;
    font: inherit;
    font-size: 0.85rem;
    background: var(--wine-50);
    border: 1.5px solid var(--line);
    border-radius: 999px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.wk-search input:focus {
    border-color: var(--wine-700);
    box-shadow: 0 0 0 4px rgba(121, 13, 53, 0.12);
}
.wk-link {
    position: relative;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--wine-700);
    text-decoration: none;
}
.wk-link::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: -3px;
    width: 100%;
    height: 2px;
    background: currentColor;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s;
}
.wk-link:hover::after {
    transform: scaleX(1);
}

.wk-table-wrap {
    overflow-x: auto;
    padding: 6px 12px 14px;
}
.wk-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    text-align: left;
}
.wk-table th {
    padding: 12px 14px;
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--muted);
    border-bottom: 1px solid var(--line);
    white-space: nowrap;
}
.wk-table td {
    padding: 14px;
    font-size: 0.88rem;
    border-bottom: 1px solid #f6eaf0;
    vertical-align: middle;
    transition: background 0.2s;
}
.wk-table tbody tr {
    animation: wkIn 0.5s calc(var(--i) * 0.05s + 0.5s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.wk-table tbody tr:hover td {
    background: var(--wine-50);
}
.wk-table tbody tr:last-child td {
    border-bottom: 0;
}
.wk-center {
    text-align: center !important;
}

.wk-person {
    display: flex;
    align-items: center;
    gap: 12px;
}
.wk-avatar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    font-size: 0.8rem;
    font-weight: 800;
    color: var(--wine-700);
    background: linear-gradient(135deg, var(--wine-100), #fff);
    border: 1px solid var(--line);
    border-radius: 12px;
    transition: transform 0.3s, background 0.3s, color 0.3s;
}
tr:hover .wk-avatar {
    transform: rotate(-6deg) scale(1.06);
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
}
.wk-person-name {
    margin: 0;
    font-weight: 800;
    color: var(--wine-900);
}
.wk-person-nim {
    margin: 2px 0 0;
    font-size: 0.76rem;
    color: var(--muted);
}
.wk-division {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--ink);
}
.wk-role {
    margin-left: 8px;
    padding: 3px 10px;
    font-size: 0.7rem;
    font-weight: 700;
    color: var(--wine-700);
    background: var(--wine-100);
    border-radius: 999px;
}

.wk-hadir {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 170px;
}
.wk-bar {
    flex: 1;
    height: 6px;
    overflow: hidden;
    background: #f5e9ef;
    border-radius: 999px;
}
.wk-bar span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #2f9e6b, #51cf9a);
    transform-origin: left;
    animation: wkGrow 1s 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.wk-badge {
    display: inline-block;
    min-width: 42px;
    padding: 4px 11px;
    font-size: 0.78rem;
    font-weight: 800;
    text-align: center;
    border-radius: 999px;
}
.wk-badge-ok {
    color: #1f7a52;
    background: #dff5ea;
}
.wk-badge-bad {
    color: #c2255c;
    background: #fdecf2;
}
.wk-badge-mute {
    color: var(--muted);
    background: #f7eef2;
}

/* transisi baris */
.wk-row-enter-active,
.wk-row-leave-active {
    transition: opacity 0.3s;
}
.wk-row-enter-from,
.wk-row-leave-to {
    opacity: 0;
}

/* kosong */
.wk-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 34px 20px 44px;
    text-align: center;
    font-size: 0.9rem;
    color: var(--muted);
}
.wk-empty p {
    margin: 0;
}
.wk-empty-icon {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    background: var(--wine-100);
    border-radius: 18px;
}
.wk-empty-icon svg {
    width: 26px;
    height: 26px;
    fill: none;
    stroke: var(--wine-700);
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.wk-reset {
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
.wk-reset:hover {
    color: #fff;
    background: var(--wine-700);
}

.wk-btn:focus-visible,
.wk-link:focus-visible,
.wk-reset:focus-visible {
    outline: 3px solid rgba(155, 19, 70, 0.4);
    outline-offset: 3px;
}

@keyframes wkIn {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes wkGrow {
    from {
        transform: scaleX(0);
    }
    to {
        transform: scaleX(1);
    }
}
@keyframes wkMorph {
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
@keyframes wkPulse {
    0% {
        box-shadow: 0 0 0 0 rgba(230, 73, 128, 0.6);
    }
    70%,
    100% {
        box-shadow: 0 0 0 9px rgba(230, 73, 128, 0);
    }
}

@media (max-width: 1100px) {
    .wk-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 560px) {
    .wk-stats {
        grid-template-columns: 1fr;
    }
    .wk-banner {
        padding: 26px 22px;
    }
    .wk-banner-actions,
    .wk-btn {
        width: 100%;
    }
    .wk-btn {
        justify-content: center;
    }
}

@media (prefers-reduced-motion: reduce) {
    .wk *,
    .wk *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>