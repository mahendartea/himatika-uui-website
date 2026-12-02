<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({ members: Array });

const search = ref('');
const divisionFilter = ref('all');
const sortKey = ref('name');
const sortDir = ref('asc');

const list = computed(() => props.members || []);

const divisionName = (m) => m.division?.name || 'BPH';

const divisions = computed(() => [...new Set(list.value.map(divisionName))].sort());

const num = (v) => Number(v) || 0;

const rate = (m) => {
    const total = num(m.hadir_count) + num(m.alfa_count);
    return total ? Math.round((num(m.hadir_count) / total) * 100) : null;
};

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    let rows = list.value.filter((m) => {
        if (divisionFilter.value !== 'all' && divisionName(m) !== divisionFilter.value) return false;
        if (!q) return true;
        return [m.name, divisionName(m), m.jabatan_detail].some((v) =>
            (v || '').toString().toLowerCase().includes(q)
        );
    });

    const dir = sortDir.value === 'asc' ? 1 : -1;
    const key = sortKey.value;
    rows = [...rows].sort((a, b) => {
        if (key === 'name') return dir * (a.name || '').localeCompare(b.name || '');
        if (key === 'rate') return dir * ((rate(a) ?? -1) - (rate(b) ?? -1));
        return dir * (num(a[key]) - num(b[key]));
    });
    return rows;
});

const setSort = (key) => {
    if (sortKey.value === key) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortDir.value = key === 'name' ? 'asc' : 'desc';
    }
};

const columns = [
    { key: 'name', label: 'Nama dan divisi' },
    { key: 'hadir_count', label: 'Rapat hadir' },
    { key: 'alfa_count', label: 'Rapat alfa' },
    { key: 'rate', label: 'Kehadiran' },
    { key: 'done_tasks_count', label: 'Tugas selesai' },
];

