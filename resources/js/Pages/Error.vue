<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: Number,
        required: true,
    },
});

const errorDetail = computed(() => {
    return {
        403: {
            badge: 'AKSES DITOLAK',
            title: 'Anda Tidak Memiliki Izin',
            description: 'Halaman atau aksi ini dibatasi khusus untuk role pengurus tertentu di sistem HIMATIKA.',
        },
        404: {
            badge: 'HALAMAN TIDAK DITEMUKAN',
            title: 'Halaman yang Dicari Tidak Ada',
            description: 'Tautan mungkin sudah dipindahkan, dihapus, atau alamat URL yang Anda masukkan keliru.',
        },
        419: {
            badge: 'SESI BERAKHIR',
            title: 'Halaman Kadaluarsa',
            description: 'Token keamanan sesi Anda telah habis. Silakan muat ulang halaman dan coba lagi.',
        },
        429: {
            badge: 'TERLALU BANYAK PERMINTAAN',
            title: 'Batas Percobaan Tercapai',
            description: 'Sistem membatasi permintaan sementara demi keamanan. Tunggu 1 menit lalu coba kembali.',
        },
        500: {
            badge: 'GANGGUAN SERVER',
            title: 'Terjadi Kesalahan Internal',
            description: 'Server sedang mengalami kendala teknis. Silakan coba beberapa saat lagi atau hubungi tim IT HIMATIKA.',
        },
        503: {
            badge: 'MAINTENANCE',
            title: 'Sistem Sedang Pemeliharaan',
            description: 'Portal HIMATIKA sedang dalam proses pembaruan sistem. Silakan kembali sebentar lagi.',
        },
    }[props.status] || {
        badge: 'ERROR SISTEM',
        title: 'Terjadi Kesalahan',
        description: 'Permintaan tidak dapat diproses saat ini.',
    };
});

const digits = computed(() => String(props.status).split(''));

/* 419, 429, 500, 503: muat ulang masuk akal */
const canReload = computed(() => [419, 429, 500, 503].includes(props.status));

const goBack = () => {
    window.history.back();
};

const reload = () => {
    window.location.reload();
};
</script>

<template>
    <Head :title="`${status} - ${errorDetail.title}`" />

    <div class="er">
        <div class="er-shape er-shape-1"></div>
        <div class="er-shape er-shape-2"></div>
        <div class="er-shape er-shape-3"></div>

        <main class="er-card">
            <Link href="/" class="er-brand">
                <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" />
                <span>HIMATIKA</span>
            </Link>

            <span class="er-badge">{{ errorDetail.badge }}</span>

            <h1 class="er-code" :aria-label="`Kode error ${status}`">
                <span
                    v-for="(d, i) in digits"
                    :key="i"
                    class="er-digit"
                    :style="{ '--i': i }"
                    aria-hidden="true"
                >
                    {{ d }}
                </span>
            </h1>

            <h2>{{ errorDetail.title }}</h2>
            <p class="er-desc">{{ errorDetail.description }}</p>

            <div class="er-actions">
                <button type="button" class="er-btn er-btn-ghost" @click="goBack">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M19 12H5M11 6l-6 6 6 6" />
                    </svg>
                    Kembali
                </button>
                <button v-if="canReload" type="button" class="er-btn er-btn-ghost" @click="reload">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20 12a8 8 0 1 1-2.5-5.8" />
                        <path d="M20 4v5h-5" />
                    </svg>
                    Muat ulang
                </button>
                <Link href="/" class="er-btn er-btn-solid">Ke Beranda HIMATIKA</Link>
            </div>
        </main>

        <p class="er-foot">HIMATIKA • Universitas Ubudiyah Indonesia</p>
    </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.er {
    --wine-950: #300313;
    --wine-900: #4b061e;
    --wine-800: #5b0928;
    --wine-700: #790d35;
    --wine-600: #9b1346;
    --wine-100: #f7dde8;
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 28px 20px;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: var(--wine-900);
    background: linear-gradient(135deg, var(--wine-950), var(--wine-800) 60%, #790d35);
}

/* bentuk latar */
.er-shape {
    position: absolute;
    pointer-events: none;
    background: rgba(255, 255, 255, 0.06);
}
.er-shape-1 {
    top: -140px;
    left: -120px;
    width: 440px;
    height: 440px;
    border-radius: 38% 62% 55% 45%;
    animation: erMorph 16s ease-in-out infinite;
}
.er-shape-2 {
    right: -110px;
    bottom: -150px;
    width: 480px;
    height: 480px;
    border-radius: 58% 42% 40% 60%;
    animation: erMorph 20s ease-in-out infinite reverse;
}
.er-shape-3 {
    top: 18%;
    right: 12%;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.05);
    animation: erFloat 7s ease-in-out infinite;
}

