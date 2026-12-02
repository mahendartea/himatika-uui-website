<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import DashboardLayout from '@/Layouts/DashboardLayout.vue'

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            active_users: 0,
            inactive_users: 0,
            pending_password: 0,
            total_divisions: 0,
        }),
    },
    divisions: {
        type: Array,
        default: () => [],
    },
    recentUsers: {
        type: Array,
        default: () => [],
    },
})

const icons = {
    users: [
        'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2',
        'M22 21v-2a4 4 0 0 0-3-3.87',
        'M16 3.13a4 4 0 0 1 0 7.75',
        'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
    ],
    layers: ['m12 2 10 5-10 5L2 7l10-5z', 'm2 17 10 5 10-5', 'm2 12 10 5 10-5'],
    key: [
        'M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4',
    ],
    ban: ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z', 'm4.9 4.9 14.2 14.2'],
}

const cards = computed(() => [
    {
        label: 'Pengurus aktif',
        value: props.stats.active_users,
        note: 'Akun aktif terdaftar',
        tone: 'primary',
        icon: 'users',
    },
    {
        label: 'Total divisi',
        value: props.stats.total_divisions,
        note: 'Unit struktur organisasi',
        tone: 'dark',
        icon: 'layers',
    },
    {
        label: 'Belum ganti sandi',
        value: props.stats.pending_password,
        note: 'Masih memakai sandi baku',
        tone: 'warn',
        icon: 'key',
    },
    {
        label: 'Akun nonaktif',
        value: props.stats.inactive_users,
        note: 'Alumni atau demisioner',
        tone: 'danger',
        icon: 'ban',
    },
])

const shown = ref([0, 0, 0, 0])
const ready = ref(false)

const maxMembers = computed(() =>
    Math.max(1, ...props.divisions.map((d) => Number(d.active_members_count) || 0)),
)

const barWidth = (division) =>
    ready.value ? `${((Number(division.active_members_count) || 0) / maxMembers.value) * 100}%` : '0%'

const initial = (name) => (name ? String(name).trim().charAt(0).toUpperCase() : '?')

onMounted(() => {
    window.requestAnimationFrame(() => {
        ready.value = true
    })

    const targets = cards.value.map((c) => Number(c.value) || 0)
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches

    if (reduce) {
        shown.value = targets
        return
    }

    const start = performance.now()
    const duration = 1300

    const tick = (now) => {
        const t = Math.min(1, (now - start) / duration)
        const eased = 1 - Math.pow(1 - t, 4)
        shown.value = targets.map((v) => Math.round(v * eased))
        if (t < 1) window.requestAnimationFrame(tick)
    }

    window.requestAnimationFrame(tick)
})
</script>

