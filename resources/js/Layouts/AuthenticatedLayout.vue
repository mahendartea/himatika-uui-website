<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ProfilePhotoModal from '@/Components/ProfilePhotoModal.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);

const initials = computed(() =>
    (user.value?.name || '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join('')
);

/* menu navigasi */
const links = [{ label: 'Dashboard', route: 'dashboard' }];
const isActive = (name) => route().current(name);

/* dropdown user (desktop) */
const menuOpen = ref(false);
const menuRoot = ref(null);

/* menu HP */
const mobileOpen = ref(false);

/* modal foto */
const photoOpen = ref(false);
const openPhoto = () => {
    menuOpen.value = false;
    mobileOpen.value = false;
    photoOpen.value = true;
};

/* scroll shadow */
const scrolled = ref(false);
const onScroll = () => (scrolled.value = window.scrollY > 8);

const onClickOutside = (e) => {
    if (menuRoot.value && !menuRoot.value.contains(e.target)) menuOpen.value = false;
};
const onKey = (e) => {
    if (e.key === 'Escape') {
        menuOpen.value = false;
        mobileOpen.value = false;
    }
};

let removeNav;
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('click', onClickOutside);
    window.addEventListener('keydown', onKey);
    removeNav = router.on('navigate', () => {
        menuOpen.value = false;
        mobileOpen.value = false;
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    document.removeEventListener('click', onClickOutside);
    window.removeEventListener('keydown', onKey);
    if (removeNav) removeNav();
    clearTimeout(toastTimer);
    document.body.style.overflow = '';
});

watch(mobileOpen, (v) => {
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
</script>

<template>
    <div class="al">
        <!-- overlay HP -->
        <Transition name="al-fade">
            <div v-if="mobileOpen" class="al-overlay" @click="mobileOpen = false"></div>
        </Transition>

        <nav class="al-nav" :class="{ 'is-scrolled': scrolled }" aria-label="Navigasi utama">
            <span class="al-blob" aria-hidden="true"></span>

            <div class="al-nav-inner">
                <!-- kiri -->
                <div class="al-left">
                    <Link :href="route('dashboard')" class="al-brand" aria-label="Ke dashboard">
                        <img src="/images/logo-uui.png" alt="Logo UUI" />
                        <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" />
                        <span>
                            <strong>HIMATIKA</strong>
                            <small>Informatika UUI</small>
                        </span>
                    </Link>

                    <div class="al-links">
                        <Link
                            v-for="(item, i) in links"
                            :key="item.route"
                            :href="route(item.route)"
                            class="al-link"
                            :class="{ 'is-active': isActive(item.route) }"
                            :style="{ '--i': i }"
                            :aria-current="isActive(item.route) ? 'page' : undefined"
                        >
                            {{ item.label }}
                        </Link>
                    </div>
                </div>

                <!-- kanan (desktop) -->
                <div ref="menuRoot" class="al-right">
                    <button
                        type="button"
                        class="al-user-btn"
                        :aria-expanded="menuOpen"
                        aria-haspopup="menu"
                        @click="menuOpen = !menuOpen"
                    >
                        <span class="al-avatar">
                            <img v-if="user.photo_url" :src="user.photo_url" alt="" />
                            <span v-else>{{ initials }}</span>
                        </span>
                        <span class="al-user-name">{{ user.name }}</span>
                        <svg class="al-chevron" :class="{ 'is-open': menuOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <Transition name="al-pop">
                        <div v-if="menuOpen" class="al-dropdown" role="menu">
                            <div class="al-dd-head">
                                <span class="al-avatar al-avatar-lg">
                                    <img v-if="user.photo_url" :src="user.photo_url" alt="" />
                                    <span v-else>{{ initials }}</span>
                                </span>
                                <div>
                                    <p class="al-dd-name">{{ user.name }}</p>
                                    <p v-if="user.nim" class="al-dd-meta">NIM {{ user.nim }}</p>
                                    <p v-if="user.division" class="al-dd-div">{{ user.division.name }}</p>
                                </div>
                            </div>

                            <button type="button" role="menuitem" class="al-dd-item" :style="{ '--i': 0 }" @click="openPhoto">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M4 8h3l2-3h6l2 3h3v11H4z" />
                                    <circle cx="12" cy="13" r="3.5" />
                                </svg>
                                Ganti foto profil
                            </button>
                            <Link :href="route('profile.edit')" role="menuitem" class="al-dd-item" :style="{ '--i': 1 }">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4" />
                                    <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6" />
                                </svg>
                                Profil
                            </Link>
                            <Link :href="route('logout')" method="post" as="button" role="menuitem" class="al-dd-item is-danger" :style="{ '--i': 2 }">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3" />
                                    <path d="M16 8l4 4-4 4M20 12H9" />
                                </svg>
                                Keluar
                            </Link>
                        </div>
                    </Transition>
                </div>

                <!-- hamburger -->
                <button
                    type="button"
                    class="al-burger"
                    :class="{ 'is-open': mobileOpen }"
                    :aria-expanded="mobileOpen"
                    aria-label="Buka menu"
                    @click="mobileOpen = !mobileOpen"
                >
                    <span></span><span></span><span></span>
                </button>
            </div>

            <!-- menu HP -->
            <Transition name="al-slide">
                <div v-if="mobileOpen" class="al-mobile">
                    <div class="al-m-links">
                        <Link
                            v-for="(item, i) in links"
                            :key="item.route"
                            :href="route(item.route)"
                            class="al-m-link"
                            :class="{ 'is-active': isActive(item.route) }"
                            :style="{ '--i': i }"
                        >
                            {{ item.label }}
                        </Link>
                    </div>

                    <div class="al-m-user">
                        <div class="al-m-row">
                            <span class="al-avatar al-avatar-lg">
                                <img v-if="user.photo_url" :src="user.photo_url" alt="" />
                                <span v-else>{{ initials }}</span>
                            </span>
                            <div class="al-m-info">
                                <p class="al-dd-name is-light">{{ user.name }}</p>
                                <p v-if="user.nim" class="al-dd-meta is-light">NIM {{ user.nim }}</p>
                            </div>
                        </div>

                        <button type="button" class="al-m-link" :style="{ '--i': 1 }" @click="openPhoto">Ganti foto profil</button>
                        <Link :href="route('profile.edit')" class="al-m-link" :style="{ '--i': 2 }">Profil</Link>
                        <Link :href="route('logout')" method="post" as="button" class="al-m-link is-danger" :style="{ '--i': 3 }">Keluar</Link>
                    </div>
                </div>
            </Transition>
        </nav>

        <!-- judul halaman -->
        <header v-if="$slots.header" class="al-header">
            <div class="al-header-inner">
                <span class="al-header-bar" aria-hidden="true"></span>
                <slot name="header" />
            </div>
        </header>

        <main class="al-main">
            <slot />
        </main>

        <!-- modal foto profil -->
        <ProfilePhotoModal :open="photoOpen" :user="user" @close="photoOpen = false" />

        <!-- toast -->
        <Transition name="al-toast">
            <div
                v-if="toast"
                :key="toast.id"
                class="al-toast"
                :class="toast.type === 'error' ? 'is-error' : 'is-success'"
                role="status"
            >
                <div class="al-toast-icon">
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
                <span class="al-toast-bar"></span>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.al {
    --wine-950: #300313;
    --wine-900: #4b061e;
    --wine-800: #5b0928;
    --wine-700: #790d35;
    --wine-600: #9b1346;
    --wine-100: #f7dde8;
    --ease: cubic-bezier(0.2, 0.8, 0.2, 1);
    min-height: 100vh;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    background: #fbf3f6;
    color: #2a1520;
}

/* navbar */
.al-nav {
    position: sticky;
    top: 0;
    z-index: 60;
    background: linear-gradient(110deg, var(--wine-950), var(--wine-900) 55%, var(--wine-800));
    transition: box-shadow 0.3s;
}
.al-nav.is-scrolled {
    box-shadow: 0 16px 36px -18px rgba(48, 3, 19, 0.7);
}
.al-nav::after {
    content: '';
    position: absolute;
    inset: auto 0 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(244, 182, 205, 0.5), transparent);
}
.al-blob {
    position: absolute;
    right: 8%;
    top: -90px;
    width: 220px;
    height: 220px;
    border-radius: 38% 62% 55% 45%;
    background: rgba(255, 255, 255, 0.05);
    animation: alMorph 16s ease-in-out infinite;
    pointer-events: none;
}
.al-nav-inner {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    max-width: 80rem;
    height: 68px;
    margin: 0 auto;
    padding: 0 20px;
}
.al-left {
    display: flex;
    align-items: center;
    gap: 32px;
    min-width: 0;
}
.al-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
    text-decoration: none;
}
.al-brand img {
    width: 38px;
    height: 38px;
    object-fit: contain;
    transition: transform 0.5s var(--ease);
}
.al-brand:hover img:first-child {
    transform: rotate(-8deg) scale(1.08);
}
.al-brand:hover img:nth-child(2) {
    transform: rotate(8deg) scale(1.08);
}
.al-brand span {
    display: flex;
    flex-direction: column;
    line-height: 1.15;
    margin-left: 2px;
}
.al-brand strong {
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: 0.08em;
}
.al-brand small {
    font-size: 0.68rem;
    color: rgba(255, 255, 255, 0.6);
}

.al-links {
    display: flex;
    gap: 4px;
}
.al-link {
    position: relative;
    padding: 9px 16px;
    font-size: 0.86rem;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.75);
    text-decoration: none;
    border-radius: 10px;
    transition: color 0.2s, background 0.2s;
    animation: alSlide 0.5s calc(var(--i) * 0.06s + 0.1s) var(--ease) both;
}
.al-link::after {
    content: '';
    position: absolute;
    left: 16px;
    right: 16px;
    bottom: 5px;
    height: 2px;
    border-radius: 2px;
    background: #f4b6cd;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s var(--ease);
}
.al-link:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.08);
}
.al-link:hover::after {
    transform: scaleX(1);
}
.al-link.is-active {
    color: var(--wine-800);
    background: #fff;
    box-shadow: 0 12px 22px -14px rgba(0, 0, 0, 0.7);
}
.al-link.is-active::after {
    display: none;
}