/* kartu */
.er-card {
    position: relative;
    z-index: 1;
    width: min(520px, 100%);
    padding: 38px 36px 40px;
    text-align: center;
    background: rgba(255, 250, 253, 0.97);
    border-radius: 30px;
    box-shadow: 0 50px 90px -30px rgba(0, 0, 0, 0.6);
    animation: erCard 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.er-card > * {
    animation: erUp 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.er-card > :nth-child(1) {
    animation-delay: 0.15s;
}
.er-card > :nth-child(2) {
    animation-delay: 0.25s;
}
.er-card > :nth-child(4) {
    animation-delay: 0.6s;
}
.er-card > :nth-child(5) {
    animation-delay: 0.7s;
}
.er-card > :nth-child(6) {
    animation-delay: 0.8s;
}

.er-brand {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.15rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    color: var(--wine-800);
    text-decoration: none;
}
.er-brand img {
    height: 36px;
    width: auto;
    object-fit: contain;
    transition: transform 0.4s;
}
.er-brand:hover img {
    transform: rotate(-6deg) scale(1.08);
}

.er-badge {
    display: inline-block;
    padding: 7px 16px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: var(--wine-700);
    background: var(--wine-100);
    border: 1px solid #e8c0d1;
    border-radius: 999px;
}

.er-code {
    display: flex;
    justify-content: center;
    gap: 4px;
    margin: 14px 0 6px;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(5rem, 22vw, 8rem);
    font-weight: 700;
    line-height: 1;
}
.er-digit {
    display: inline-block;
    color: transparent;
    background: linear-gradient(160deg, var(--wine-900), var(--wine-600) 70%, #d6336c);
    -webkit-background-clip: text;
    background-clip: text;
    animation: erDigit 0.8s calc(var(--i) * 0.12s + 0.3s) cubic-bezier(0.2, 0.9, 0.3, 1.3) both,
        erBob 4s calc(var(--i) * 0.4s + 1.4s) ease-in-out infinite;
}

.er-card h2 {
    margin: 0 0 10px;
    font-size: clamp(1.15rem, 3vw, 1.4rem);
    font-weight: 800;
    color: var(--wine-900);
}
.er-desc {
    max-width: 400px;
    margin: 0 auto 28px;
    font-size: 0.9rem;
    line-height: 1.7;
    color: #7d6571;
}

.er-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
}
.er-btn {
    position: relative;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 46px;
    padding: 0 22px;
    font: inherit;
    font-size: 0.85rem;
    font-weight: 700;
    text-decoration: none;
    border: 0;
    border-radius: 14px;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s, background 0.2s, color 0.2s;
}
.er-btn svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.25s;
}
.er-btn:hover {
    transform: translateY(-2px);
}
.er-btn-ghost {
    color: var(--wine-800);
    background: #f7eef2;
    border: 1px solid #ecd2de;
}
.er-btn-ghost:hover {
    background: var(--wine-100);
}
.er-btn-ghost:first-child:hover svg {
    transform: translateX(-3px);
}
.er-btn-solid {
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
    box-shadow: 0 14px 26px -14px rgba(121, 13, 53, 0.9);
}
.er-btn-solid::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, 0.35) 50%, transparent 70%);
    transform: translateX(-120%);
}
.er-btn-solid:hover {
    box-shadow: 0 20px 30px -14px rgba(121, 13, 53, 1);
}
.er-btn-solid:hover::after {
    transform: translateX(120%);
    transition: transform 0.7s;
}
.er-btn:focus-visible,
.er-brand:focus-visible {
    outline: 3px solid rgba(155, 19, 70, 0.45);
    outline-offset: 3px;
}

.er-foot {
    position: relative;
    z-index: 1;
    margin: 24px 0 0;
    font-size: 0.76rem;
    color: rgba(255, 255, 255, 0.6);
    animation: erUp 0.7s 1s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}

@keyframes erCard {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.96);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes erUp {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes erDigit {
    from {
        opacity: 0;
        transform: translateY(40px) scale(0.6) rotate(-8deg);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes erBob {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-6px);
    }
}
@keyframes erMorph {
    0%,
    100% {
        border-radius: 38% 62% 55% 45%;
        transform: rotate(0);
    }
    50% {
        border-radius: 58% 42% 40% 60%;
        transform: rotate(16deg) translate(16px, -14px);
    }
}
@keyframes erFloat {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-22px);
    }
}

@media (max-width: 520px) {
    .er-card {
        padding: 30px 22px 32px;
        border-radius: 26px;
    }
    .er-btn {
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .er *,
    .er-foot {
        animation: none !important;
        transition: none !important;
    }
}
</style>