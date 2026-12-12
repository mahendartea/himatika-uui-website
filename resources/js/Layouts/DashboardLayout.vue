<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ProfilePhotoModal from '@/Components/ProfilePhotoModal.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);

const menus = computed(() => {
    const role = user.value?.role;
    if (role === 'superadmin') {
        return [
            { label: 'Dashboard', route: 'superadmin.dashboard' },
            { label: 'Kelola Akun Pengurus', route: 'superadmin.users.index' },
            { label: 'Master Divisi', route: 'superadmin.divisions.index' },
        ];
    }
    if (role === 'kahim') {
        return [
            { label: 'Dashboard Eksekutif', route: 'kahim.dashboard' },
            { label: 'Approval Proker', route: 'kahim.approvals.index' },
            { label: 'Delegasi Tugas', route: 'kahim.tasks.index' },
            { label: 'Monitoring Pengurus', route: 'kahim.monitoring.index' },
            { label: 'Jadwal & Ajukan Rapat', route: 'kahim.meetings.index' },
            { label: 'Arsip Surat & Berkas', route: 'kahim.documents.index' },
            { label: 'CMS: Berita & Info', route: 'kahim.cms.posts.index' },
            { label: 'CMS: Events', route: 'kahim.cms.events.index' },
            { label: 'CMS: Galeri', route: 'kahim.cms.galleries.index' },
            { label: 'CMS: Kotak Saran', route: 'kahim.cms.suggestions.index' },
        ];
    }
    if (role === 'wakahim') {
        return [
            { label: 'Dashboard Internal', route: 'wakahim.dashboard' },
            { label: 'Backup ACC Proker', route: 'wakahim.approvals.index' },
            { label: 'Evaluasi Keaktifan', route: 'wakahim.evaluations.index' },
        ];
    }
    if (role === 'sekben') {
        return [
            { label: 'Dashboard Sekben', route: 'sekben.dashboard' },
            { label: 'Jadwal & Absensi Rapat', route: 'sekben.meetings.index' },
            { label: 'Arsip Surat & Berkas', route: 'sekben.documents.index' },
            { label: 'Arus Kas Himpunan', route: 'sekben.finances.index' },
            { label: 'Iuran Kas Pengurus', route: 'sekben.cash-dues.index' },
        ];
    }
    if (role === 'kadiv') {
        const slug = (user.value?.division?.slug || '').toLowerCase();
        const base = [
            { label: 'Dashboard Divisi', route: 'kadiv.dashboard' },
            { label: 'Program Kerja Divisi', route: 'kadiv.programs.index' },
        ];
        if (user.value?.is_kominfo || slug === 'kominfo') {
            base.push(
                { label: 'CMS: Berita & Info', route: 'kadiv.cms.posts.index' },
                { label: 'CMS: Events', route: 'kadiv.cms.events.index' },
                { label: 'CMS: Galeri', route: 'kadiv.cms.galleries.index' },
                { label: 'CMS: Kotak Saran', route: 'kadiv.cms.suggestions.index' },
            );
        }
        if (slug === 'ristek') {
            base.push({ label: 'Bank Karya & Repo', route: 'kadiv.ristek.projects.index' });
        }
        if (slug === 'psdm') {
            base.push({ label: 'Monitoring Keaktifan', route: 'kadiv.psdm.monitoring.index' });
        }
        if (slug === 'humas') {
            base.push({ label: 'Mitra & Relasi Eksternal', route: 'kadiv.humas.partners.index' });
        }
        if (slug.includes('minbak') || slug.includes('minat')) {
            base.push({ label: 'Bank Bakat & Delegasi', route: 'kadiv.minbak.talents.index' });
        }
        return base;
    }
    return [{ label: 'Dashboard Anggota', route: 'anggota.dashboard' }];
});

/* menu aktif: halaman turunan (create, edit, dll.) ikut menyalakan menu index */
const isActive = (name) => {
    if (route().current(name)) return true;
    if (name.endsWith('.index')) return route().current(name.replace(/\.index$/, '.*'));
    return false;
};