<template>
    <Head title="Dashboard Super Admin | HIMATIKA UUI">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        >
    </Head>

    <DashboardLayout>
        <div class="sa">
            <!-- BANNER -->
            <section class="sa-banner" style="--i: 0">
                <div class="sa-banner-shape" aria-hidden="true"></div>

                <div class="sa-banner-text">
                    <h1>Control Center Super Admin</h1>
                    <p>
                        Ringkasan struktur divisi, status akun pengurus, dan keamanan akses sistem HIMATIKA.
                    </p>
                </div>

                <div class="sa-banner-actions">
                    <Link :href="route('superadmin.divisions.index')" class="sa-btn sa-btn-ghost">
                        Kelola divisi
                    </Link>
                    <Link :href="route('superadmin.users.index')" class="sa-btn sa-btn-light">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Kelola akun pengurus
                    </Link>
                </div>
            </section>

            <!-- PERINGATAN SANDI -->
            <section v-if="stats.pending_password > 0" class="sa-alert" style="--i: 1" role="status">
                <span class="sa-alert-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 9v4M12 17h.01" />
                        <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" />
                    </svg>
                </span>
                <p>
                    <strong>{{ stats.pending_password }} akun</strong> masih memakai sandi baku.
                    Minta pemilik akun menggantinya agar akses tetap aman.
                </p>
                <Link :href="route('superadmin.users.index')" class="sa-alert-link">Tinjau akun</Link>
            </section>

            <!-- STATISTIK -->
            <section class="sa-stats">
                <article
                    v-for="(card, index) in cards"
                    :key="card.label"
                    class="sa-stat"
                    :class="`tone-${card.tone}`"
                    :style="{ '--i': index + 2 }"
                >
                    <div class="sa-stat-icon">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path v-for="d in icons[card.icon]" :key="d" :d="d" />
                        </svg>
                    </div>

                    <div>
                        <p class="sa-stat-label">{{ card.label }}</p>
                        <strong class="sa-stat-value">{{ shown[index] }}</strong>
                        <p class="sa-stat-note">{{ card.note }}</p>
                    </div>
                </article>
            </section>

            <!-- DIVISI & AKUN TERBARU -->
            <section class="sa-grid">
                <article class="sa-card" style="--i: 6">
                    <header class="sa-card-head">
                        <h2>Sebaran pengurus per divisi</h2>
                    </header>

                    <ul v-if="divisions.length" class="sa-divisions">
                        <li v-for="(division, index) in divisions" :key="division.id" :style="{ '--n': index }">
                            <div class="sa-division-top">
                                <div>
                                    <strong>{{ division.name }}</strong>
                                    <small>/{{ division.slug }}</small>
                                </div>
                                <span class="sa-count">{{ division.active_members_count }} orang</span>
                            </div>
                            <div class="sa-bar" role="presentation">
                                <span :style="{ width: barWidth(division) }"></span>
                            </div>
                        </li>
                    </ul>

                    <p v-else class="sa-empty">Belum ada divisi.</p>
                </article>

                <article class="sa-card sa-card-wide" style="--i: 7">
                    <header class="sa-card-head">
                        <h2>Akun pengurus terakhir ditambahkan</h2>
                        <Link :href="route('superadmin.users.index')" class="sa-link">Lihat semua</Link>
                    </header>

                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th>Nama dan NIM</th>
                                    <th>Role dan divisi</th>
                                    <th>Status</th>
                                    <th class="right">Terdaftar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(u, index) in recentUsers" :key="u.id" :style="{ '--n': index }">
                                    <td>
                                        <div class="sa-person">
                                            <span class="sa-avatar">{{ initial(u.name) }}</span>
                                            <div>
                                                <strong>{{ u.name }}</strong>
                                                <small>{{ u.nim }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="sa-role">{{ u.role }}</span>
                                        <small class="sa-division-name">{{ u.division?.name || '-' }}</small>
                                    </td>
                                    <td>
                                        <span v-if="!u.is_active" class="sa-pill pill-danger">Nonaktif</span>
                                        <span v-else-if="u.must_change_pass" class="sa-pill pill-warn">Sandi baku</span>
                                        <span v-else class="sa-pill pill-ok">Aktif</span>
                                    </td>
                                    <td class="right sa-date">{{ $formatTanggal(u.created_at) }}</td>
                                </tr>

                                <tr v-if="recentUsers.length === 0">
                                    <td colspan="4" class="sa-empty-cell">
                                        Belum ada akun pengurus selain Super Admin.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.sa {
    --burgundy: #790d35;
    --burgundy-dark: #4b061e;
    --burgundy-light: #a72c5b;
    --pink: #f5dce7;
    --pink-soft: #e7a9c3;
    --text-dark: #321321;
    --muted: #7d6272;
    --line: #efdce5;
    --ease: cubic-bezier(.2, .8, .2, 1);

    display: flex;
    flex-direction: column;
    gap: 22px;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: var(--text-dark);
    -webkit-font-smoothing: antialiased;
}

.sa *,
.sa *::before,
.sa *::after { box-sizing: border-box; }

.sa :focus-visible {
    outline: 2px solid var(--burgundy-light);
    outline-offset: 3px;
}

/* Masuk bertahap */
.sa-banner,
.sa-alert,
.sa-stat,
.sa-card {
    animation: saUp .7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 80ms);
}

/* ---------- BANNER ---------- */

.sa-banner {
    position: relative;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    padding: 32px 34px;
    overflow: hidden;
    isolation: isolate;
    border-radius: 22px;
    color: white;
    background: linear-gradient(120deg, #360416, #790d35);
    box-shadow: 0 22px 50px rgba(75, 6, 30, .18);
}

.sa-banner-shape {
    position: absolute;
    inset: 0;
    z-index: -1;
    background: linear-gradient(135deg, rgba(167, 44, 91, .35), rgba(80, 7, 33, .1));
    clip-path: polygon(70% 0, 100% 0, 100% 100%, 45% 100%);
    animation: saDrift 12s ease-in-out infinite alternate;
}

.sa-banner-text { flex: 1 1 340px; }

.sa-banner h1 {
    margin: 0 0 8px;
    font-size: clamp(22px, 3vw, 30px);
    font-weight: 900;
    letter-spacing: -.03em;
}

.sa-banner p {
    max-width: 58ch;
    margin: 0;
    color: rgba(255, 255, 255, .76);
    font-size: 14px;
    line-height: 1.7;
}

.sa-banner-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.sa-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    padding: 11px 20px;
    overflow: hidden;
    border: 1px solid transparent;
    border-radius: 11px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: transform .3s var(--ease), box-shadow .3s, background .3s, border-color .3s;
}

