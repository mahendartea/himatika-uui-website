<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({
    programs: { type: Array, default: () => [] },
});

const statusMeta = {
    approved: { label: 'Disetujui', cls: 'is-approved' },
    completed: { label: 'Selesai', cls: 'is-approved' },
    pending: { label: 'Menunggu', cls: 'is-pending' },
    revision: { label: 'Revisi', cls: 'is-revision' },
    rejected: { label: 'Ditolak', cls: 'is-rejected' },
};

const meta = (status) => statusMeta[status] ?? { label: status || 'Menunggu', cls: 'is-pending' };

// ---------- ajukan proker baru ----------

const form = useForm({
    title: '',
    description: '',
    target_date: '',
});

const submit = () => {
    form.post(route('kadiv.programs.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

// ---------- progres ----------

// nilai sementara saat slider digeser; disimpan ke server saat dilepas
const draft = reactive({});
const savingId = ref(null);

const shownProgress = (prog) => draft[prog.id] ?? (Number(prog.progress) || 0);

const updateProgress = (prog, newProgress) => {
    savingId.value = prog.id;

    router.put(
        route('kadiv.programs.update', prog.id),
        {
            title: prog.title,
            description: prog.description,
            target_date: prog.target_date,
            progress: Number(newProgress),
        },
        {
            preserveScroll: true,
            onFinish: () => {
                delete draft[prog.id];
                savingId.value = null;
            },
        },
    );
};
</script>

<template>
    <Head title="Program Kerja Divisi" />

    <DashboardLayout>
        <div class="wp space-y-6">
            <!-- Banner -->
            <section class="wp-banner wp-in" style="--i: 0">
                <svg class="wp-banner-deco" viewBox="0 0 220 220" aria-hidden="true">
                    <g fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">
                        <rect x="60" y="20" width="70" height="70" rx="22" transform="rotate(45 95 55)" />
                        <rect x="110" y="20" width="70" height="70" rx="22" transform="rotate(45 145 55)" />
                        <rect x="60" y="70" width="70" height="70" rx="22" transform="rotate(45 95 105)" />
                        <rect x="110" y="70" width="70" height="70" rx="22" transform="rotate(45 145 105)" />
                    </g>
                </svg>

                <div class="wp-banner-text">
                    <span class="wp-eyebrow">Kepala Divisi</span>
                    <h1>Program Kerja Divisi</h1>
                    <p>Ajukan proker baru, pantau keputusan pimpinan, dan perbarui progres pelaksanaan.</p>
                </div>

                <div class="wp-banner-count">
                    <strong>{{ programs.length }}</strong>
                    <span>Total proker</span>
                </div>
            </section>

            <!-- Ajukan proker baru -->
            <form class="wp-card wp-in" style="--i: 1" @submit.prevent="submit">
                <div class="wp-card-head">
                    <h2>Ajukan Program Kerja Baru</h2>
                    <p>Pengajuan akan masuk ke antrean persetujuan Kahim/Wakahim.</p>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="wp-field">
                        <label for="wp-title">Nama Program Kerja</label>
                        <input
                            id="wp-title"
                            v-model="form.title"
                            type="text"
                            required
                            placeholder="Misal: Workshop Laravel & Vue"
                            :class="{ 'is-error': form.errors.title }"
                        />
                        <p v-if="form.errors.title" class="wp-error">{{ form.errors.title }}</p>
                    </div>

                    <div class="wp-field">
                        <label for="wp-date">Target Pelaksanaan</label>
                        <input
                            id="wp-date"
                            v-model="form.target_date"
                            type="date"
                            required
                            :class="{ 'is-error': form.errors.target_date }"
                        />
                        <p v-if="form.errors.target_date" class="wp-error">{{ form.errors.target_date }}</p>
                    </div>
                </div>

                <div class="wp-field">
                    <label for="wp-desc">Deskripsi &amp; Tujuan Proker</label>
                    <textarea
                        id="wp-desc"
                        v-model="form.description"
                        rows="4"
                        required
                        placeholder="Jelaskan tujuan, sasaran peserta, dan gambaran kegiatan"
                        :class="{ 'is-error': form.errors.description }"
                    ></textarea>
                    <p v-if="form.errors.description" class="wp-error">{{ form.errors.description }}</p>
                </div>

                <button type="submit" class="wp-submit" :disabled="form.processing">
                    <span v-if="form.processing" class="wp-spinner" aria-hidden="true"></span>
                    {{ form.processing ? 'Mengirim...' : 'Ajukan ke Kahim/Wakahim' }}
                    <svg v-if="!form.processing" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </button>
            </form>

            <!-- Daftar proker -->
            <div class="space-y-4">
                <div class="wp-section-title wp-in" style="--i: 2">
                    <h2>Daftar Program Kerja</h2>
                </div>

                <article
                    v-for="(prog, index) in programs"
                    :key="prog.id"
                    class="wp-item wp-in"
                    :style="{ '--i': Math.min(index, 6) + 3 }"
                >
                    <div class="wp-item-top">
                        <div class="min-w-0">
                            <h3>{{ prog.title }}</h3>
                            <p class="wp-meta">Target: {{ $formatTanggal(prog.target_date) }}</p>
                            <p v-if="prog.description" class="wp-desc">{{ prog.description }}</p>

                            <div v-if="prog.approval_note" class="wp-note">
                                <strong>Catatan Pimpinan</strong>
                                <p>{{ prog.approval_note }}</p>
                            </div>
                        </div>

                        <span class="wp-status" :class="meta(prog.status).cls">{{ meta(prog.status).label }}</span>
                    </div>

                    <div class="wp-progress">
                        <div class="wp-progress-head">
                            <span>Progres pelaksanaan</span>
                            <b>
                                {{ shownProgress(prog) }}%
                                <em v-if="savingId === prog.id">Menyimpan...</em>
                            </b>
                        </div>

                        <div class="wp-bar" aria-hidden="true">
                            <span :style="{ width: shownProgress(prog) + '%' }"></span>
                        </div>

                        <input
                            type="range"
                            min="0"
                            max="100"
                            step="10"
                            class="wp-range"
                            :value="prog.progress"
                            :disabled="savingId === prog.id"
                            :aria-label="`Progres ${prog.title}`"
                            @input="draft[prog.id] = Number($event.target.value)"
                            @change="updateProgress(prog, $event.target.value)"
                        />
                    </div>
                </article>

                <div v-if="!programs.length" class="wp-empty">
                    Belum ada program kerja. Ajukan proker pertama divisimu lewat formulir di atas.
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.wp {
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

.wp-in {
    animation: wpUp 0.7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 60ms);
}

/* ---------- banner ---------- */
.wp-banner {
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

.wp-banner-deco {
    position: absolute;
    top: -40px;
    right: -30px;
    width: 220px;
    color: rgba(255, 255, 255, 0.13);
    pointer-events: none;
}

.wp-banner-text {
    position: relative;
    z-index: 1;
    max-width: 58ch;
}

.wp-eyebrow {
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

.wp-banner h1 {
    margin: 0;
    font-size: clamp(1.25rem, 2.6vw, 1.75rem);
    font-weight: 800;
    line-height: 1.25;
}

.wp-banner p {
    margin: 8px 0 0;
    font-size: 0.88rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.78);
}

.wp-banner-count {
    position: relative;
    z-index: 1;
    align-self: flex-start;
    min-width: 112px;
    padding: 12px 20px;
    text-align: center;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 14px;
    backdrop-filter: blur(6px);
}

.wp-banner-count strong {
    display: block;
    font-size: 1.8rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.wp-banner-count span {
    display: block;
    margin-top: 3px;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--pink-200);
}

/* ---------- formulir ---------- */
.wp-card {
    display: flex;
    flex-direction: column;
    gap: 18px;
    padding: 24px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
}

.wp-card-head h2 {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
}

.wp-card-head p {
    margin: 4px 0 0;
    font-size: 0.8rem;
    color: var(--muted);
}

.wp-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.wp-field label {
    font-size: 0.78rem;
    font-weight: 700;
}

.wp-field input,
.wp-field textarea {
    width: 100%;
    padding: 12px 14px;
    font: inherit;
    font-size: 0.88rem;
    color: var(--ink);
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 12px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}

.wp-field textarea {
    min-height: 110px;
    line-height: 1.6;
    resize: vertical;
}

.wp-field input::placeholder,
.wp-field textarea::placeholder {
    color: #b898a8;
}

.wp-field input:focus,
.wp-field textarea:focus {
    background: #fff;
    border-color: var(--wine-500);
    box-shadow: 0 0 0 4px rgba(167, 44, 91, 0.12);
}

.wp-field .is-error {
    border-color: #e11d48;
}

.wp-error {
    margin: 0;
    font-size: 0.76rem;
    font-weight: 600;
    color: #be123c;
}

.wp-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    align-self: flex-start;
    gap: 10px;
    min-height: 46px;
    padding: 11px 22px;
    font: inherit;
    font-size: 0.85rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    border: 0;
    border-radius: 12px;
    cursor: pointer;
    box-shadow: 0 14px 26px -14px rgba(121, 13, 53, 0.9);
    transition: transform 0.3s var(--ease), box-shadow 0.3s, opacity 0.2s;
}

.wp-submit:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 20px 30px -14px rgba(121, 13, 53, 1);
}

.wp-submit:active:not(:disabled) {
    transform: translateY(0) scale(0.98);
}

.wp-submit:disabled {
    opacity: 0.7;
    cursor: wait;
}

.wp-submit svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.3s var(--ease);
}

.wp-submit:hover:not(:disabled) svg {
    transform: translateX(4px);
}

.wp-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-top-color: #fff;
    border-radius: 50%;
    animation: wpSpin 0.7s linear infinite;
}