const initials = (name) =>
    (name || '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join('');

const rateClass = (r) => {
    if (r === null) return 'is-none';
    if (r >= 80) return 'is-good';
    if (r >= 50) return 'is-mid';
    return 'is-low';
};

/* ringkasan */
const totals = computed(() => ({
    members: list.value.length,
    hadir: list.value.reduce((s, m) => s + num(m.hadir_count), 0),
    alfa: list.value.reduce((s, m) => s + num(m.alfa_count), 0),
    tasks: list.value.reduce((s, m) => s + num(m.done_tasks_count), 0),
}));

const shown = reactive({ members: 0, hadir: 0, alfa: 0, tasks: 0 });
const animateKey = (key, to, duration = 900) => {
    const start = performance.now();
    const step = (now) => {
        const p = Math.min((now - start) / duration, 1);
        shown[key] = Math.round(to * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};
const runCounters = () => Object.keys(shown).forEach((k) => animateKey(k, totals.value[k]));
onMounted(runCounters);
watch(totals, runCounters);

const resetFilters = () => {
    search.value = '';
    divisionFilter.value = 'all';
};
</script>

<template>
    <Head title="Evaluasi Keaktifan Pengurus" />
    <DashboardLayout>
        <div class="ev">
            <!-- banner -->
            <section class="ev-banner">
                <div class="ev-shape"></div>
                <div class="ev-banner-text">
                    <h1>Rekap evaluasi keaktifan pengurus</h1>
                    <p>Pantau kehadiran rapat dan penyelesaian tugas setiap pengurus.</p>
                </div>
                <div class="ev-banner-stats">
                    <div>
                        <strong>{{ shown.members }}</strong>
                        <span>Pengurus</span>
                    </div>
                    <div>
                        <strong>{{ shown.hadir }}</strong>
                        <span>Total hadir</span>
                    </div>
                    <div>
                        <strong>{{ shown.alfa }}</strong>
                        <span>Total alfa</span>
                    </div>
                    <div>
                        <strong>{{ shown.tasks }}</strong>
                        <span>Tugas selesai</span>
                    </div>
                </div>
            </section>

            <!-- tabel -->
            <section class="ev-card">
                <div class="ev-toolbar">
                    <div class="ev-search">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari nama, divisi, jabatan"
                            aria-label="Cari pengurus"
                        />
                    </div>
                    <select v-model="divisionFilter" class="ev-select" aria-label="Filter divisi">
                        <option value="all">Semua divisi</option>
                        <option v-for="d in divisions" :key="d" :value="d">{{ d }}</option>
                    </select>
                    <p class="ev-count">{{ filtered.length }} dari {{ list.length }} pengurus</p>
                </div>

                <div class="ev-table-wrap">
                    <table class="ev-table">
                        <thead>
                            <tr>
                                <th
                                    v-for="c in columns"
                                    :key="c.key"
                                    :aria-sort="
                                        sortKey === c.key
                                            ? sortDir === 'asc'
                                                ? 'ascending'
                                                : 'descending'
                                            : 'none'
                                    "
                                >
                                    <button
                                        type="button"
                                        class="ev-sort"
                                        :class="{ 'is-active': sortKey === c.key }"
                                        @click="setSort(c.key)"
                                    >
                                        {{ c.label }}
                                        <svg
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                            :class="{ 'is-desc': sortKey === c.key && sortDir === 'desc' }"
                                        >
                                            <path d="m7 14 5-5 5 5" />
                                        </svg>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <TransitionGroup name="ev-row" tag="tbody">
                            <tr v-for="(m, i) in filtered" :key="m.id" :style="{ '--i': i }">
                                <td>
                                    <div class="ev-person">
                                        <div class="ev-avatar">{{ initials(m.name) }}</div>
                                        <div>
                                            <p class="ev-name">{{ m.name }}</p>
                                            <p class="ev-meta">
                                                {{ divisionName(m) }}
                                                <template v-if="m.jabatan_detail"> • {{ m.jabatan_detail }}</template>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="ev-badge ev-ok">{{ m.hadir_count }}x</span>
                                </td>
                                <td>
                                    <span class="ev-badge" :class="num(m.alfa_count) > 0 ? 'ev-bad' : 'ev-mute'">
                                        {{ m.alfa_count }}x
                                    </span>
                                </td>
                                <td>
                                    <div class="ev-rate" :class="rateClass(rate(m))">
                                        <div class="ev-bar" aria-hidden="true">
                                            <span :style="{ width: (rate(m) ?? 0) + '%' }"></span>
                                        </div>
                                        <strong>{{ rate(m) === null ? '-' : rate(m) + '%' }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="ev-badge ev-task">{{ m.done_tasks_count }} tugas</span>
                                </td>
                            </tr>
                        </TransitionGroup>
                    </table>
                </div>

                <div v-if="!filtered.length" class="ev-empty">
                    <div class="ev-empty-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                    </div>
                    <p v-if="list.length">Tidak ada pengurus yang cocok dengan filter.</p>
                    <p v-else>Belum ada data pengurus untuk dievaluasi.</p>
                    <button v-if="list.length" type="button" class="ev-reset" @click="resetFilters">
                        Reset filter
                    </button>
                </div>
            </section>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.ev {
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
    gap: 20px;
}

/* banner */
.ev-banner {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    flex-wrap: wrap;
    padding: 32px 36px;
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-950), var(--wine-800));
    animation: evIn 0.6s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ev-shape {
    position: absolute;
    right: -70px;
    top: -90px;
    width: 300px;
    height: 300px;
    border-radius: 38% 62% 55% 45%;
    background: rgba(255, 255, 255, 0.07);
    animation: evMorph 14s ease-in-out infinite;
}
.ev-banner-text,
.ev-banner-stats {
    position: relative;
    z-index: 1;
}
.ev-banner-text {
    max-width: 440px;
}
.ev-banner h1 {
    margin: 0 0 6px;
    font-size: clamp(1.4rem, 3vw, 1.9rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.2;
}
.ev-banner p {
    margin: 0;
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.75);
}
.ev-banner-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(92px, 1fr));
    gap: 12px;
}
.ev-banner-stats div {
    padding: 13px 16px;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 16px;
    backdrop-filter: blur(6px);
}
.ev-banner-stats strong {
    display: block;
    font-size: 1.55rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.ev-banner-stats span {
    font-size: 0.74rem;
    color: rgba(255, 255, 255, 0.72);
}

/* card */
.ev-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 14px 34px -26px rgba(75, 6, 30, 0.45);
    animation: evIn 0.6s 0.1s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ev-toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    padding: 20px 24px 8px;
}
.ev-search {
    position: relative;
    flex: 1;
    min-width: 220px;
    max-width: 320px;
}
.ev-search svg {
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
.ev-search input,
.ev-select {
    height: 40px;
    font: inherit;
    font-size: 0.85rem;
    color: var(--ink);
    background: var(--wine-50);
    border: 1.5px solid var(--line);
    border-radius: 999px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.ev-search input {
    width: 100%;
    padding: 0 14px 0 38px;
}
.ev-select {
    padding: 0 36px 0 16px;
    cursor: pointer;
}
.ev-search input:focus,
.ev-select:focus {
    border-color: var(--wine-700);
    box-shadow: 0 0 0 4px rgba(121, 13, 53, 0.12);
}
.ev-count {
    margin: 0 0 0 auto;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--muted);
}

/* tabel */
.ev-table-wrap {
    overflow-x: auto;
    padding: 6px 12px 14px;
}
.ev-table {
    width: 100%;
    min-width: 640px;
    border-collapse: separate;
    border-spacing: 0;
    text-align: left;
}
.ev-table th {
    padding: 6px 10px;
    border-bottom: 1px solid var(--line);
    white-space: nowrap;
}
.ev-sort {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 4px;
    font: inherit;
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--muted);
    background: none;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
    transition: color 0.2s;
}
.ev-sort:hover,
.ev-sort.is-active {
    color: var(--wine-700);
}
.ev-sort svg {
    width: 15px;
    height: 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.4;
    stroke-linecap: round;
    stroke-linejoin: round;
    opacity: 0;
    transition: opacity 0.2s, transform 0.25s;
}
.ev-sort.is-active svg {
    opacity: 1;
}
.ev-sort svg.is-desc {
    transform: rotate(180deg);
}
.ev-table td {
    padding: 13px 14px;
    font-size: 0.88rem;
    border-bottom: 1px solid #f6eaf0;
    vertical-align: middle;
    transition: background 0.2s;
}
.ev-table tbody tr {
    animation: evIn 0.5s calc(var(--i) * 0.04s + 0.2s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ev-table tbody tr:hover td {
    background: var(--wine-50);
}
.ev-table tbody tr:last-child td {
    border-bottom: 0;
}

.ev-person {
    display: flex;
    align-items: center;
    gap: 12px;
}
.ev-avatar {
    flex-shrink: 0;
    display: grid;
    place-items: center;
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
tr:hover .ev-avatar {
    transform: rotate(-6deg) scale(1.06);
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
}
.ev-name {
    margin: 0;
    font-weight: 800;
    color: var(--wine-900);
}
.ev-meta {
    margin: 2px 0 0;
    font-size: 0.76rem;
    color: var(--muted);
}
.ev-badge {
    display: inline-block;
    min-width: 46px;
    padding: 4px 12px;
    font-size: 0.78rem;
    font-weight: 800;
    text-align: center;
    border-radius: 999px;
    white-space: nowrap;
}
.ev-ok {
    color: #4f1414;
    background: #dff5ea;
}
.ev-bad {
    color: #c2255c;
    background: #fdecf2;
}
.ev-mute {
    color: var(--muted);
    background: #f7eef2;
}
.ev-task {
    color: var(--wine-700);
    background: var(--wine-100);
}

.ev-rate {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 150px;
}
.ev-bar {
    flex: 1;
    height: 7px;
    overflow: hidden;
    background: #f5e9ef;
    border-radius: 999px;
}
.ev-bar span {
    display: block;
    height: 100%;
    border-radius: inherit;
    transform-origin: left;
    animation: evGrow 1s 0.5s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.ev-rate strong {
    min-width: 40px;
    font-size: 0.82rem;
    font-weight: 800;
}
.is-good .ev-bar span {
    background: linear-gradient(90deg, #2f9e6b, #51cf9a);
}
.is-good strong {
    color: #1f7a52;
}
.is-mid .ev-bar span {
    background: linear-gradient(90deg, #e08a12, #f4b942);
}
.is-mid strong {
    color: #a5600b;
}
.is-low .ev-bar span {
    background: linear-gradient(90deg, #c2255c, #e64980);
}
.is-low strong {
    color: #c2255c;
}
.is-none strong {
    color: var(--muted);
}

/* transisi baris */
.ev-row-enter-active,
.ev-row-leave-active {
    transition: opacity 0.3s;
}
.ev-row-enter-from,
.ev-row-leave-to {
    opacity: 0;
}

/* kosong */
.ev-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 34px 20px 44px;
    text-align: center;
    font-size: 0.9rem;
    color: var(--muted);
}
.ev-empty p {
    margin: 0;
}
.ev-empty-icon {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    background: var(--wine-100);
    border-radius: 18px;
}
.ev-empty-icon svg {
    width: 26px;
    height: 26px;
    fill: none;
    stroke: var(--wine-700);
    stroke-width: 2;
    stroke-linecap: round;
}
.ev-reset {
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
.ev-reset:hover {
    color: #fff;
    background: var(--wine-700);
}
.ev-sort:focus-visible,
.ev-reset:focus-visible {
    outline: 3px solid rgba(155, 19, 70, 0.4);
    outline-offset: 2px;
}

@keyframes evIn {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes evGrow {
    from {
        transform: scaleX(0);
    }
    to {
        transform: scaleX(1);
    }
}
@keyframes evMorph {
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

@media (max-width: 900px) {
    .ev-banner-stats {
        width: 100%;
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 560px) {
    .ev-banner {
        padding: 26px 22px;
    }
    .ev-toolbar {
        padding: 18px 16px 6px;
    }
    .ev-search {
        max-width: none;
        min-width: 100%;
    }
    .ev-select {
        flex: 1;
    }
    .ev-count {
        margin: 0;
        width: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .ev *,
    .ev *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>