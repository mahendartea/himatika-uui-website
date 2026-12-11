<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({ divisions: Array });

const form = useForm({ name: '', description: '' });
const search = ref('');
const target = ref(null);
const deleting = ref(false);

const submit = () => {
    form.post(route('superadmin.divisions.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const askRemove = (div) => {
    target.value = div;
};

const closeDialog = () => {
    if (deleting.value) return;
    target.value = null;
};

const confirmRemove = () => {
    if (!target.value) return;
    deleting.value = true;
    router.post(
        route('superadmin.divisions.destroy', target.value.id),
        { _method: 'delete' },
        {
            preserveScroll: true,
            onFinish: () => {
                deleting.value = false;
                target.value = null;
            },
        }
    );
};

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.divisions || [];
    return (props.divisions || []).filter((d) =>
        [d.name, d.slug, d.description].some((v) => (v || '').toString().toLowerCase().includes(q))
    );
});

const totalMembers = computed(() =>
    (props.divisions || []).reduce((sum, d) => sum + (Number(d.users_count) || 0), 0)
);
const maxMembers = computed(() =>
    Math.max(1, ...(props.divisions || []).map((d) => Number(d.users_count) || 0))
);
const barWidth = (d) => `${Math.round(((Number(d.users_count) || 0) / maxMembers.value) * 100)}%`;

