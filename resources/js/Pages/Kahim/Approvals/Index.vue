<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    programs: { type: Array, default: () => [] },
    divisions: { type: Array, default: () => [] },
});

const tabs = [
    { key: 'all', label: 'Semua' },
    { key: 'pending', label: 'Menunggu' },
    { key: 'approved', label: 'Disetujui' },
    { key: 'revision', label: 'Revisi' },
    { key: 'rejected', label: 'Ditolak' },
];

const statusMeta = {
    pending: { label: 'Menunggu', cls: 'is-pending' },
    approved: { label: 'Disetujui', cls: 'is-approved' },
    revision: { label: 'Revisi', cls: 'is-revision' },
    rejected: { label: 'Ditolak', cls: 'is-rejected' },
};

// approved dan completed sama-sama dihitung "Disetujui"; status lain yang tidak dikenal dianggap "Menunggu"
const group = (status) => {
    if (status === 'approved' || status === 'completed') return 'approved';
    if (status === 'revision') return 'revision';
    if (status === 'rejected') return 'rejected';
    return 'pending';
};

const initialDivision = typeof window !== 'undefined'
    ? new URLSearchParams(window.location.search).get('division') || 'all'
    : 'all';

const activeTab = ref('all');
const selectedDivision = ref(initialDivision);
const search = ref('');
const notes = reactive({});

const divisionOptions = computed(() => {
    if (props.divisions.length) return props.divisions;
    const map = new Map();
    props.programs.forEach((prog) => {
        if (prog.division?.id && prog.division?.name) {
            map.set(prog.division.id, prog.division);
        }
    });
    return Array.from(map.values()).sort((a, b) => a.name.localeCompare(b.name));
});

const programsByDivision = computed(() => {
    if (selectedDivision.value === 'all') return props.programs;
    return props.programs.filter((prog) => String(prog.division_id ?? prog.division?.id ?? '') === String(selectedDivision.value));
});

const counts = computed(() => {
    const result = { all: programsByDivision.value.length, pending: 0, approved: 0, revision: 0, rejected: 0 };
    programsByDivision.value.forEach((prog) => {
        result[group(prog.status)] += 1;
    });
    return result;
});

const filtered = computed(() => {
    const query = search.value.trim().toLowerCase();

    return programsByDivision.value.filter((prog) => {
        if (activeTab.value !== 'all' && group(prog.status) !== activeTab.value) return false;
        if (!query) return true;

        return [prog.title, prog.description, prog.division?.name, prog.pic?.name]
            .filter(Boolean)
            .some((text) => String(text).toLowerCase().includes(query));
    });
});

// ---------- keputusan ----------

const form = useForm({
    status: 'approved',
    approval_note: '',
});

const activeId = ref(null);
const pendingStatus = ref(null);
const errorId = ref(null);

const errorMessage = computed(() => Object.values(form.errors)[0] ?? '');

const decide = (prog, status) => {
    if (form.processing) return;

    activeId.value = prog.id;
    pendingStatus.value = status;
    errorId.value = prog.id;

    form.clearErrors();
    form.status = status;
    form.approval_note = (notes[prog.id] || '').trim();

    form.transform((data) => ({
        ...data,
        _method: 'patch',
    })).post(route('kahim.approvals.decide', prog.id), {
        preserveScroll: true,
        onSuccess: () => {
            delete notes[prog.id];
            errorId.value = null;
        },
        onFinish: () => {
            activeId.value = null;
            pendingStatus.value = null;
        },
    });
};

const isBusy = (prog, status) => form.processing && activeId.value === prog.id && pendingStatus.value === status;
</script>

