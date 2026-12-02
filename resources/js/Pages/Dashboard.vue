<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const page = usePage()
const user = computed(() => page.props.auth?.user ?? {})

const greeting = computed(() => {
    const hour = new Date().getHours()
    if (hour < 11) return 'Selamat pagi'
    if (hour < 15) return 'Selamat siang'
    if (hour < 19) return 'Selamat sore'
    return 'Selamat malam'
})

const firstName = computed(() => (user.value.name ? String(user.value.name).trim().split(' ')[0] : ''))
const initial = computed(() => (user.value.name ? String(user.value.name).trim().charAt(0).toUpperCase() : '?'))

const roleDashboard = computed(() => {
    const name = user.value.role ? `${user.value.role}.dashboard` : null
    return name && route().has(name) ? route(name) : null
})

const details = computed(() =>
    [
        { label: 'Nama', value: user.value.name },
        { label: 'NIM', value: user.value.nim },
        { label: 'Role', value: user.value.role, capitalize: true },
        { label: 'Divisi', value: user.value.division?.name },
        { label: 'Jabatan', value: user.value.jabatan_detail },
    ].filter((item) => item.value),
)
</script>

<template>
    <Head title="Dashboard | HIMATIKA UUI">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        >
    </Head>

    <AuthenticatedLayout>
        <template #header>
            <h2 class="db-header-title">Dashboard</h2>
        </template>

        <div class="db">
            <div class="db-container">
                <!-- BANNER -->
                <section class="db-banner" style="--i: 0">
                    <div class="db-banner-shape" aria-hidden="true"></div>

                    <div class="db-banner-text">
                        <h1>{{ greeting }}<template v-if="firstName">, {{ firstName }}</template></h1>
                        <p>Anda berhasil masuk ke sistem HIMATIKA UUI.</p>
                    </div>

                    <div class="db-banner-actions">
                        <Link v-if="roleDashboard" :href="roleDashboard" class="db-btn db-btn-light">
                            Buka dashboard {{ user.role }}
                        </Link>
                        <Link :href="route('welcome')" class="db-btn db-btn-ghost">Lihat website</Link>
                    </div>
                </section>

                <!-- PERINGATAN SANDI -->
                <section v-if="user.must_change_pass" class="db-alert" style="--i: 1" role="status">
                    <span class="db-alert-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 9v4M12 17h.01" />
                            <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" />
                        </svg>
                    </span>
                    <p>
                        Akunmu masih memakai sandi baku. Ganti password agar akses tetap aman.
                    </p>
                    <Link :href="route('profile.edit')" class="db-alert-link">Ganti password</Link>
                </section>

                <!-- INFO AKUN -->
                <section class="db-card" style="--i: 2">
                    <header class="db-card-head">
                        <span class="db-avatar">{{ initial }}</span>
                        <div>
                            <h2>Akun kamu</h2>
                            <p>Data yang terdaftar di sistem.</p>
                        </div>
                    </header>

                    <dl v-if="details.length" class="db-details">
                        <div
                            v-for="(item, index) in details"
                            :key="item.label"
                            class="db-detail"
                            :style="{ '--n': index }"
                        >
                            <dt>{{ item.label }}</dt>
                            <dd :class="{ capitalize: item.capitalize }">{{ item.value }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.db-header-title {
    margin: 0;
    color: #321321;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.02em;
}

.db {
    --burgundy: #790d35;
    --burgundy-dark: #4b061e;
    --burgundy-light: #a72c5b;
    --pink: #f5dce7;
    --text-dark: #321321;
    --muted: #7d6272;
    --line: #efdce5;
    --ease: cubic-bezier(.2, .8, .2, 1);

    padding: 40px 16px 60px;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: var(--text-dark);
    -webkit-font-smoothing: antialiased;
}

.db *,
.db *::before,
.db *::after { box-sizing: border-box; }

.db :focus-visible {
    outline: 2px solid var(--burgundy-light);
    outline-offset: 3px;
}

.db-container {
    display: flex;
    flex-direction: column;
    gap: 20px;
    max-width: 1100px;
    margin: auto;
}

.db-banner,
.db-alert,
.db-card {
    animation: dbUp .7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 90ms);
}

/* ---------- BANNER ---------- */