const initials = (name) =>
    (name || '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join('');

/* hitung naik */
const countDivisi = ref(0);
const countAnggota = ref(0);
const animateCount = (refVal, to, duration = 900) => {
    const start = performance.now();
    const step = (now) => {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        refVal.value = Math.round(to * eased);
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};

onMounted(() => {
    animateCount(countDivisi, (props.divisions || []).length);
    animateCount(countAnggota, totalMembers.value);
    window.addEventListener('keydown', onKey);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
});

watch(
    () => (props.divisions || []).length,
    (n) => animateCount(countDivisi, n, 500)
);
watch(totalMembers, (n) => animateCount(countAnggota, n, 500));

const onKey = (e) => {
    if (e.key === 'Escape') closeDialog();
};
watch(target, (v) => {
    document.body.style.overflow = v ? 'hidden' : '';
});
</script>

<template>
    <Head title="Master Divisi" />
    <DashboardLayout>
        <div class="dv">
            <!-- banner -->
            <section class="dv-banner">
                <div class="dv-banner-shape"></div>
                <div class="dv-banner-text">
                    <h1>Master divisi</h1>
                    <p>Kelola divisi HIMATIKA beserta jumlah anggotanya.</p>
                </div>
                <div class="dv-banner-stats">
                    <div>
                        <strong>{{ countDivisi }}</strong>
                        <span>Divisi</span>
                    </div>
                    <div>
                        <strong>{{ countAnggota }}</strong>
                        <span>Anggota</span>
                    </div>
                </div>
            </section>

            <!-- form tambah -->
            <form class="dv-card dv-form" @submit.prevent="submit">
                <div class="dv-card-head">
                    <h2>Tambah divisi</h2>
                </div>
                <div class="dv-form-grid">
                    <div class="dv-field">
                        <label for="dv-name">Nama divisi</label>
                        <input
                            id="dv-name"
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Contoh: Multimedia"
                            :class="{ 'is-error': form.errors.name }"
                        />
                        <Transition name="dv-err">
                            <p v-if="form.errors.name" class="dv-error">{{ form.errors.name }}</p>
                        </Transition>
                    </div>
                    <div class="dv-field">
                        <label for="dv-desc">Deskripsi singkat</label>
                        <input
                            id="dv-desc"
                            v-model="form.description"
                            type="text"
                            placeholder="Tugas utama divisi"
                            :class="{ 'is-error': form.errors.description }"
                        />
                        <Transition name="dv-err">
                            <p v-if="form.errors.description" class="dv-error">
                                {{ form.errors.description }}
                            </p>
                        </Transition>
                    </div>
                    <button type="submit" class="dv-btn" :disabled="form.processing">
                        <span v-if="form.processing" class="dv-spinner"></span>
                        {{ form.processing ? 'Menyimpan' : 'Tambah divisi' }}
                    </button>
                </div>
            </form>

            <!-- daftar -->
            <section class="dv-card">
                <div class="dv-card-head dv-list-head">
                    <h2>Daftar divisi</h2>
                    <div class="dv-search">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari divisi"
                            aria-label="Cari divisi"
                        />
                    </div>
                </div>

                <TransitionGroup name="dv-row" tag="ul" class="dv-list">
                    <li
                        v-for="(div, i) in filtered"
                        :key="div.id"
                        class="dv-item"
                        :style="{ '--i': i }"
                    >
                        <div class="dv-avatar">{{ initials(div.name) }}</div>
                        <div class="dv-info">
                            <p class="dv-name">
                                {{ div.name }}
                                <span class="dv-slug">{{ div.slug }}</span>
                            </p>
                            <p class="dv-desc">{{ div.description || 'Belum ada deskripsi.' }}</p>
                            <div class="dv-bar" aria-hidden="true">
                                <span :style="{ width: barWidth(div) }"></span>
                            </div>
                        </div>
                        <div class="dv-count">
                            <strong>{{ div.users_count }}</strong>
                            <span>anggota</span>
                        </div>
                        <button
                            v-if="div.slug !== 'kominfo'"
                            type="button"
                            class="dv-del"
                            @click="askRemove(div)"
                        >
                            Hapus
                        </button>
                        <span v-else class="dv-locked">Divisi inti</span>
                    </li>
                </TransitionGroup>

                <div v-if="!filtered.length" class="dv-empty">
                    <div class="dv-empty-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                    </div>
                    <p v-if="search">Tidak ada divisi yang cocok dengan "{{ search }}".</p>
                    <p v-else>Belum ada divisi. Tambahkan lewat form di atas.</p>
                    <button v-if="search" type="button" class="dv-reset" @click="search = ''">
                        Reset pencarian
                    </button>
                </div>
            </section>
        </div>

        <!-- dialog hapus -->
        <Transition name="dv-modal">
            <div v-if="target" class="dv-overlay" @click.self="closeDialog">
                <div class="dv-dialog" role="alertdialog" aria-modal="true">
                    <div class="dv-dialog-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 6h18" />
                            <path d="M8 6V4h8v2" />
                            <path d="M6 6l1 14h10l1-14" />
                        </svg>
                    </div>
                    <h3>Hapus divisi {{ target.name }}?</h3>
                    <p>
                        Divisi ini memiliki {{ target.users_count }} anggota. Tindakan ini tidak bisa
                        dibatalkan.
                    </p>
                    <div class="dv-dialog-actions">
                        <button type="button" class="dv-ghost" :disabled="deleting" @click="closeDialog">
                            Batal
                        </button>
                        <button type="button" class="dv-danger" :disabled="deleting" @click="confirmRemove">
                            <span v-if="deleting" class="dv-spinner"></span>
                            {{ deleting ? 'Menghapus' : 'Ya, hapus' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </DashboardLayout>
</template>

<style scoped>
.dv {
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
    gap: 22px;
}

/* banner */
.dv-banner {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    flex-wrap: wrap;
    padding: 34px 36px;
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-950), var(--wine-800));
    animation: dvIn 0.6s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.dv-banner-shape {
    position: absolute;
    right: -70px;
    top: -90px;
    width: 300px;
    height: 300px;
    border-radius: 38% 62% 55% 45%;
    background: rgba(255, 255, 255, 0.07);
    animation: dvMorph 14s ease-in-out infinite;
}
.dv-banner-text,
.dv-banner-stats {
    position: relative;
    z-index: 1;
}
.dv-banner h1 {
    margin: 0 0 6px;
    font-size: clamp(1.5rem, 3vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.02em;
}
.dv-banner p {
    margin: 0;
    color: rgba(255, 255, 255, 0.75);
    font-size: 0.92rem;
}
.dv-banner-stats {
    display: flex;
    gap: 14px;
}
.dv-banner-stats div {
    min-width: 108px;
    padding: 14px 18px;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.14);
    backdrop-filter: blur(6px);
}
.dv-banner-stats strong {
    display: block;
    font-size: 1.7rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.dv-banner-stats span {
    font-size: 0.78rem;
    color: rgba(255, 255, 255, 0.7);
}

/* card */
.dv-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 14px 34px -26px rgba(75, 6, 30, 0.45);
    animation: dvIn 0.6s 0.1s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.dv-card-head {
    padding: 20px 24px 0;
}
.dv-card-head h2 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--wine-900);
}

/* form */
.dv-form-grid {
    display: grid;
    grid-template-columns: 1fr 1.4fr auto;
    gap: 14px;
    align-items: start;
    padding: 18px 24px 24px;
}
.dv-field label {
    display: block;
    margin-bottom: 6px;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--muted);
}
.dv-field input {
    width: 100%;
    height: 44px;
    padding: 0 14px;
    font: inherit;
    font-size: 0.9rem;
    color: var(--ink);
    background: var(--wine-50);
    border: 1.5px solid var(--line);
    border-radius: 12px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.dv-field input::placeholder {
    color: #b9a3ae;
}
.dv-field input:focus {
    background: #fff;
    border-color: var(--wine-700);
    box-shadow: 0 0 0 4px rgba(121, 13, 53, 0.12);
}
.dv-field input.is-error {
    border-color: #d6336c;
    animation: dvShake 0.4s;
}
.dv-error {
    margin: 6px 2px 0;
    font-size: 0.78rem;
    color: #c2255c;
}

.dv-btn {
    position: relative;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 44px;
    margin-top: 23px;
    padding: 0 24px;
    font: inherit;
    font-size: 0.88rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
    border: 0;
    border-radius: 12px;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s, opacity 0.2s;
    box-shadow: 0 10px 22px -12px rgba(121, 13, 53, 0.8);
}
.dv-btn::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, 0.35) 50%, transparent 70%);
    transform: translateX(-120%);
}
.dv-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 16px 26px -12px rgba(121, 13, 53, 0.9);
}
.dv-btn:hover:not(:disabled)::after {
    transform: translateX(120%);
    transition: transform 0.7s;
}
.dv-btn:active:not(:disabled) {
    transform: translateY(0);
}
.dv-btn:disabled {
    opacity: 0.7;
    cursor: wait;
}
.dv-btn:focus-visible,
.dv-del:focus-visible,
.dv-reset:focus-visible,
.dv-ghost:focus-visible,
.dv-danger:focus-visible {
    outline: 3px solid rgba(155, 19, 70, 0.4);
    outline-offset: 2px;
}