<template>
    <Head title="Approval Program Kerja" />

    <DashboardLayout>
        <div class="ap space-y-5">
            <!-- Banner -->
            <section class="ap-banner ap-in" style="--i: 0">
                <svg class="ap-banner-deco" viewBox="0 0 220 220" aria-hidden="true">
                    <g fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">
                        <rect x="60" y="20" width="70" height="70" rx="22" transform="rotate(45 95 55)" />
                        <rect x="110" y="20" width="70" height="70" rx="22" transform="rotate(45 145 55)" />
                        <rect x="60" y="70" width="70" height="70" rx="22" transform="rotate(45 95 105)" />
                        <rect x="110" y="70" width="70" height="70" rx="22" transform="rotate(45 145 105)" />
                    </g>
                </svg>

                <div class="ap-banner-text">
                    <span class="ap-eyebrow">Kahim</span>
                    <h1>Approval Program Kerja Divisi</h1>
                    <p>Tinjau pengajuan proker dari setiap divisi, lalu setujui, minta revisi, atau tolak.</p>
                </div>

                <div class="ap-banner-stats">
                    <div>
                        <strong>{{ counts.pending }}</strong>
                        <span>Menunggu</span>
                    </div>
                    <div>
                        <strong>{{ counts.all }}</strong>
                        <span>Total proker</span>
                    </div>
                </div>
            </section>

            <!-- Filter dan pencarian -->
            <section class="ap-toolbar ap-in" style="--i: 1">
                <div class="ap-tabs" role="tablist" aria-label="Filter status proker">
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

                <div class="ap-controls">
                    <select v-model="selectedDivision" class="ap-select" aria-label="Filter berdasarkan divisi">
                        <option value="all">Semua Divisi</option>
                        <option v-for="div in divisionOptions" :key="div.id" :value="String(div.id)">
                            {{ div.name }}
                        </option>
                    </select>

                    <label class="ap-search">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                        <input v-model="search" type="search" placeholder="Cari judul, divisi, atau PIC" aria-label="Cari proker" />
                    </label>
                </div>
            </section>

            <!-- Daftar proker -->
            <div class="space-y-4">
                <article
                    v-for="(prog, index) in filtered"
                    :key="prog.id"
                    class="ap-card ap-in"
                    :style="{ '--i': Math.min(index, 6) + 2 }"
                >
                    <div class="ap-card-top">
                        <div class="min-w-0">
                            <span class="ap-chip">{{ prog.division?.name || 'Divisi' }}</span>
                            <h2>{{ prog.title }}</h2>
                            <p class="ap-meta">
                                PIC: {{ prog.pic?.name || '-' }} • Target: {{ $formatTanggal(prog.target_date) }}
                            </p>
                            <p v-if="prog.description" class="ap-desc">{{ prog.description }}</p>
                        </div>

                        <div class="ap-status-wrap">
                            <span class="ap-status" :class="statusMeta[group(prog.status)].cls">
                                {{ statusMeta[group(prog.status)].label }}
                            </span>
                            <p v-if="prog.approver" class="ap-by">
                                Diputuskan oleh {{ prog.approver.name }} ({{ prog.approver.role }})
                            </p>
                        </div>
                    </div>

                    <div v-if="group(prog.status) === 'pending'" class="ap-actions">
                        <input
                            v-model="notes[prog.id]"
                            type="text"
                            class="ap-note"
                            placeholder="Catatan keputusan / revisi (opsional)"
                            :disabled="form.processing"
                            :aria-label="`Catatan untuk ${prog.title}`"
                        />

                        <div class="ap-buttons">
                            <button type="button" class="ap-btn ap-btn-approve" :disabled="form.processing" @click="decide(prog, 'approved')">
                                {{ isBusy(prog, 'approved') ? 'Memproses...' : 'ACC Proker' }}
                            </button>
                            <button type="button" class="ap-btn ap-btn-revision" :disabled="form.processing" @click="decide(prog, 'revision')">
                                {{ isBusy(prog, 'revision') ? 'Memproses...' : 'Minta Revisi' }}
                            </button>
                            <button type="button" class="ap-btn ap-btn-reject" :disabled="form.processing" @click="decide(prog, 'rejected')">
                                {{ isBusy(prog, 'rejected') ? 'Memproses...' : 'Tolak' }}
                            </button>
                        </div>
                    </div>

                    <p v-else-if="prog.approval_note" class="ap-meta" style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #f3e3ea;">
                        <strong>Catatan Kahim:</strong> {{ prog.approval_note }}
                    </p>

                    <p v-if="errorId === prog.id && errorMessage" class="ap-error" role="alert">{{ errorMessage }}</p>
                </article>

                <div v-if="!programs.length" class="ap-empty">
                    Belum ada pengajuan program kerja dari divisi.
                </div>
                <div v-else-if="!filtered.length" class="ap-empty">
                    Tidak ada proker yang cocok dengan filter atau pencarianmu.
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.ap {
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

.ap-in {
    animation: apUp 0.7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 60ms);
}