.sa-btn::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 30%, rgba(255, 255, 255, .3) 50%, transparent 70%);
    transform: translateX(-120%);
    transition: transform .7s var(--ease);
}

.sa-btn:hover::before { transform: translateX(120%); }
.sa-btn:hover { transform: translateY(-2px); }

.sa-btn-ghost {
    color: white;
    border-color: rgba(255, 255, 255, .35);
    background: rgba(255, 255, 255, .08);
}

.sa-btn-ghost:hover { border-color: rgba(255, 255, 255, .6); background: rgba(255, 255, 255, .16); }

.sa-btn-light {
    color: var(--burgundy-dark);
    background: var(--pink);
}

.sa-btn-light:hover { box-shadow: 0 12px 28px rgba(0, 0, 0, .25); }

.sa-btn:focus-visible { outline-color: var(--pink); }

/* ---------- PERINGATAN ---------- */

.sa-alert {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 18px;
    border: 1px solid #f3d9a8;
    border-radius: 14px;
    background: #fff8e8;
}

.sa-alert-icon {
    display: grid;
    place-items: center;
    flex: 0 0 34px;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    color: #92600a;
    background: #fdecc2;
    animation: saPulse 2.4s ease-in-out infinite;
}

.sa-alert p {
    flex: 1;
    margin: 0;
    color: #6b4a0b;
    font-size: 13px;
    line-height: 1.6;
}

.sa-alert-link {
    flex-shrink: 0;
    padding: 8px 16px;
    border: 1px solid #e8c77d;
    border-radius: 9px;
    color: #7a5208;
    text-decoration: none;
    font-size: 12px;
    font-weight: 700;
    transition: background .25s, color .25s;
}

