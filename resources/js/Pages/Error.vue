<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
    status: {
        type: Number,
        default: 500,
    },
    message: {
        type: String,
        default: '',
    },
})

const errorDetail = computed(() => {
    const map = {
        403: {
            label: 'Akses ditolak',
            title: 'Kamu tidak punya akses ke halaman ini',
            description:
                'Akun atau peran kamu belum memiliki izin untuk membuka halaman ini. Silakan kembali ke halaman utama.',
        },
        404: {
            label: 'Tidak ditemukan',
            title: 'Halaman yang kamu cari tidak ada',
            description:
                'Alamat URL mungkin salah ketik, sudah dipindahkan, atau memang sudah dihapus.',
        },
        419: {
            label: 'Sesi habis',
            title: 'Sesi halaman sudah berakhir',
            description:
                'Halaman terlalu lama tidak aktif atau token keamanan kedaluwarsa. Silakan kembali ke beranda dan coba lagi.',
        },
        500: {
            label: 'Kesalahan server',
            title: 'Terjadi gangguan pada server',
            description:
                'Sistem sedang bermasalah saat memproses permintaan ini. Coba beberapa saat lagi atau kembali ke beranda.',
        },
        503: {
            label: 'Pemeliharaan',
            title: 'Layanan sedang dalam pemeliharaan',
            description:
                'Kami sedang melakukan pembaruan sistem. Silakan cek kembali beberapa saat lagi.',
        },
    }

    const item = map[props.status] ?? {
        label: 'Error',
        title: 'Permintaan gagal diproses',
        description:
            'Terjadi kesalahan saat membuka halaman ini. Silakan kembali ke beranda.',
    }

    return {
        ...item,
        description: props.message || item.description,
    }
})

const homeHref = computed(() => {
    try {
        return route('home')
    } catch {
        return '/'
    }
})
</script>

<template>
    <Head :title="`${status} | HIMATIKA UUI`">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap"
            rel="stylesheet"
        >
    </Head>

    <main class="error-page">
        <div class="error-grid-bg" aria-hidden="true"></div>
        <div class="error-orb error-orb-top" aria-hidden="true"></div>
        <div class="error-orb error-orb-bottom" aria-hidden="true"></div>

        <div class="error-wrap">
            <header class="error-header">
                <Link :href="homeHref" class="error-brand">
                    <img src="/images/logo-uui.png" alt="Logo UUI">
                    <img src="/images/logo-himatika.png" alt="Logo HIMATIKA">
                    <div>
                        <strong>HIMATIKA</strong>
                        <span>Informatika UUI</span>
                    </div>
                </Link>

                <span class="error-status-text">HTTP {{ status }}</span>
            </header>

            <section class="error-body" aria-labelledby="error-title">
                <div class="error-copy">
                    <p class="error-kicker">{{ errorDetail.label }}</p>
                    <h1 id="error-title">{{ errorDetail.title }}</h1>
                    <p class="error-text">{{ errorDetail.description }}</p>

                    <div class="error-actions">
                        <Link :href="homeHref" class="btn-main">
                            Kembali ke beranda
                        </Link>
                    </div>
                </div>

                <div class="error-code-panel" aria-hidden="true">
                    <span>{{ status }}</span>
                </div>
            </section>

            <footer class="error-footer">
                <span>© 2026 HIMATIKA UUI</span>
                <span>Informatika UUI</span>
            </footer>
        </div>
    </main>
</template>

<style scoped>
.error-page {
    position: relative;
    isolation: isolate;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    min-height: 100svh;
    padding: 40px 5%;
    overflow: hidden;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: #ffffff;
    background: linear-gradient(150deg, #340315 0%, #5b0928 52%, #290210 100%);
}

.error-grid-bg {
    position: absolute;
    inset: 0;
    z-index: -2;
    pointer-events: none;
    background-image:
        linear-gradient(rgba(255, 255, 255, 0.045) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
    background-size: 64px 64px;
    -webkit-mask-image: radial-gradient(ellipse 80% 75% at 50% 50%, #000 15%, transparent 85%);
    mask-image: radial-gradient(ellipse 80% 75% at 50% 50%, #000 15%, transparent 85%);
}

.error-orb {
    position: absolute;
    z-index: -1;
    width: 480px;
    height: 480px;
    border-radius: 50%;
    pointer-events: none;
    background: radial-gradient(circle, rgba(231, 169, 195, 0.16), transparent 70%);
}

.error-orb-top {
    top: -160px;
    right: -120px;
}

.error-orb-bottom {
    bottom: -180px;
    left: -140px;
}

.error-wrap {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    width: 100%;
    max-width: 1040px;
    min-height: min(600px, 82vh);
}

.error-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
}

.error-brand {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    color: #ffffff;
    text-decoration: none;
}

.error-brand img {
    width: 40px;
    height: 40px;
    object-fit: contain;
}

.error-brand div {
    display: flex;
    flex-direction: column;
}

.error-brand strong {
    font-size: 16px;
    font-weight: 900;
    letter-spacing: 1.8px;
    line-height: 1.1;
}

.error-brand span {
    margin-top: 3px;
    font-size: 12px;
    color: rgba(255, 255, 255, 0.72);
}

.error-status-text {
    padding: 6px 14px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.06);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: #f5dce7;
    font-variant-numeric: tabular-nums;
}

.error-body {
    display: grid;
    grid-template-columns: minmax(0, 1.3fr) minmax(240px, 0.7fr);
    align-items: center;
    gap: 48px;
    padding: 48px 0;
}

.error-kicker {
    margin: 0 0 12px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #e7a9c3;
}

.error-copy h1 {
    margin: 0;
    font-size: clamp(28px, 3.6vw, 44px);
    font-weight: 800;
    line-height: 1.16;
    letter-spacing: -0.03em;
    color: #ffffff;
}

.error-text {
    max-width: 52ch;
    margin: 16px 0 0;
    font-size: 15px;
    line-height: 1.75;
    color: rgba(255, 255, 255, 0.8);
}

.error-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 28px;
}

.btn-main {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 11px 24px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    color: #340315;
    background: #f5dce7;
    border: 1px solid #f5dce7;
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
    transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
}

.btn-main:hover {
    transform: translateY(-2px);
    background: #ffffff;
    border-color: #ffffff;
}

.error-code-panel {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 230px;
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 22px;
    background: rgba(255, 255, 255, 0.06);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    box-shadow: 0 24px 60px rgba(18, 1, 7, 0.35);
}

.error-code-panel span {
    font-size: clamp(68px, 8vw, 108px);
    font-weight: 900;
    line-height: 1;
    letter-spacing: -0.04em;
    color: #ffffff;
    font-variant-numeric: tabular-nums;
}

.error-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-top: 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.16);
    font-size: 12px;
    color: rgba(255, 255, 255, 0.65);
}

@media (max-width: 820px) {
    .error-wrap {
        min-height: auto;
    }

    .error-body {
        grid-template-columns: 1fr;
        gap: 28px;
        padding: 32px 0;
    }

    .error-code-panel {
        order: -1;
        min-height: 150px;
    }
}

@media (max-width: 520px) {
    .error-page {
        padding: 24px 5%;
    }

    .error-brand img {
        width: 32px;
        height: 32px;
    }

    .error-brand strong {
        font-size: 14px;
    }

    .btn-main {
        width: 100%;
    }

    .error-footer {
        flex-direction: column;
        text-align: center;
    }
}
</style>