const currentMenu = computed(() => menus.value.find((m) => isActive(m.route)));

const initials = computed(() =>
    (user.value?.name || '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join('')
);

/* foto profil */
const photoOpen = ref(false);

/* drawer HP */
const open = ref(false);
const toggle = () => (open.value = !open.value);
const close = () => (open.value = false);

const onKey = (e) => {
    if (e.key === 'Escape') close();
};
let removeListener;
onMounted(() => {
    window.addEventListener('keydown', onKey);
    removeListener = router.on('navigate', close);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    if (removeListener) removeListener();
    document.body.style.overflow = '';
});
watch(open, (v) => {
    document.body.style.overflow = v ? 'hidden' : '';
});

/* toast flash */
const toast = ref(null);
let toastTimer;
const showToast = (type, text) => {
    clearTimeout(toastTimer);
    toast.value = { type, text, id: Date.now() };
    toastTimer = setTimeout(() => (toast.value = null), 4500);
};
watch(
    flash,
    (f) => {
        if (f?.success) showToast('success', f.success);
        else if (f?.error) showToast('error', f.error);
    },
    { immediate: true }
);
onBeforeUnmount(() => clearTimeout(toastTimer));
</script>

<template>
    <div class="dl">
        <!-- overlay HP -->
        <Transition name="dl-fade">
            <div v-if="open" class="dl-overlay" @click="close"></div>
        </Transition>

        <!-- sidebar -->
        <aside class="dl-side" :class="{ 'is-open': open }" aria-label="Menu utama">
            <div class="dl-side-top">
                <Link :href="route('welcome')" class="dl-brand">
                    <div class="dl-brand-logo">
                        <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" />
                    </div>
                    <div class="dl-brand-text">
                        <span class="dl-brand-name">HIMATIKA</span>
                        <p class="dl-brand-role">
                            <span class="dl-role-dot" aria-hidden="true"></span>
                            Panel {{ user?.role }}
                        </p>
                    </div>
                </Link>
                <button type="button" class="dl-close" aria-label="Tutup menu" @click="close">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <nav class="dl-nav">
                <Link
                    v-for="(item, i) in menus"
                    :key="item.route"
                    :href="route(item.route)"
                    class="dl-link"
                    :class="{ 'is-active': isActive(item.route) }"
                    :style="{ '--i': i }"
                    :aria-current="isActive(item.route) ? 'page' : undefined"
                >
                    <span class="dl-dot"></span>
                    <span class="dl-link-text">{{ item.label }}</span>
                </Link>
            </nav>

            <div class="dl-user">
                <div class="dl-user-card">
                    <button
                        type="button"
                        class="dl-avatar dl-avatar-btn"
                        title="Ganti foto profil"
                        aria-label="Ganti foto profil"
                        @click="photoOpen = true"
                    >
                        <img v-if="user?.photo_url" :src="user.photo_url" alt="" />
                        <span v-else>{{ initials }}</span>
                        <i class="dl-cam" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <path d="M4 8h3l2-3h6l2 3h3v11H4z" />
                                <circle cx="12" cy="13" r="3.5" />
                            </svg>
                        </i>
                    </button>
                    <div class="dl-user-info">
                        <p class="dl-user-name">{{ user?.name }}</p>
                        <p class="dl-user-meta">NIM {{ user?.nim }}</p>
                        <p v-if="user?.division" class="dl-user-div">{{ user.division.name }}</p>
                    </div>
                </div>
                <Link :href="route('logout')" method="post" as="button" class="dl-logout">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3" />
                        <path d="M16 8l4 4-4 4M20 12H9" />
                    </svg>
                    Keluar
                </Link>
            </div>
        </aside>

        <!-- konten -->
        <div class="dl-body">
            <header class="dl-top">
                <button
                    type="button"
                    class="dl-burger"
                    aria-label="Buka menu"
                    :aria-expanded="open"
                    @click="toggle"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h10" />
                    </svg>
                </button>
                <div class="dl-top-title">
                    <p class="dl-top-role">Panel {{ user?.role }}</p>
                    <h1>{{ currentMenu?.label || 'Dashboard' }}</h1>
                </div>
                <div class="dl-top-user">
                    <span>{{ user?.name }}</span>
                    <button
                        type="button"
                        class="dl-avatar dl-avatar-sm dl-avatar-btn"
                        title="Ganti foto profil"
                        aria-label="Ganti foto profil"
                        @click="photoOpen = true"
                    >
                        <img v-if="user?.photo_url" :src="user.photo_url" alt="" />
                        <span v-else>{{ initials }}</span>
                    </button>
                </div>
            </header>

            <main class="dl-main">
                <slot />
            </main>
        </div>

        <!-- modal foto profil -->
        <ProfilePhotoModal :open="photoOpen" :user="user" @close="photoOpen = false" />

        <!-- modal konfirmasi global -->
        <ConfirmModal />

        <!-- toast -->
        <Transition name="dl-toast">
            <div
                v-if="toast"
                :key="toast.id"
                class="dl-toast"
                :class="toast.type === 'error' ? 'is-error' : 'is-success'"
                role="status"
            >
                <div class="dl-toast-icon">
                    <svg v-if="toast.type === 'success'" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m5 12.5 4.5 4.5L19 7.5" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 7v6M12 17h.01" />
                    </svg>
                </div>
                <p>{{ toast.text }}</p>
                <button type="button" aria-label="Tutup notifikasi" @click="toast = null">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18" />
                    </svg>
                </button>
                <span class="dl-toast-bar"></span>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.dl {
    --wine-950: #290210;
    --wine-900: #42051b;
    --wine-800: #5b0928;
    --wine-700: #790d35;
    --wine-600: #9b1346;
    --wine-100: #f7dde8;
    --wine-50: #fffafd;
    --side-w: 272px;
    min-height: 100vh;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    background: #fbf3f6;
    color: #2a1520;
}

/* sidebar */
.dl-side {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 60;
    width: var(--side-w);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(175deg, var(--wine-900) 0%, #360316 55%, var(--wine-950) 100%);
    border-right: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 14px 0 38px -26px rgba(24, 1, 9, 0.75);
    transition: transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.dl-side::before {
    content: '';
    position: absolute;
    left: -90px;
    bottom: -110px;
    width: 280px;
    height: 280px;
    border-radius: 38% 62% 55% 45%;
    background: rgba(255, 255, 255, 0.04);
    animation: dlMorph 16s ease-in-out infinite;
    pointer-events: none;
}
.dl-side-top {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 20px 18px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.09);
}
.dl-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    text-decoration: none;
}
.dl-brand-logo {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    padding: 6px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.09);
    border: 1px solid rgba(255, 255, 255, 0.14);
}
.dl-brand-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.dl-brand-text {
    min-width: 0;
}
.dl-brand-name {
    display: block;
    font-size: 1.12rem;
    font-weight: 900;
    letter-spacing: 0.08em;
    line-height: 1.15;
    color: #fff;
}
.dl-brand-role {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 4px 0 0;
    font-size: 0.74rem;
    font-weight: 600;
    text-transform: capitalize;
    color: #f4b6cd;
}
.dl-role-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #34d399;
    box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.2);
}
.dl-close {
    display: none;
    place-items: center;
    flex-shrink: 0;
    width: 34px;
    height: 34px;
    color: #fff;
    background: rgba(255, 255, 255, 0.09);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 10px;
    cursor: pointer;
}
.dl-close svg,
.dl-burger svg {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
}

