<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    suggestions: { type: Array, default: () => [] },
});

const page = usePage();
const replyRouteName = computed(() =>
    page.props.auth.user?.role === 'kahim' ? 'kahim.cms.suggestions.reply' : 'kadiv.cms.suggestions.reply'
);

const tabs = [
    { key: 'all', label: 'Semua' },
    { key: 'open', label: 'Belum Dibalas' },
    { key: 'done', label: 'Sudah Dibalas' },
];

const categoryLabels = {
    aspirasi: 'Aspirasi',
    saran: 'Saran',
    kritik: 'Kritik',
    keluhan: 'Keluhan',
};

const categoryLabel = (value) => categoryLabels[value] ?? value ?? 'Umum';

const initial = (name) => (name ? String(name).trim().charAt(0).toUpperCase() : '?');

const activeTab = ref('all');
const replies = reactive({});
const errors = reactive({});
const busyId = ref(null);

const counts = computed(() => {
    const done = props.suggestions.filter((s) => s.reply).length;

    return {
        all: props.suggestions.length,
        open: props.suggestions.length - done,
        done,
    };
});

const filtered = computed(() => {
    if (activeTab.value === 'open') return props.suggestions.filter((s) => !s.reply);
    if (activeTab.value === 'done') return props.suggestions.filter((s) => s.reply);
    return props.suggestions;
});

const sendReply = (id) => {
    const text = (replies[id] || '').trim();
    if (!text || busyId.value !== null) return;

    busyId.value = id;
    delete errors[id];

    router.post(
        route(replyRouteName.value, id),
        { _method: 'patch', reply: text },
        {
            preserveScroll: true,
            onSuccess: () => {
                delete replies[id];
            },
            onError: (serverErrors) => {
                errors[id] = Object.values(serverErrors)[0] ?? 'Tanggapan gagal dikirim. Coba lagi.';
            },
            onFinish: () => {
                busyId.value = null;
            },
        },
    );
};
</script>

<template>
    <Head title="CMS Kotak Saran" />

    <DashboardLayout>
        <div class="sg space-y-5">
            <!-- Banner -->
            <section class="sg-banner sg-in" style="--i: 0">
                <svg class="sg-banner-deco" viewBox="0 0 220 220" aria-hidden="true">
                    <g fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">
                        <rect x="60" y="20" width="70" height="70" rx="22" transform="rotate(45 95 55)" />
                        <rect x="110" y="20" width="70" height="70" rx="22" transform="rotate(45 145 55)" />
                        <rect x="60" y="70" width="70" height="70" rx="22" transform="rotate(45 95 105)" />
                        <rect x="110" y="70" width="70" height="70" rx="22" transform="rotate(45 145 105)" />
                    </g>
                </svg>

                <div class="sg-banner-text">
                    <span class="sg-eyebrow">CMS Kominfo</span>
                    <h1>Kotak Saran &amp; Aspirasi Masuk</h1>
                    <p>Baca masukan dari mahasiswa dan berikan tanggapan resmi dari pengurus.</p>
                </div>

                <div class="sg-banner-stats">
                    <div>
                        <strong>{{ counts.open }}</strong>
                        <span>Belum dibalas</span>
                    </div>
                    <div>
                        <strong>{{ counts.all }}</strong>
                        <span>Total masuk</span>
                    </div>
                </div>
            </section>

            <!-- Filter -->
            <div class="sg-tabs sg-in" style="--i: 1" role="tablist" aria-label="Filter saran">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === tab.key"
                    :class="{ active: activeTab === tab.key }"
                    @click="activeTab = tab.key"
                >
                    {{ tab.label }}
                    <span>{{ counts[tab.key] }}</span>
                </button>
            </div>

            <!-- Daftar saran -->
            <div class="space-y-4">
                <article
                    v-for="(s, index) in filtered"
                    :key="s.id"
                    class="sg-card sg-in"
                    :style="{ '--i': Math.min(index, 6) + 2 }"
                >
                    <header class="sg-card-top">
                        <div class="sg-sender">
                            <span class="sg-avatar" aria-hidden="true">{{ initial(s.sender_name || 'A') }}</span>
                            <div class="min-w-0">
                                <strong>{{ s.sender_name || 'Anonim' }}</strong>
                                <small>{{ s.sender_nim || 'Tanpa NIM' }}</small>
                            </div>
                        </div>

                        <span class="sg-chip">{{ categoryLabel(s.category) }}</span>
                    </header>

                    <p class="sg-message">{{ s.message }}</p>

                    <div v-if="s.reply" class="sg-reply">
                        <strong>
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m5 12.5 4.5 4.5L19 7.5" />
                            </svg>
                            Tanggapan Pengurus
                        </strong>
                        <p>{{ s.reply }}</p>
                    </div>

                    <form v-else class="sg-form" @submit.prevent="sendReply(s.id)">
                        <input
                            v-model="replies[s.id]"
                            type="text"
                            placeholder="Tulis tanggapan resmi..."
                            :disabled="busyId === s.id"
                            :aria-label="`Tanggapan untuk ${s.sender_name || 'Anonim'}`"
                        />
                        <button type="submit" :disabled="busyId !== null || !(replies[s.id] || '').trim()">
                            {{ busyId === s.id ? 'Mengirim...' : 'Balas' }}
                        </button>
                    </form>

                    <p v-if="errors[s.id]" class="sg-error" role="alert">{{ errors[s.id] }}</p>
                </article>

                <div v-if="!suggestions.length" class="sg-empty">Belum ada saran atau aspirasi yang masuk.</div>
                <div v-else-if="!filtered.length" class="sg-empty">
                    {{ activeTab === 'open' ? 'Semua saran sudah dibalas.' : 'Belum ada saran yang dibalas.' }}
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.sg {
    --wine-950: #300313;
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

.sg-in {
    animation: sgUp 0.7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 60ms);
}