.db-banner {
    position: relative;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    padding: 36px;
    overflow: hidden;
    isolation: isolate;
    border-radius: 22px;
    color: white;
    background: linear-gradient(120deg, #360416, #790d35);
    box-shadow: 0 22px 50px rgba(75, 6, 30, .18);
}

.db-banner-shape {
    position: absolute;
    inset: 0;
    z-index: -1;
    background: linear-gradient(135deg, rgba(167, 44, 91, .35), rgba(80, 7, 33, .1));
    clip-path: polygon(70% 0, 100% 0, 100% 100%, 45% 100%);
    animation: dbDrift 12s ease-in-out infinite alternate;
}

.db-banner-text { flex: 1 1 320px; }

.db-banner h1 {
    margin: 0 0 8px;
    font-size: clamp(24px, 3.4vw, 34px);
    font-weight: 900;
    letter-spacing: -.03em;
}

.db-banner p {
    margin: 0;
    color: rgba(255, 255, 255, .76);
    font-size: 15px;
    line-height: 1.7;
}

.db-banner-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.db-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    min-height: 46px;
    padding: 12px 22px;
    overflow: hidden;
    border: 1px solid transparent;
    border-radius: 11px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    text-transform: capitalize;
    transition: transform .3s var(--ease), box-shadow .3s, background .3s, border-color .3s;
}

.db-btn::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 30%, rgba(255, 255, 255, .3) 50%, transparent 70%);
    transform: translateX(-120%);
    transition: transform .7s var(--ease);
}

.db-btn:hover::before { transform: translateX(120%); }
.db-btn:hover { transform: translateY(-2px); }

.db-btn-light { color: var(--burgundy-dark); background: var(--pink); }
.db-btn-light:hover { box-shadow: 0 12px 28px rgba(0, 0, 0, .25); }

.db-btn-ghost {
    color: white;
    border-color: rgba(255, 255, 255, .35);
    background: rgba(255, 255, 255, .08);
}

.db-btn-ghost:hover { border-color: rgba(255, 255, 255, .6); background: rgba(255, 255, 255, .16); }

.db-btn:focus-visible { outline-color: var(--pink); }

/* ---------- PERINGATAN ---------- */

.db-alert {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 18px;
    border: 1px solid #f3d9a8;
    border-radius: 14px;
    background: #fff8e8;
}

.db-alert-icon {
    display: grid;
    place-items: center;
    flex: 0 0 34px;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    color: #92600a;
    background: #fdecc2;
    animation: dbPulse 2.4s ease-in-out infinite;
}

.db-alert p {
    flex: 1;
    margin: 0;
    color: #6b4a0b;
    font-size: 13px;
    line-height: 1.6;
}

.db-alert-link {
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

.db-alert-link:hover { color: white; background: #b57a0c; border-color: #b57a0c; }

/* ---------- KARTU AKUN ---------- */

.db-card {
    padding: 28px;
    border: 1px solid var(--line);
    border-radius: 20px;
    background: white;
}

.db-card-head {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 22px;
    padding-bottom: 20px;
    border-bottom: 1px solid #f6eaf0;
}

.db-avatar {
    display: grid;
    place-items: center;
    flex: 0 0 52px;
    width: 52px;
    height: 52px;
    border-radius: 50%;
    color: white;
    background: linear-gradient(145deg, #a72c5b, #4b061e);
    font-size: 20px;
    font-weight: 800;
}

.db-card-head h2 { margin: 0 0 3px; font-size: 18px; font-weight: 800; letter-spacing: -.02em; }
.db-card-head p { margin: 0; color: var(--muted); font-size: 13px; }

.db-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 14px;
    margin: 0;
}

.db-detail {
    padding: 16px 18px;
    border: 1px solid #f3e3ea;
    border-radius: 14px;
    background: #fffafd;
    animation: dbUp .6s var(--ease) both;
    animation-delay: calc(var(--n) * 70ms + 350ms);
    transition: border-color .3s, transform .3s var(--ease);
}

.db-detail:hover { border-color: #dcaec3; transform: translateY(-3px); }

.db-detail dt {
    margin: 0 0 5px;
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
}

.db-detail dd {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.db-detail dd.capitalize { text-transform: capitalize; }

/* ---------- ANIMASI ---------- */

@keyframes dbUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes dbDrift {
    from { translate: 0 0; }
    to { translate: 18px -8px; }
}

@keyframes dbPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

@media (max-width: 600px) {
    .db { padding: 24px 14px 50px; }
    .db-banner { padding: 26px 20px; }
    .db-banner-actions { width: 100%; }
    .db-btn { flex: 1 1 100%; justify-content: center; }
    .db-card { padding: 22px 16px; }
    .db-alert { flex-wrap: wrap; }
    .db-alert-link { width: 100%; text-align: center; }
}

@media (prefers-reduced-motion: reduce) {
    .db *,
    .db *::before,
    .db *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        animation-delay: 0ms !important;
        transition-duration: .01ms !important;
    }
}
</style>