.dl-nav {
    position: relative;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 16px 14px 20px;
    overflow-y: auto;
    overscroll-behavior: contain;
    scroll-behavior: smooth;
    scrollbar-width: none;
    -ms-overflow-style: none;
}
.dl-nav::-webkit-scrollbar {
    display: none;
}

.dl-link {
    position: relative;
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 14px;
    font-size: 0.85rem;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.76);
    text-decoration: none;
    border-radius: 12px;
    transition: background 0.2s, color 0.2s, transform 0.25s, box-shadow 0.25s;
    animation: dlSlide 0.5s calc(var(--i) * 0.05s + 0.08s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.dl-link:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.09);
    transform: translateX(4px);
}
.dl-link.is-active {
    color: var(--wine-900);
    font-weight: 700;
    background: #fff;
    box-shadow: 0 12px 24px -14px rgba(14, 1, 6, 0.75);
}
.dl-link.is-active:hover {
    transform: none;
}
.dl-dot {
    flex-shrink: 0;
    width: 6px;
    height: 6px;
    background: rgba(244, 182, 205, 0.45);
    border-radius: 999px;
    transition: all 0.22s;
}
.dl-link:hover .dl-dot {
    background: #fff;
    transform: scale(1.25);
}
.dl-link.is-active .dl-dot {
    width: 4px;
    height: 16px;
    background: var(--wine-700);
    transform: none;
}
.dl-link-text {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.dl-user {
    position: relative;
    padding: 14px 16px 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.09);
    background: rgba(16, 1, 6, 0.26);
}
.dl-user-card {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px 11px;
    margin-bottom: 10px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.09);
}
.dl-avatar {
    position: relative;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    padding: 0;
    overflow: hidden;
    font: inherit;
    font-size: 0.85rem;
    font-weight: 800;
    color: var(--wine-800);
    background: linear-gradient(135deg, #fff, var(--wine-100));
    border: 0;
    border-radius: 12px;
}
.dl-avatar-sm {
    width: 38px;
    height: 38px;
    font-size: 0.78rem;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
    border-radius: 12px;
}
.dl-avatar-btn {
    cursor: pointer;
}
.dl-avatar img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.dl-cam {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    color: #fff;
    background: rgba(48, 3, 19, 0.6);
    opacity: 0;
    transition: opacity 0.2s;
}
.dl-cam svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linejoin: round;
}
.dl-avatar-btn:hover .dl-cam,
.dl-avatar-btn:focus-visible .dl-cam {
    opacity: 1;
}
.dl-avatar-btn:focus-visible {
    outline: 3px solid rgba(244, 182, 205, 0.7);
    outline-offset: 2px;
}
.dl-user-info {
    min-width: 0;
}
.dl-user-name {
    margin: 0;
    font-size: 0.85rem;
    font-weight: 700;
    color: #fff;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.dl-user-meta {
    margin: 2px 0 0;
    font-size: 0.72rem;
    color: rgba(255, 255, 255, 0.62);
}
.dl-user-div {
    margin: 2px 0 0;
    font-size: 0.72rem;
    font-weight: 600;
    color: #f4b6cd;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.dl-logout {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 10px;
    font: inherit;
    font-size: 0.8rem;
    font-weight: 700;
    color: rgba(255, 255, 255, 0.9);
    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 11px;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s, transform 0.2s;
}
.dl-logout svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dl-logout:hover {
    color: #fff;
    background: #c2255c;
    border-color: #c2255c;
    transform: translateY(-1px);
}
.dl-link:focus-visible,
.dl-logout:focus-visible,
.dl-close:focus-visible,
.dl-burger:focus-visible {
    outline: 3px solid rgba(244, 182, 205, 0.7);
    outline-offset: 2px;
}