/* ---------- banner ---------- */
.ap-banner {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 26px;
    overflow: hidden;
    color: #fff;
    background: linear-gradient(120deg, var(--wine-950), var(--wine-700) 70%, var(--wine-500));
    border-radius: 22px;
    box-shadow: 0 24px 50px -28px rgba(75, 6, 30, 0.7);
}

.ap-banner-deco {
    position: absolute;
    top: -40px;
    right: -30px;
    width: 220px;
    color: rgba(255, 255, 255, 0.13);
    pointer-events: none;
}

.ap-banner-text {
    position: relative;
    z-index: 1;
    max-width: 58ch;
}

.ap-eyebrow {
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

.ap-banner h1 {
    margin: 0;
    font-size: clamp(1.25rem, 2.6vw, 1.75rem);
    font-weight: 800;
    line-height: 1.25;
}

.ap-banner p {
    margin: 8px 0 0;
    font-size: 0.88rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.78);
}

.ap-banner-stats {
    position: relative;
    z-index: 1;
    display: flex;
    gap: 12px;
}

.ap-banner-stats div {
    min-width: 108px;
    padding: 12px 18px;
    text-align: center;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 14px;
    backdrop-filter: blur(6px);
}

.ap-banner-stats strong {
    display: block;
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.ap-banner-stats span {
    display: block;
    margin-top: 3px;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--pink-200);
}