.sa-alert-link:hover { color: white; background: #b57a0c; border-color: #b57a0c; }

/* ---------- STATISTIK ---------- */

.sa-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

.sa-stat {
    --tone: var(--burgundy);
    --tone-bg: #f9e8ef;

    display: flex;
    align-items: flex-start;
    gap: 16px;
    padding: 22px;
    border: 1px solid var(--line);
    border-radius: 18px;
    background: white;
    transition: transform .35s var(--ease), border-color .3s, box-shadow .3s;
}

.sa-stat:hover {
    transform: translateY(-4px);
    border-color: #e3bfd0;
    box-shadow: 0 18px 40px rgba(75, 6, 30, .09);
}

.tone-dark { --tone: #4b061e; --tone-bg: #f1e4ea; }
.tone-warn { --tone: #b06a00; --tone-bg: #fdf0d3; }
.tone-danger { --tone: #b3173f; --tone-bg: #fde4ea; }

.sa-stat-icon {
    display: grid;
    place-items: center;
    flex: 0 0 48px;
    width: 48px;
    height: 48px;
    border-radius: 14px;
    color: var(--tone);
    background: var(--tone-bg);
    transition: transform .5s var(--ease);
}

.sa-stat:hover .sa-stat-icon { transform: scale(1.1) rotate(-6deg); }

.sa-stat-label {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    font-weight: 600;
}

.sa-stat-value {
    display: block;
    margin: 4px 0 2px;
    color: var(--tone);
    font-size: 34px;
    font-weight: 900;
    line-height: 1.1;
    letter-spacing: -.03em;
    font-variant-numeric: tabular-nums;
}

.sa-stat-note {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
}

/* ---------- KARTU ---------- */

.sa-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
    gap: 20px;
}

.sa-card {
    min-width: 0;
    padding: 26px;
    border: 1px solid var(--line);
    border-radius: 20px;
    background: white;
}

.sa-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
}

.sa-card-head h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -.01em;
}

.sa-link {
    position: relative;
    color: var(--burgundy);
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

.sa-link::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: -2px;
    height: 1px;
    background: currentColor;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform .4s var(--ease);
}

.sa-link:hover::after { transform: scaleX(1); }

/* ---------- DIVISI ---------- */

.sa-divisions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.sa-divisions li {
    padding: 14px 16px;
    border: 1px solid #f3e3ea;
    border-radius: 14px;
    background: #fffafd;
    animation: saUp .6s var(--ease) both;
    animation-delay: calc(var(--n) * 70ms + 500ms);
    transition: border-color .3s, transform .3s var(--ease);
}

.sa-divisions li:hover { border-color: #dcaec3; transform: translateX(4px); }

.sa-division-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.sa-division-top strong { display: block; font-size: 14px; font-weight: 700; }

.sa-division-top small {
    display: block;
    margin-top: 2px;
    color: #a88b9b;
    font-size: 11px;
}

.sa-count {
    flex-shrink: 0;
    padding: 4px 12px;
    border-radius: 999px;
    color: var(--burgundy);
    background: #f9e8ef;
    font-size: 12px;
    font-weight: 700;
}

.sa-bar {
    height: 6px;
    margin-top: 12px;
    overflow: hidden;
    border-radius: 6px;
    background: #f3e3ea;
}

.sa-bar span {
    display: block;
    height: 100%;
    border-radius: 6px;
    background: linear-gradient(90deg, var(--burgundy-light), var(--burgundy));
    transition: width 1.2s var(--ease) .5s;
}

/* ---------- TABEL ---------- */

.sa-table-wrap { overflow-x: auto; }

.sa-table {
    width: 100%;
    min-width: 560px;
    border-collapse: collapse;
    text-align: left;
}

.sa-table th {
    padding: 0 12px 12px;
    border-bottom: 1px solid var(--line);
    color: var(--muted);
    font-size: 12px;
    font-weight: 700;
}

.sa-table th:first-child,
.sa-table td:first-child { padding-left: 0; }

.sa-table th:last-child,
.sa-table td:last-child { padding-right: 0; }

.sa-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #f6eaf0;
    font-size: 13px;
    vertical-align: middle;
}

.sa-table tbody tr {
    animation: saRow .5s var(--ease) both;
    animation-delay: calc(var(--n) * 60ms + 450ms);
    transition: background .25s;
}

.sa-table tbody tr:hover { background: #fdf5f9; }
.sa-table tbody tr:last-child td { border-bottom: 0; }

.right { text-align: right; }

.sa-person {
    display: flex;
    align-items: center;
    gap: 12px;
}

.sa-avatar {
    display: grid;
    place-items: center;
    flex: 0 0 38px;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    color: white;
    background: linear-gradient(145deg, #a72c5b, #4b061e);
    font-size: 14px;
    font-weight: 800;
}

.sa-person strong { display: block; font-size: 14px; font-weight: 700; }

.sa-person small,
.sa-division-name {
    display: block;
    margin-top: 2px;
    color: var(--muted);
    font-size: 12px;
}

.sa-role {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 7px;
    color: var(--burgundy-dark);
    background: #f1e4ea;
    font-size: 12px;
    font-weight: 700;
    text-transform: capitalize;
}

.sa-division-name { margin-top: 5px; }

.sa-pill {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}

.pill-ok { color: #17653f; background: #dff5e9; }
.pill-warn { color: #92600a; background: #fdecc2; }
.pill-danger { color: #a3123a; background: #fde1e8; }

.sa-date { color: var(--muted); font-size: 12px; white-space: nowrap; }

.sa-empty,
.sa-empty-cell {
    margin: 0;
    padding: 30px 12px;
    color: var(--muted);
    text-align: center;
    font-size: 13px;
}

/* ---------- ANIMASI ---------- */

@keyframes saUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes saRow {
    from { opacity: 0; transform: translateX(-12px); }
    to { opacity: 1; transform: translateX(0); }
}

@keyframes saDrift {
    from { translate: 0 0; }
    to { translate: 18px -8px; }
}

@keyframes saPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

/* ---------- RESPONSIVE ---------- */

@media (max-width: 1100px) {
    .sa-stats { grid-template-columns: repeat(2, 1fr); }
    .sa-grid { grid-template-columns: 1fr; }
}

@media (max-width: 600px) {
    .sa-banner { padding: 24px 20px; }
    .sa-banner-actions { width: 100%; }
    .sa-btn { flex: 1 1 100%; justify-content: center; }
    .sa-stats { grid-template-columns: 1fr; }
    .sa-card { padding: 20px 16px; }
    .sa-alert { flex-wrap: wrap; }
    .sa-alert-link { width: 100%; text-align: center; }
}

@media (prefers-reduced-motion: reduce) {
    .sa *,
    .sa *::before,
    .sa *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        animation-delay: 0ms !important;
        transition-duration: .01ms !important;
        transition-delay: 0ms !important;
    }
}
</style>