.dl-body {
    min-width: 0;
    margin-left: var(--side-w);
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}
.dl-top {
    position: sticky;
    top: 0;
    z-index: 40;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 32px;
    background: rgba(251, 243, 246, 0.88);
    border-bottom: 1px solid #efdde5;
    backdrop-filter: blur(10px);
}
.dl-burger {
    display: none;
    place-items: center;
    flex-shrink: 0;
    width: 42px;
    height: 42px;
    color: var(--wine-800);
    background: #fff;
    border: 1px solid #efdde5;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}
.dl-burger:hover {
    color: #fff;
    background: var(--wine-800);
}
.dl-top-title {
    min-width: 0;
    flex: 1;
}
.dl-top-role {
    margin: 0;
    font-size: 0.74rem;
    font-weight: 600;
    text-transform: capitalize;
    color: #7d6571;
}
.dl-top-title h1 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--wine-900);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.dl-top-user {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.84rem;
    font-weight: 700;
    color: var(--wine-900);
}
.dl-top-user span {
    max-width: 160px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.dl-main {
    flex: 1;
    min-width: 0;
    padding: 28px 32px 48px;
}
.dl-main :deep(table) {
    max-width: 100%;
}

.dl-overlay {
    position: fixed;
    inset: 0;
    z-index: 50;
    background: rgba(30, 2, 12, 0.55);
    backdrop-filter: blur(3px);
}
.dl-fade-enter-active,
.dl-fade-leave-active {
    transition: opacity 0.3s;
}
.dl-fade-enter-from,
.dl-fade-leave-to {
    opacity: 0;
}

.dl-toast {
    position: fixed;
    top: 18px;
    right: 18px;
    z-index: 120;
    display: flex;
    align-items: center;
    gap: 12px;
    overflow: hidden;
    max-width: min(400px, calc(100vw - 36px));
    padding: 14px 14px 16px 16px;
    background: #fff;
    border: 1px solid #efdde5;
    border-radius: 16px;
    box-shadow: 0 24px 50px -20px rgba(75, 6, 30, 0.55);
}
.dl-toast p {
    flex: 1;
    margin: 0;
    font-size: 0.86rem;
    font-weight: 600;
    line-height: 1.5;
    color: #2a1520;
}
.dl-toast-icon {
    flex-shrink: 0;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 11px;
}
.dl-toast-icon svg,
.dl-toast button svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dl-toast button {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 30px;
    height: 30px;
    color: #7d6571;
    background: transparent;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
}
.dl-toast button:hover {
    background: #f7eef2;
}
.dl-toast.is-success .dl-toast-icon {
    color: #1f7a52;
    background: #dff5ea;
}
.dl-toast.is-error .dl-toast-icon {
    color: #c2255c;
    background: #fdecf2;
}
.dl-toast-bar {
    position: absolute;
    left: 0;
    bottom: 0;
    height: 3px;
    width: 100%;
    transform-origin: left;
    animation: dlBar 4.5s linear forwards;
}
.dl-toast.is-success .dl-toast-bar {
    background: #2f9e6b;
}
.dl-toast.is-error .dl-toast-bar {
    background: #c2255c;
}
.dl-toast-enter-active,
.dl-toast-leave-active {
    transition: opacity 0.3s, transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.dl-toast-enter-from,
.dl-toast-leave-to {
    opacity: 0;
    transform: translateX(30px);
}

@keyframes dlSlide {
    from {
        opacity: 0;
        transform: translateX(-14px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes dlMorph {
    0%,
    100% {
        border-radius: 38% 62% 55% 45%;
        transform: rotate(0);
    }
    50% {
        border-radius: 58% 42% 40% 60%;
        transform: rotate(14deg) translate(10px, -10px);
    }
}
@keyframes dlBar {
    to {
        transform: scaleX(0);
    }
}

@media (max-width: 1024px) {
    .dl-side {
        transform: translateX(-100%);
        width: min(300px, 86vw);
        box-shadow: 0 0 60px rgba(0, 0, 0, 0.4);
    }
    .dl-side.is-open {
        transform: none;
    }
    .dl-close,
    .dl-burger {
        display: grid;
    }
    .dl-body {
        margin-left: 0;
    }
    .dl-top {
        padding: 12px 18px;
    }
    .dl-main {
        padding: 20px 16px 40px;
    }
}
@media (max-width: 560px) {
    .dl-top-user span {
        display: none;
    }
    .dl-toast {
        top: 12px;
        right: 12px;
        left: 12px;
        max-width: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .dl *,
    .dl *::before {
        animation: none !important;
        transition: none !important;
    }
}
</style>