/* user (desktop) */
.al-right {
    position: relative;
}
.al-user-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 12px 6px 6px;
    font: inherit;
    font-size: 0.86rem;
    font-weight: 700;
    color: #fff;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 14px;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
}
.al-user-btn:hover {
    background: rgba(255, 255, 255, 0.13);
    border-color: rgba(255, 255, 255, 0.28);
}
.al-user-name {
    max-width: 160px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.al-chevron {
    width: 16px;
    height: 16px;
    transition: transform 0.3s var(--ease);
}
.al-chevron.is-open {
    transform: rotate(180deg);
}

.al-avatar {
    position: relative;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    overflow: hidden;
    font-size: 0.74rem;
    font-weight: 800;
    color: var(--wine-800);
    background: linear-gradient(135deg, #fff, var(--wine-100));
    border-radius: 11px;
}
.al-avatar-lg {
    width: 46px;
    height: 46px;
    font-size: 0.9rem;
    border-radius: 14px;
}
.al-avatar img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* dropdown */
.al-dropdown {
    position: absolute;
    right: 0;
    top: calc(100% + 10px);
    width: 270px;
    overflow: hidden;
    padding-bottom: 6px;
    background: #fff;
    border: 1px solid #efdde5;
    border-radius: 18px;
    box-shadow: 0 26px 54px -20px rgba(75, 6, 30, 0.6);
    transform-origin: top right;
}
.al-dd-head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    margin-bottom: 6px;
    background: linear-gradient(135deg, #fdf0f5, #f9e3ec);
    border-bottom: 1px solid #f1dde6;
}
.al-dd-head .al-avatar {
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
}
.al-dd-name {
    margin: 0;
    font-size: 0.9rem;
    font-weight: 800;
    color: var(--wine-900);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 170px;
}
.al-dd-name.is-light {
    color: #fff;
}
.al-dd-meta {
    margin: 2px 0 0;
    font-size: 0.74rem;
    color: #7d6571;
}
.al-dd-meta.is-light {
    color: rgba(255, 255, 255, 0.6);
}
.al-dd-div {
    margin: 2px 0 0;
    font-size: 0.74rem;
    font-weight: 700;
    color: var(--wine-700);
}
.al-dd-item {
    display: flex;
    align-items: center;
    gap: 12px;
    width: calc(100% - 12px);
    margin: 2px 6px;
    padding: 11px 12px;
    font: inherit;
    font-size: 0.86rem;
    font-weight: 600;
    text-align: left;
    color: #3a2230;
    text-decoration: none;
    background: transparent;
    border: 0;
    border-radius: 11px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s, transform 0.25s var(--ease);
    animation: alSlide 0.4s calc(var(--i) * 0.05s + 0.05s) var(--ease) both;
}
.al-dd-item svg {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.al-dd-item:hover {
    color: var(--wine-700);
    background: #fdf0f5;
    transform: translateX(3px);
}
.al-dd-item.is-danger {
    color: #c2255c;
}
.al-dd-item.is-danger:hover {
    background: #fdecf2;
}

/* hamburger */
.al-burger {
    display: none;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    width: 44px;
    height: 44px;
    padding: 0 12px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 12px;
    cursor: pointer;
}
.al-burger span {
    display: block;
    height: 2px;
    background: #fff;
    border-radius: 2px;
    transition: transform 0.4s var(--ease), opacity 0.25s;
}
.al-burger.is-open span:nth-child(1) {
    transform: translateY(7px) rotate(45deg);
}
.al-burger.is-open span:nth-child(2) {
    opacity: 0;
    transform: scaleX(0);
}
.al-burger.is-open span:nth-child(3) {
    transform: translateY(-7px) rotate(-45deg);
}

/* menu HP */
.al-mobile {
    position: relative;
    display: none;
    padding: 6px 16px 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    transform-origin: top;
}
.al-m-links {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 10px 0;
}
.al-m-link {
    display: block;
    width: 100%;
    padding: 13px 16px;
    font: inherit;
    font-size: 0.92rem;
    font-weight: 600;
    text-align: left;
    color: rgba(255, 255, 255, 0.85);
    text-decoration: none;
    background: transparent;
    border: 0;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.2s, padding 0.3s var(--ease);
    animation: alSlide 0.45s calc(var(--i) * 0.05s + 0.05s) var(--ease) both;
}
.al-m-link:hover {
    background: rgba(255, 255, 255, 0.1);
    padding-left: 22px;
}
.al-m-link.is-active {
    color: var(--wine-800);
    background: #fff;
}
.al-m-link.is-danger {
    color: #f4a3c0;
}
.al-m-user {
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.12);
}
.al-m-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 6px 10px;
}
.al-m-info {
    min-width: 0;
}

/* header halaman */
.al-header {
    background: #fff;
    border-bottom: 1px solid #efdde5;
}
.al-header-inner {
    position: relative;
    max-width: 80rem;
    margin: 0 auto;
    padding: 22px 20px 22px 34px;
}
.al-header-bar {
    position: absolute;
    left: 20px;
    top: 22px;
    bottom: 22px;
    width: 4px;
    border-radius: 4px;
    background: linear-gradient(180deg, var(--wine-600), var(--wine-900));
}
.al-header-inner :deep(h1),
.al-header-inner :deep(h2) {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--wine-900);
}
.al-main {
    min-width: 0;
}