/* ---------- toolbar ---------- */
.ap-toolbar {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.ap-tabs {
    display: flex;
    gap: 8px;
    padding-bottom: 4px;
    overflow-x: auto;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
}

.ap-tabs::-webkit-scrollbar {
    display: none;
}

.ap-tabs button {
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

.ap-tabs button:hover {
    border-color: #dcaec3;
    transform: translateY(-2px);
}

.ap-tabs button span {
    min-width: 22px;
    padding: 1px 7px;
    font-size: 0.7rem;
    font-weight: 800;
    text-align: center;
    color: var(--wine-700);
    background: var(--pink-100);
    border-radius: 999px;
}

.ap-tabs button.active {
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    border-color: transparent;
}

.ap-tabs button.active span {
    color: #fff;
    background: rgba(255, 255, 255, 0.22);
}

.ap-controls {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.ap-select {
    height: 44px;
    padding: 0 36px 0 14px;
    font: inherit;
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--wine-700);
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 12px;
    outline: none;
    cursor: pointer;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.ap-select:focus {
    border-color: var(--wine-500);
    box-shadow: 0 0 0 4px rgba(167, 44, 91, 0.12);
}

.ap-search {
    position: relative;
    display: block;
}

.ap-search svg {
    position: absolute;
    top: 50%;
    left: 14px;
    width: 18px;
    height: 18px;
    fill: none;
    stroke: var(--wine-700);
    stroke-width: 2;
    stroke-linecap: round;
    transform: translateY(-50%);
    pointer-events: none;
}

.ap-search input {
    width: 100%;
    height: 44px;
    padding: 0 14px 0 42px;
    font: inherit;
    font-size: 0.85rem;
    color: var(--ink);
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 12px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.ap-search input:focus {
    border-color: var(--wine-500);
    box-shadow: 0 0 0 4px rgba(167, 44, 91, 0.12);
}

/* ---------- kartu proker ---------- */
.ap-card {
    padding: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.ap-card:hover {
    border-color: #e3bfd0;
    box-shadow: 0 20px 40px -26px rgba(75, 6, 30, 0.35);
}

.ap-card-top {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.ap-chip {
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

.ap-card h2 {
    margin: 10px 0 0;
    font-size: 1.05rem;
    font-weight: 800;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.ap-meta {
    margin: 5px 0 0;
    font-size: 0.76rem;
    color: var(--muted);
}

.ap-desc {
    margin: 10px 0 0;
    font-size: 0.86rem;
    line-height: 1.65;
    color: #5d4453;
    overflow-wrap: anywhere;
}

.ap-status-wrap {
    flex-shrink: 0;
}

.ap-status {
    display: inline-block;
    padding: 5px 14px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    border-radius: 999px;
}

.ap-status.is-pending { color: #92400e; background: #fef3c7; }
.ap-status.is-approved { color: #065f46; background: #d1fae5; }
.ap-status.is-revision { color: #9a3412; background: #ffedd5; }
.ap-status.is-rejected { color: #9f1239; background: #ffe4e6; }

.ap-by {
    margin: 6px 0 0;
    font-size: 0.72rem;
    color: var(--muted);
}

/* ---------- aksi ---------- */
.ap-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid #f3e3ea;
}

.ap-note {
    width: 100%;
    height: 44px;
    padding: 0 14px;
    font: inherit;
    font-size: 0.85rem;
    color: var(--ink);
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 12px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}

.ap-note:focus {
    background: #fff;
    border-color: var(--wine-500);
    box-shadow: 0 0 0 4px rgba(167, 44, 91, 0.12);
}

.ap-note:disabled {
    opacity: 0.6;
}

.ap-note::placeholder {
    color: #b898a8;
}

.ap-buttons {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.ap-btn {
    min-height: 44px;
    padding: 10px 18px;
    font: inherit;
    font-size: 0.82rem;
    font-weight: 700;
    color: #fff;
    border: 0;
    border-radius: 12px;
    cursor: pointer;
    transition: transform 0.3s var(--ease), box-shadow 0.3s, opacity 0.2s;
}

.ap-btn:hover:not(:disabled) {
    transform: translateY(-2px);
}

.ap-btn:active:not(:disabled) {
    transform: translateY(0) scale(0.98);
}

.ap-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.ap-btn-approve {
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    box-shadow: 0 12px 22px -14px rgba(121, 13, 53, 0.9);
}

.ap-btn-revision {
    color: #9a3412;
    background: #ffedd5;
}

.ap-btn-reject {
    color: #9f1239;
    background: #ffe4e6;
}

.ap-error {
    margin: 12px 0 0;
    padding: 10px 14px;
    font-size: 0.8rem;
    font-weight: 600;
    color: #9f1239;
    background: #fff1f3;
    border: 1px solid #fecdd6;
    border-radius: 10px;
}

.ap-empty {
    padding: 44px 20px;
    font-size: 0.85rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed #e3c3d3;
    border-radius: 18px;
}

@media (min-width: 640px) {
    .ap-banner {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: 30px 34px;
    }

    .ap-controls {
        flex-direction: row;
        align-items: center;
    }

    .ap-select {
        min-width: 190px;
        flex-shrink: 0;
    }

    .ap-search {
        flex: 1;
    }

    .ap-card-top {
        flex-direction: row;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
    }

    .ap-status-wrap {
        text-align: right;
        max-width: 240px;
    }
}

@media (min-width: 1024px) {
    .ap-toolbar {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }

    .ap-search {
        width: 250px;
    }
}

@media (min-width: 900px) {
    .ap-actions {
        flex-direction: row;
        align-items: center;
    }

    .ap-note {
        flex: 1;
    }

    .ap-buttons {
        flex-direction: row;
        flex-shrink: 0;
    }
}

@keyframes apUp {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: none; }
}

@media (prefers-reduced-motion: reduce) {
    .ap *,
    .ap *::before,
    .ap *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>