/* ---------- daftar proker ---------- */
.wp-section-title h2 {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
}

.wp-item {
    padding: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.wp-item:hover {
    border-color: #e3bfd0;
    box-shadow: 0 20px 40px -26px rgba(75, 6, 30, 0.35);
}

.wp-item-top {
    display: flex;
    flex-direction: column-reverse;
    align-items: flex-start;
    gap: 12px;
}

.wp-item h3 {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 800;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.wp-meta {
    margin: 5px 0 0;
    font-size: 0.76rem;
    color: var(--muted);
}

.wp-desc {
    margin: 10px 0 0;
    font-size: 0.86rem;
    line-height: 1.65;
    color: #5d4453;
    overflow-wrap: anywhere;
}

.wp-status {
    flex-shrink: 0;
    padding: 5px 14px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    border-radius: 999px;
}

.wp-status.is-approved { color: #065f46; background: #d1fae5; }
.wp-status.is-pending { color: #92400e; background: #fef3c7; }
.wp-status.is-revision { color: #9a3412; background: #ffedd5; }
.wp-status.is-rejected { color: #9f1239; background: #ffe4e6; }

.wp-note {
    margin-top: 12px;
    padding: 12px 14px;
    background: var(--pink-50);
    border-left: 3px solid var(--wine-700);
    border-radius: 0 12px 12px 0;
}

.wp-note strong {
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--wine-700);
}

.wp-note p {
    margin: 4px 0 0;
    font-size: 0.84rem;
    line-height: 1.6;
    color: #6d4a5d;
    overflow-wrap: anywhere;
}

/* ---------- progres ---------- */
.wp-progress {
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid #f3e3ea;
}

.wp-progress-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--muted);
}

.wp-progress-head b {
    font-size: 0.9rem;
    font-weight: 800;
    color: var(--wine-700);
    font-variant-numeric: tabular-nums;
}

.wp-progress-head em {
    margin-left: 6px;
    font-size: 0.72rem;
    font-style: normal;
    font-weight: 600;
    color: var(--muted);
}

.wp-bar {
    height: 8px;
    overflow: hidden;
    background: #f0dbe5;
    border-radius: 999px;
}

.wp-bar span {
    display: block;
    height: 100%;
    background: linear-gradient(90deg, var(--wine-700), var(--wine-500));
    border-radius: 999px;
    transition: width 0.25s var(--ease);
}

.wp-range {
    width: 100%;
    margin-top: 12px;
    accent-color: var(--wine-700);
    cursor: pointer;
}

.wp-range:disabled {
    opacity: 0.6;
    cursor: wait;
}

.wp-empty {
    padding: 44px 20px;
    font-size: 0.85rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed #e3c3d3;
    border-radius: 18px;
}

@media (min-width: 640px) {
    .wp-banner {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: 30px 34px;
    }

    .wp-banner-count {
        align-self: center;
    }

    .wp-item-top {
        flex-direction: row;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
    }
}

@media (min-width: 900px) {
    .wp-range {
        max-width: 360px;
    }
}

@keyframes wpUp {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: none; }
}

@keyframes wpSpin {
    to { transform: rotate(360deg); }
}

@media (prefers-reduced-motion: reduce) {
    .wp *,
    .wp *::before,
    .wp *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>