/* overlay */
.al-overlay {
    position: fixed;
    inset: 0;
    z-index: 50;
    background: rgba(30, 2, 12, 0.55);
    backdrop-filter: blur(3px);
}
.al-fade-enter-active,
.al-fade-leave-active {
    transition: opacity 0.3s;
}
.al-fade-enter-from,
.al-fade-leave-to {
    opacity: 0;
}

/* transisi dropdown dan menu HP */
.al-pop-enter-active,
.al-pop-leave-active {
    transition: opacity 0.2s, transform 0.3s var(--ease);
}
.al-pop-enter-from,
.al-pop-leave-to {
    opacity: 0;
    transform: translateY(-8px) scale(0.96);
}
.al-slide-enter-active,
.al-slide-leave-active {
    transition: opacity 0.25s, transform 0.35s var(--ease);
}
.al-slide-enter-from,
.al-slide-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}

/* toast */
.al-toast {
    position: fixed;
    top: 84px;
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
.al-toast p {
    flex: 1;
    margin: 0;
    font-size: 0.86rem;
    font-weight: 600;
    line-height: 1.5;
    color: #2a1520;
}
.al-toast-icon {
    flex-shrink: 0;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 11px;
}
.al-toast svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.al-toast button {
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
.al-toast button:hover {
    background: #f7eef2;
}
.al-toast.is-success .al-toast-icon {
    color: #1f7a52;
    background: #dff5ea;
}
.al-toast.is-error .al-toast-icon {
    color: #c2255c;
    background: #fdecf2;
}
.al-toast-bar {
    position: absolute;
    left: 0;
    bottom: 0;
    width: 100%;
    height: 3px;
    transform-origin: left;
    animation: alBar 4.5s linear forwards;
}
.al-toast.is-success .al-toast-bar {
    background: #2f9e6b;
}
.al-toast.is-error .al-toast-bar {
    background: #c2255c;
}
.al-toast-enter-active,
.al-toast-leave-active {
    transition: opacity 0.3s, transform 0.35s var(--ease);
}
.al-toast-enter-from,
.al-toast-leave-to {
    opacity: 0;
    transform: translateX(30px);
}

/* fokus */
.al-link:focus-visible,
.al-user-btn:focus-visible,
.al-burger:focus-visible,
.al-dd-item:focus-visible,
.al-m-link:focus-visible,
.al-brand:focus-visible {
    outline: 3px solid rgba(244, 182, 205, 0.7);
    outline-offset: 2px;
}
.al-dd-item:focus-visible {
    outline-color: var(--wine-600);
    outline-offset: -2px;
}

@keyframes alSlide {
    from {
        opacity: 0;
        transform: translateX(-12px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes alMorph {
    0%,
    100% {
        border-radius: 38% 62% 55% 45%;
        transform: rotate(0);
    }
    50% {
        border-radius: 58% 42% 40% 60%;
        transform: rotate(14deg) translate(10px, 10px);
    }
}
@keyframes alBar {
    to {
        transform: scaleX(0);
    }
}

/* HP */
@media (max-width: 640px) {
    .al-links,
    .al-right {
        display: none;
    }
    .al-burger {
        display: flex;
    }
    .al-mobile {
        display: block;
    }
    .al-nav-inner {
        height: 62px;
        padding: 0 14px;
    }
    .al-brand small {
        display: none;
    }
    .al-header-inner {
        padding: 18px 16px 18px 28px;
    }
    .al-header-bar {
        left: 14px;
        top: 18px;
        bottom: 18px;
    }
    .al-toast {
        top: 74px;
        right: 12px;
        left: 12px;
        max-width: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .al *,
    .al *::before {
        animation: none !important;
        transition: none !important;
    }
}
</style>