/* ---------- banner ---------- */
.sg-banner {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 26px;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(120deg, var(--wine-950), var(--wine-700) 70%, var(--wine-500));
    border-radius: 22px;
    box-shadow: 0 24px 50px -28px rgba(75, 6, 30, 0.7);
}

.sg-banner-deco {
    position: absolute;
    top: -40px;
    right: -30px;
    width: 220px;
    color: rgba(255, 255, 255, 0.13);
    pointer-events: none;
}

.sg-banner-text {
    position: relative;
    z-index: 1;
    max-width: 58ch;
}

.sg-eyebrow {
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

.sg-banner h1 {
    margin: 0;
    font-size: clamp(1.25rem, 2.6vw, 1.75rem);
    font-weight: 800;
    line-height: 1.25;
}

.sg-banner p {
    margin: 8px 0 0;
    font-size: 0.88rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.78);
}

.sg-banner-stats {
    position: relative;
    z-index: 1;
    display: flex;
    gap: 12px;
}

.sg-banner-stats div {
    min-width: 108px;
    padding: 12px 18px;
    text-align: center;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 14px;
    backdrop-filter: blur(6px);
}

.sg-banner-stats strong {
    display: block;
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.sg-banner-stats span {
    display: block;
    margin-top: 3px;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--pink-200);
}

/* ---------- tab ---------- */
.sg-tabs {
    display: flex;
    gap: 8px;
    padding-bottom: 4px;
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
}

.sg-tabs::-webkit-scrollbar {
    display: none;
}

.sg-tabs button {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    font: inherit;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--wine-700);
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 999px;
    cursor: pointer;
    transition: color 0.25s, background 0.25s, border-color 0.25s, transform 0.3s var(--ease);
}

.sg-tabs button:hover {
    border-color: #dcaec3;
    transform: translateY(-2px);
}

.sg-tabs button span {
    min-width: 22px;
    padding: 1px 7px;
    font-size: 0.7rem;
    font-weight: 800;
    text-align: center;
    color: var(--wine-700);
    background: var(--pink-100);
    border-radius: 999px;
}

.sg-tabs button.active {
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    border-color: transparent;
}

.sg-tabs button.active span {
    color: #fff;
    background: rgba(255, 255, 255, 0.22);
}

/* ---------- kartu saran ---------- */
.sg-card {
    padding: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.sg-card:hover {
    border-color: #e3bfd0;
    box-shadow: 0 20px 40px -26px rgba(75, 6, 30, 0.35);
}

.sg-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.sg-sender {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.sg-avatar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    font-size: 0.95rem;
    font-weight: 800;
    color: #fff;
    background: linear-gradient(145deg, var(--wine-500), #4b061e);
    border-radius: 50%;
}

.sg-sender strong {
    display: block;
    font-size: 0.9rem;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.sg-sender small {
    display: block;
    margin-top: 1px;
    font-size: 0.74rem;
    color: var(--muted);
}

.sg-chip {
    flex-shrink: 0;
    padding: 4px 12px;
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--wine-700);
    background: var(--pink-100);
    border-radius: 999px;
}

.sg-message {
    margin: 14px 0 0;
    font-size: 0.92rem;
    line-height: 1.7;
    color: #3d2433;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

.sg-reply {
    margin-top: 16px;
    padding: 14px 16px;
    background: var(--pink-50);
    border-left: 3px solid var(--wine-700);
    border-radius: 0 14px 14px 0;
}

.sg-reply strong {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--wine-700);
}

.sg-reply strong svg {
    width: 15px;
    height: 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.sg-reply p {
    margin: 6px 0 0;
    font-size: 0.86rem;
    line-height: 1.65;
    color: #6d4a5d;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

/* form balas */
.sg-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 16px;
}

.sg-form input {
    width: 100%;
    height: 46px;
    padding: 0 14px;
    font: inherit;
    font-size: 0.86rem;
    color: var(--ink);
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 12px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}

.sg-form input::placeholder {
    color: #b898a8;
}

.sg-form input:focus {
    background: #fff;
    border-color: var(--wine-500);
    box-shadow: 0 0 0 4px rgba(167, 44, 91, 0.12);
}

.sg-form input:disabled {
    opacity: 0.6;
}

.sg-form button {
    min-height: 46px;
    padding: 10px 24px;
    font: inherit;
    font-size: 0.84rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    border: 0;
    border-radius: 12px;
    cursor: pointer;
    box-shadow: 0 12px 22px -14px rgba(121, 13, 53, 0.9);
    transition: transform 0.3s var(--ease), box-shadow 0.3s, opacity 0.2s;
}

.sg-form button:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 16px 26px -14px rgba(121, 13, 53, 1);
}

.sg-form button:active:not(:disabled) {
    transform: translateY(0) scale(0.98);
}

.sg-form button:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.sg-error {
    margin: 12px 0 0;
    padding: 10px 14px;
    font-size: 0.8rem;
    font-weight: 600;
    color: #9f1239;
    background: #fff1f3;
    border: 1px solid #fecdd6;
    border-radius: 10px;
}

.sg-empty {
    padding: 44px 20px;
    font-size: 0.85rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed #e3c3d3;
    border-radius: 18px;
}

@media (min-width: 640px) {
    .sg-banner {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: 30px 34px;
    }

    .sg-form {
        flex-direction: row;
    }

    .sg-form input {
        flex: 1;
    }

    .sg-form button {
        flex-shrink: 0;
    }
}

@keyframes sgUp {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: none; }
}

@media (prefers-reduced-motion: reduce) {
    .sg *,
    .sg *::before,
    .sg *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>