/* list */
.dv-list-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
}
.dv-search {
    position: relative;
    width: min(280px, 100%);
}
.dv-search svg {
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
.dv-search input {
    width: 100%;
    height: 40px;
    padding: 0 14px 0 38px;
    font: inherit;
    font-size: 0.86rem;
    background: var(--wine-50);
    border: 1.5px solid var(--line);
    border-radius: 999px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.dv-search input:focus {
    border-color: var(--wine-700);
    box-shadow: 0 0 0 4px rgba(121, 13, 53, 0.12);
}

.dv-list {
    list-style: none;
    margin: 14px 0 0;
    padding: 0 12px 12px;
    position: relative;
}
.dv-item {
    display: grid;
    grid-template-columns: auto 1fr auto auto;
    align-items: center;
    gap: 16px;
    padding: 14px 12px;
    border-radius: 14px;
    transition: background 0.2s, transform 0.25s;
    animation: dvIn 0.5s calc(var(--i) * 0.05s + 0.15s) cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.dv-item + .dv-item {
    border-top: 1px solid #f6eaf0;
}
.dv-item:hover {
    background: var(--wine-50);
    transform: translateX(4px);
}
.dv-avatar {
    display: grid;
    place-items: center;
    width: 46px;
    height: 46px;
    font-size: 0.9rem;
    font-weight: 800;
    color: var(--wine-700);
    background: linear-gradient(135deg, var(--wine-100), #fff);
    border: 1px solid var(--line);
    border-radius: 14px;
    transition: transform 0.3s, background 0.3s, color 0.3s;
}
.dv-item:hover .dv-avatar {
    transform: rotate(-6deg) scale(1.05);
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
}
.dv-info {
    min-width: 0;
}
.dv-name {
    margin: 0;
    font-size: 0.95rem;
    font-weight: 800;
    color: var(--wine-900);
}
.dv-slug {
    margin-left: 8px;
    padding: 2px 9px;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--muted);
    background: #f7eef2;
    border-radius: 999px;
    vertical-align: middle;
}
.dv-desc {
    margin: 3px 0 8px;
    font-size: 0.82rem;
    color: var(--muted);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.dv-bar {
    height: 5px;
    background: #f5e9ef;
    border-radius: 999px;
    overflow: hidden;
    max-width: 320px;
}
.dv-bar span {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, var(--wine-700), #d6336c);
    transform-origin: left;
    animation: dvGrow 1s 0.3s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.dv-count {
    text-align: right;
    min-width: 70px;
}
.dv-count strong {
    display: block;
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.1;
    color: var(--wine-800);
}
.dv-count span {
    font-size: 0.74rem;
    color: var(--muted);
}
.dv-del {
    padding: 8px 16px;
    font: inherit;
    font-size: 0.78rem;
    font-weight: 700;
    color: #c2255c;
    background: #fdecf2;
    border: 0;
    border-radius: 10px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s, transform 0.2s;
}
.dv-del:hover {
    color: #fff;
    background: #c2255c;
    transform: translateY(-1px);
}
.dv-locked {
    padding: 8px 14px;
    font-size: 0.74rem;
    font-weight: 600;
    color: var(--muted);
    background: #f7eef2;
    border-radius: 10px;
}

/* list transitions */
.dv-row-enter-active,
.dv-row-leave-active {
    transition: opacity 0.3s, transform 0.3s;
}
.dv-row-leave-active {
    position: absolute;
    width: calc(100% - 24px);
}
.dv-row-move {
    transition: transform 0.3s;
}
.dv-row-enter-from,
.dv-row-leave-to {
    opacity: 0;
    transform: translateX(-16px);
}

/* empty */
.dv-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 40px 20px 46px;
    text-align: center;
    color: var(--muted);
    font-size: 0.9rem;
}
.dv-empty p {
    margin: 0;
}
.dv-empty-icon {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    background: var(--wine-100);
    border-radius: 18px;
}
.dv-empty-icon svg {
    width: 26px;
    height: 26px;
    fill: none;
    stroke: var(--wine-700);
    stroke-width: 2;
    stroke-linecap: round;
}
.dv-reset {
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
.dv-reset:hover {
    color: #fff;
    background: var(--wine-700);
}

/* dialog */
.dv-overlay {
    position: fixed;
    inset: 0;
    z-index: 100;
    display: grid;
    place-items: center;
    padding: 20px;
    background: rgba(30, 2, 12, 0.55);
    backdrop-filter: blur(4px);
}
.dv-dialog {
    width: min(420px, 100%);
    padding: 28px 26px 24px;
    text-align: center;
    background: #fff;
    border-radius: 22px;
    box-shadow: 0 30px 70px -20px rgba(30, 2, 12, 0.6);
}
.dv-dialog-icon {
    display: grid;
    place-items: center;
    width: 56px;
    height: 56px;
    margin: 0 auto 14px;
    background: #fdecf2;
    border-radius: 18px;
}
.dv-dialog-icon svg {
    width: 26px;
    height: 26px;
    fill: none;
    stroke: #c2255c;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dv-dialog h3 {
    margin: 0 0 8px;
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--wine-900);
}
.dv-dialog p {
    margin: 0 0 22px;
    font-size: 0.88rem;
    line-height: 1.6;
    color: var(--muted);
}
.dv-dialog-actions {
    display: flex;
    gap: 10px;
}
.dv-ghost,
.dv-danger {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 44px;
    font: inherit;
    font-size: 0.86rem;
    font-weight: 700;
    border: 0;
    border-radius: 12px;
    cursor: pointer;
    transition: transform 0.2s, background 0.2s;
}
.dv-ghost {
    color: var(--wine-800);
    background: #f7eef2;
}
.dv-ghost:hover:not(:disabled) {
    background: var(--wine-100);
}
.dv-danger {
    color: #fff;
    background: #c2255c;
}
.dv-danger:hover:not(:disabled) {
    background: #a61e4d;
    transform: translateY(-1px);
}
.dv-ghost:disabled,
.dv-danger:disabled {
    opacity: 0.7;
    cursor: wait;
}

.dv-modal-enter-active,
.dv-modal-leave-active {
    transition: opacity 0.25s;
}
.dv-modal-enter-active .dv-dialog,
.dv-modal-leave-active .dv-dialog {
    transition: transform 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.dv-modal-enter-from,
.dv-modal-leave-to {
    opacity: 0;
}
.dv-modal-enter-from .dv-dialog,
.dv-modal-leave-to .dv-dialog {
    transform: translateY(18px) scale(0.95);
}

.dv-err-enter-active,
.dv-err-leave-active {
    transition: opacity 0.25s, transform 0.25s;
}
.dv-err-enter-from,
.dv-err-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}

.dv-spinner {
    width: 15px;
    height: 15px;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-top-color: #fff;
    border-radius: 50%;
    animation: dvSpin 0.7s linear infinite;
}

@keyframes dvIn {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes dvGrow {
    from {
        transform: scaleX(0);
    }
    to {
        transform: scaleX(1);
    }
}
@keyframes dvMorph {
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
@keyframes dvShake {
    20%,
    60% {
        transform: translateX(-5px);
    }
    40%,
    80% {
        transform: translateX(5px);
    }
}
@keyframes dvSpin {
    to {
        transform: rotate(360deg);
    }
}

/* responsif */
@media (max-width: 820px) {
    .dv-form-grid {
        grid-template-columns: 1fr;
    }
    .dv-btn {
        margin-top: 4px;
        width: 100%;
    }
    .dv-item {
        grid-template-columns: auto 1fr auto;
    }
    .dv-item .dv-del,
    .dv-item .dv-locked {
        grid-column: 2 / -1;
        justify-self: start;
    }
    .dv-banner {
        padding: 26px 22px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .dv *,
    .dv-overlay,
    .dv-overlay * {
        animation: none !important;
        transition: none !important;
    }
}
</style>