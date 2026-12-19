<script setup>
import { computed, getCurrentInstance, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    programs: {
        type: Array,
        default: () => [],
    },
    members: {
        type: Array,
        default: () => [],
    },
    taskStats: {
        type: Object,
        default: () => ({ total: 0, done: 0 }),
    },
    incomingTasks: {
        type: Array,
        default: () => [],
    },
    personalStats: {
        type: Object,
        default: () => ({
            cash: { unpaid_count: 0, unpaid_total: 0, paid_count: 0, recent: [] },
            meetings: { total: 0, hadir: 0, rate: 0, recent: [], upcoming: [] },
        }),
    },
    cmsStats: {
        type: Object,
        default: null,
    },
    divisionStats: {
        type: Object,
        default: null,
    },
});

const page = usePage();

const safeRoute = (...names) => {
    for (const name of names) {
        try {
            if (route().has(name)) return route(name);
        } catch (e) { /* coba nama berikutnya */ }
    }
    return '#';
};
const programsUrl = computed(() => safeRoute('kadiv.programs.index', 'kadiv.work-programs.index'));
const cmsUrl = {
    posts: () => safeRoute('kadiv.cms.posts.index'),
    events: () => safeRoute('kadiv.cms.events.index'),
    galleries: () => safeRoute('kadiv.cms.galleries.index'),
    suggestions: () => safeRoute('kadiv.cms.suggestions.index'),
};
const instance = getCurrentInstance();

const fmtDate = (value) => {
    const globalFn = instance?.appContext.config.globalProperties.$formatTanggal;
    if (typeof globalFn === 'function') {
        try { return globalFn(value); } catch (e) { /* lanjut ke fallback */ }
    }
    if (!value) return '-';
    const d = new Date(value);
    return Number.isNaN(d.getTime())
        ? String(value)
        : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};

const fmtRupiah = (val) =>
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(val) || 0);

const monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const fmtMonth = (m, y) => `${monthNames[Number(m)] || m} ${y || ''}`;

const isPaidStatus = (st) => ['paid', 'lunas'].includes(String(st || '').toLowerCase());

const attendBadge = (st) => {
    const val = String(st || '').toLowerCase();
    if (val === 'hadir') return { label: 'Hadir', cls: 'bg-emerald-100 text-emerald-800' };
    if (val === 'izin' || val === 'sakit') return { label: val.toUpperCase(), cls: 'bg-amber-100 text-amber-800' };
    return { label: val ? val.toUpperCase() : 'ALPHA', cls: 'bg-rose-100 text-rose-800' };
};

const user = computed(() => page.props?.auth?.user ?? null);

const updatingTaskId = ref(null);
const updateIncomingTask = (taskId, status) => {
    updatingTaskId.value = taskId;
    router.post(
        route('kadiv.tasks.update-status', taskId),
        { _method: 'patch', status },
        {
            preserveScroll: true,
            onFinish: () => (updatingTaskId.value = null),
        }
    );
};

const divisionProfiles = {
    kominfo: {
        tag: 'Media & Publikasi',
        focus: 'Kelola publikasi berita, dokumentasi galeri kegiatan, agenda portal publik, serta respons kotak aspirasi mahasiswa.',
    },
    ristek: {
        tag: 'Riset & Teknologi',
        focus: 'Koordinasikan pelatihan teknis, workshop pemrograman/jaringan, kajian teknologi, dan kurasi bank karya mahasiswa.',
    },
    psdm: {
        tag: 'Pengembangan SDM',
        focus: 'Pantau kaderisasi pengurus, pelatihan kepemimpinan, indeks keaktifan anggota, dan distribusi tugas pembinaan.',
    },
    humas: {
        tag: 'Hubungan Masyarakat',
        focus: 'Atur kemitraan eksternal, komunikasi antar-himpunan/kampus, publikasi undangan resmi, dan koordinasi delegasi acara.',
    },
    'minat-dan-bakat-minbak': {
        tag: 'Minat & Bakat',
        focus: 'Kelola turnamen olahraga, e-sport, seni, serta penjaringan delegasi kompetisi mahasiswa Informatika.',
    },
};

const activeDivisionProfile = computed(() => {
    const slug = (user.value?.division?.slug || '').toLowerCase();
    if (divisionProfiles[slug]) return divisionProfiles[slug];
    if (slug.includes('kominfo')) return divisionProfiles.kominfo;
    if (slug.includes('ristek')) return divisionProfiles.ristek;
    if (slug.includes('psdm')) return divisionProfiles.psdm;
    if (slug.includes('humas')) return divisionProfiles.humas;
    if (slug.includes('minbak') || slug.includes('minat')) return divisionProfiles['minat-dan-bakat-minbak'];
    return {
        tag: 'Operasional Divisi',
        focus: 'Kelola pengajuan program kerja, pantau progres pelaksanaan, dan delegasikan tugas ke anggota divisi.',
    };
});

const approvedCount = computed(() => props.programs.filter((p) => p.status === 'approved' || p.status === 'completed').length);
const pendingCount = computed(() => props.programs.filter((p) => p.status === 'pending').length);

const statusMeta = {
    draft: { label: 'Draft', cls: 'is-pending' },
    approved: { label: 'Disetujui', cls: 'is-approved' },
    completed: { label: 'Selesai', cls: 'is-completed' },
    pending: { label: 'Menunggu', cls: 'is-pending' },
    revision: { label: 'Revisi', cls: 'is-revision' },
    rejected: { label: 'Ditolak', cls: 'is-rejected' },
};

const meta = (status) => statusMeta[status] ?? { label: status, cls: 'is-pending' };

const progressOf = (p) => Math.min(100, Math.max(0, Number(p.progress) || 0));

const initial = (name) => (name ? String(name).trim().charAt(0).toUpperCase() : '?');

const shown = reactive({ total: 0, members: 0, approved: 0, tasksDone: 0 });
let frame = null;

const play = () => {
    const to = {
        total: props.programs.length,
        members: props.members.length,
        approved: approvedCount.value,
        tasksDone: props.taskStats?.done ?? 0,
    };

    if (frame) window.cancelAnimationFrame(frame);

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        Object.assign(shown, to);
        return;
    }

    const from = { ...shown };
    const start = performance.now();
    const duration = 1000;

    const tick = (now) => {
        const t = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - t, 4);

        Object.keys(to).forEach((key) => {
            shown[key] = Math.round(from[key] + (to[key] - from[key]) * eased);
        });

        frame = t < 1 ? window.requestAnimationFrame(tick) : null;
    };

    frame = window.requestAnimationFrame(tick);
};

onMounted(play);
watch(() => [props.programs, props.members, props.taskStats], play, { deep: true });
onUnmounted(() => {
    if (frame) window.cancelAnimationFrame(frame);
});
</script>

<template>
    <Head title="Dashboard Kepala Divisi" />

    <DashboardLayout>
        <div class="kd space-y-6">
            <!-- Banner -->
            <section class="kd-banner kd-in" style="--i: 0">
                <svg class="kd-banner-deco" viewBox="0 0 220 220" aria-hidden="true">
                    <g fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">
                        <rect x="60" y="20" width="70" height="70" rx="22" transform="rotate(45 95 55)" />
                        <rect x="110" y="20" width="70" height="70" rx="22" transform="rotate(45 145 55)" />
                        <rect x="60" y="70" width="70" height="70" rx="22" transform="rotate(45 95 105)" />
                        <rect x="110" y="70" width="70" height="70" rx="22" transform="rotate(45 145 105)" />
                    </g>
                </svg>

                <div class="kd-banner-text">
                    <span class="kd-eyebrow">Kepala Divisi • {{ activeDivisionProfile.tag }}</span>
                    <h1>Dashboard Divisi {{ user?.division?.name || '' }}</h1>
                    <p>{{ activeDivisionProfile.focus }}</p>
                </div>

                <Link :href="programsUrl" class="kd-cta">
                    + Proker &amp; Bagi Tugas
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </Link>
            </section>

            <!-- Statistik divisi -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="kd-stat kd-in" style="--i: 1">
                    <div class="kd-stat-top">
                        <p>Total Proker</p>
                        <span class="kd-icon kd-icon-wine">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="5" y="4" width="14" height="17" rx="3" />
                                <path d="M9 9h6M9 13h6M9 17h3" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kd-num">{{ shown.total }}</strong>
                    <small>{{ approvedCount }} disetujui • {{ pendingCount }} menunggu</small>
                </div>

                <div class="kd-stat kd-in" style="--i: 2">
                    <div class="kd-stat-top">
                        <p>Anggota Divisi</p>
                        <span class="kd-icon kd-icon-wine">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="9" cy="8" r="3.5" />
                                <path d="M2.5 20c.6-3.6 3.1-5.5 6.5-5.5s5.9 1.9 6.5 5.5" />
                                <path d="M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c2 .6 3.2 2.3 3.5 5.2" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kd-num">{{ shown.members }}</strong>
                    <small>Pengurus aktif di divisi ini</small>
                </div>

                <div class="kd-stat kd-in" style="--i: 3">
                    <div class="kd-stat-top">
                        <p>Proker Disetujui</p>
                        <span class="kd-icon kd-icon-green">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m5 12.5 4.5 4.5L19 7.5" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kd-num">{{ shown.approved }}</strong>
                    <small>Siap / sedang berjalan</small>
                </div>

                <div class="kd-stat kd-in" style="--i: 4">
                    <div class="kd-stat-top">
                        <p>Tugas Anggota</p>
                        <span class="kd-icon kd-icon-green">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="4" y="4" width="16" height="16" rx="3" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                        </span>
                    </div>
                    <strong class="kd-num">{{ shown.tasksDone }}<span class="kd-subnum"> / {{ taskStats?.total ?? 0 }}</span></strong>
                    <small>Tugas selesai dikerjakan anggota</small>
                </div>
            </div>

            <!-- Panel pintasan CMS khusus Kadiv Kominfo -->
            <section v-if="cmsStats" class="kd-cms kd-in" style="--i: 5">
                <div class="kd-cms-head">
                    <span class="kd-cms-badge">Hak akses khusus Kominfo</span>
                    <h2>Manajemen Konten Portal Publik (CMS)</h2>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <Link :href="cmsUrl.posts()" class="kd-tile">
                        <strong>{{ cmsStats.posts }}</strong>
                        <span>Berita &amp; Artikel →</span>
                    </Link>
                    <Link :href="cmsUrl.events()" class="kd-tile">
                        <strong>{{ cmsStats.events }}</strong>
                        <span>Agenda Events →</span>
                    </Link>
                    <Link :href="cmsUrl.galleries()" class="kd-tile">
                        <strong>{{ cmsStats.galleries }}</strong>
                        <span>Foto Galeri →</span>
                    </Link>
                    <Link :href="cmsUrl.suggestions()" class="kd-tile kd-tile-alert">
                        <strong>{{ cmsStats.unreplied_suggestions }}</strong>
                        <span>Saran Belum Dibalas →</span>
                    </Link>
                </div>
            </section>

            <!-- Panel pintasan khusus Kadiv Ristek -->
            <section v-if="divisionStats?.type === 'ristek'" class="kd-cms kd-in" style="--i: 5">
                <div class="kd-cms-head">
                    <span class="kd-cms-badge">Hak akses khusus Ristek</span>
                    <h2>Bank Karya &amp; Repositori Mahasiswa</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <Link :href="safeRoute('kadiv.ristek.projects.index')" class="kd-tile">
                        <strong>{{ divisionStats.total }}</strong>
                        <span>Total Proyek Terdaftar →</span>
                    </Link>
                    <Link :href="safeRoute('kadiv.ristek.projects.index')" class="kd-tile">
                        <strong>{{ divisionStats.curated }}</strong>
                        <span>Karya Terkurasi →</span>
                    </Link>
                    <Link :href="safeRoute('kadiv.ristek.projects.index')" class="kd-tile">
                        <strong>{{ divisionStats.featured }}</strong>
                        <span>Karya Unggulan (Featured) →</span>
                    </Link>
                </div>
            </section>

            <!-- Panel pintasan khusus Kadiv PSDM -->
            <section v-if="divisionStats?.type === 'psdm'" class="kd-cms kd-in" style="--i: 5">
                <div class="kd-cms-head">
                    <span class="kd-cms-badge">Hak akses khusus PSDM</span>
                    <h2>Kaderisasi &amp; Keaktifan Pengurus</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <Link :href="safeRoute('kadiv.psdm.monitoring.index')" class="kd-tile">
                        <strong>{{ divisionStats.active_members }}</strong>
                        <span>Total Pengurus Aktif →</span>
                    </Link>
                    <Link :href="safeRoute('kadiv.psdm.monitoring.index')" class="kd-tile">
                        <strong>{{ divisionStats.attendance_rate }}%</strong>
                        <span>Rata-rata Kehadiran Rapat →</span>
                    </Link>
                </div>
            </section>

            <!-- Panel pintasan khusus Kadiv Humas -->
            <section v-if="divisionStats?.type === 'humas'" class="kd-cms kd-in" style="--i: 5">
                <div class="kd-cms-head">
                    <span class="kd-cms-badge">Hak akses khusus Humas</span>
                    <h2>Database Mitra &amp; Relasi Eksternal</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <Link :href="safeRoute('kadiv.humas.partners.index')" class="kd-tile">
                        <strong>{{ divisionStats.total }}</strong>
                        <span>Total Relasi Mitra →</span>
                    </Link>
                    <Link :href="safeRoute('kadiv.humas.partners.index')" class="kd-tile">
                        <strong>{{ divisionStats.active }}</strong>
                        <span>Kerja Sama Aktif →</span>
                    </Link>
                    <Link :href="safeRoute('kadiv.humas.partners.index')" class="kd-tile">
                        <strong>{{ divisionStats.prospect }}</strong>
                        <span>Dalam Penjajakan →</span>
                    </Link>
                </div>
            </section>

            <!-- Panel pintasan khusus Kadiv Minat & Bakat -->
            <section v-if="divisionStats?.type === 'minbak'" class="kd-cms kd-in" style="--i: 5">
                <div class="kd-cms-head">
                    <span class="kd-cms-badge">Hak akses khusus Minat &amp; Bakat</span>
                    <h2>Bank Bakat &amp; Delegasi Kompetisi</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <Link :href="safeRoute('kadiv.minbak.talents.index')" class="kd-tile">
                        <strong>{{ divisionStats.total }}</strong>
                        <span>Total Talenta Terdata →</span>
                    </Link>
                    <Link :href="safeRoute('kadiv.minbak.talents.index')" class="kd-tile">
                        <strong>{{ divisionStats.ready }}</strong>
                        <span>Siap Delegasi Lomba →</span>
                    </Link>
                    <Link :href="safeRoute('kadiv.minbak.talents.index')" class="kd-tile">
                        <strong>{{ divisionStats.competing }}</strong>
                        <span>Sedang Bertanding →</span>
                    </Link>
                </div>
            </section>

            <!-- Tugas Langsung dari Pimpinan (jika ada) -->
            <section v-if="incomingTasks.length" class="kd-card kd-in" style="--i: 5">
                <div class="kd-card-head">
                    <h2>Tugas Langsung dari Kahim / Pimpinan</h2>
                </div>
                <div class="space-y-3">
                    <article v-for="t in incomingTasks" :key="t.id" class="kd-item flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div class="min-w-0">
                            <span class="inline-block rounded-full bg-[#f9e8ef] px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-[#790d35]">
                                {{ t.category_label || (t.work_program ? `Proker: ${t.work_program.title}` : 'Instruksi Kahim') }}
                            </span>
                            <h3 class="mt-1">{{ t.task_name }}</h3>
                            <p class="kd-meta !mb-0">
                                Dari: {{ t.assigner?.name || 'Kahim' }} • Deadline: {{ fmtDate(t.deadline) }}
                            </p>
                            <p v-if="t.notes" class="mt-1 text-xs text-[#5d4453]">{{ t.notes }}</p>
                        </div>

                        <div class="flex shrink-0 gap-1.5">
                            <button
                                v-for="st in [
                                    { v: 'todo', l: 'Belum' },
                                    { v: 'in_progress', l: 'Berjalan' },
                                    { v: 'done', l: 'Selesai' },
                                ]"
                                :key="st.v"
                                type="button"
                                :disabled="updatingTaskId === t.id"
                                @click="t.status !== st.v && updateIncomingTask(t.id, st.v)"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
                                :class="t.status === st.v ? 'bg-[#790d35] text-white' : 'border border-[#efdae4] bg-white text-[#7d6272] hover:text-[#790d35]'"
                            >
                                {{ st.l }}
                            </button>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Ringkasan Pribadi Kadiv: Tagihan Kas & Kehadiran Rapat -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 kd-in" style="--i: 6">
                <section class="kd-card">
                    <div class="kd-card-head flex items-center justify-between gap-2">
                        <h2>Tagihan Uang Kas Saya</h2>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-extrabold"
                            :class="personalStats.cash.unpaid_count > 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800'"
                        >
                            {{
                                personalStats.cash.unpaid_count > 0
                                    ? `${personalStats.cash.unpaid_count} Bulan Belum Lunas (${fmtRupiah(personalStats.cash.unpaid_total)})`
                                    : 'Iuran Kas Lunas'
                            }}
                        </span>
                    </div>

                    <div v-if="personalStats.cash.recent?.length" class="space-y-2.5">
                        <div
                            v-for="due in personalStats.cash.recent"
                            :key="due.id"
                            class="flex items-center justify-between rounded-xl border border-[#efdae4] bg-[#fdf3f7] px-4 py-3"
                        >
                            <div>
                                <p class="text-sm font-bold text-[#321321]">{{ fmtMonth(due.month, due.year) }}</p>
                                <p class="text-xs text-[#7d6272]">{{ fmtRupiah(due.amount) }}</p>
                            </div>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase"
                                :class="isPaidStatus(due.status) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ isPaidStatus(due.status) ? 'Lunas' : 'Belum Bayar' }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="kd-empty">Belum ada data tagihan kas pengurus untuk akun Anda.</p>
                </section>

                <section class="kd-card">
                    <div class="kd-card-head flex items-center justify-between gap-2">
                        <h2>Kehadiran Rapat Saya</h2>
                        <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-extrabold text-[#790d35]">
                            Hadir {{ personalStats.meetings.hadir }}/{{ personalStats.meetings.total }} ({{ personalStats.meetings.rate }}%)
                        </span>
                    </div>

                    <div v-if="personalStats.meetings.upcoming?.length" class="mb-3 rounded-xl border border-[#e3bfd0] bg-[#fdf3f7] p-3">
                        <p class="text-[11px] font-extrabold tracking-wider text-[#790d35] uppercase">Jadwal Rapat Terdekat</p>
                        <ul class="mt-1.5 space-y-1">
                            <li v-for="up in personalStats.meetings.upcoming" :key="up.id" class="text-xs text-[#321321]">
                                • <b>{{ up.title }}</b> — {{ fmtDate(up.meeting_date) }} ({{ up.location || 'Sekretariat' }})
                            </li>
                        </ul>
                    </div>

                    <div v-if="personalStats.meetings.recent?.length" class="space-y-2.5">
                        <div
                            v-for="att in personalStats.meetings.recent"
                            :key="att.id"
                            class="flex items-center justify-between gap-3 rounded-xl border border-[#efdae4] bg-[#fdf3f7] px-4 py-3"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[#321321]">{{ att.meeting?.title || 'Rapat Himpunan' }}</p>
                                <p class="text-xs text-[#7d6272]">{{ fmtDate(att.meeting?.meeting_date) }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-extrabold" :class="attendBadge(att.status).cls">
                                {{ attendBadge(att.status).label }}
                            </span>
                        </div>
                    </div>
                    <p v-else class="kd-empty">Belum ada riwayat absensi rapat tercatat.</p>
                </section>
            </div>

            <!-- Daftar proker dan monitoring anggota divisi -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <section class="kd-card lg:col-span-2 kd-in" style="--i: 7">
                    <div class="kd-card-head flex items-center justify-between gap-2">
                        <h2>Daftar Program Kerja Divisi</h2>
                        <Link :href="programsUrl" class="text-xs font-extrabold text-[#790d35] hover:underline">
                            Kelola &amp; Selesaikan Proker →
                        </Link>
                    </div>

                    <div class="space-y-3">
                        <article v-for="p in programs" :key="p.id" class="kd-item">
                            <div class="kd-item-top">
                                <h3>{{ p.title }}</h3>
                                <span class="kd-status" :class="meta(p.status).cls">{{ meta(p.status).label }}</span>
                            </div>

                            <p class="kd-meta">
                                Target: {{ fmtDate(p.target_date) }} • Progres: {{ progressOf(p) }}% • Tugas: {{ p.done_tasks ?? 0 }}/{{ p.total_tasks ?? 0 }} selesai
                            </p>

                            <div class="kd-bar" role="progressbar" :aria-valuenow="progressOf(p)" aria-valuemin="0" aria-valuemax="100">
                                <span :style="{ width: progressOf(p) + '%' }"></span>
                            </div>
                        </article>

                        <div v-if="programs.length === 0" class="kd-empty">
                            Belum ada program kerja yang diajukan untuk divisi ini.
                        </div>
                    </div>
                </section>

                <section class="kd-card kd-in" style="--i: 8">
                    <div class="kd-card-head">
                        <h2>Monitoring Anggota Divisi</h2>
                    </div>

                    <div class="space-y-3">
                        <article v-for="m in members" :key="m.id" class="kd-member">
                            <span class="kd-avatar" aria-hidden="true">{{ initial(m.name) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <h3>{{ m.name }}</h3>
                                    <span
                                        class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-extrabold"
                                        :class="
                                            m.activity_score >= 80
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : m.activity_score >= 50
                                                  ? 'bg-amber-100 text-amber-800'
                                                  : 'bg-rose-100 text-rose-800'
                                        "
                                    >
                                        {{ m.activity_score }}%
                                    </span>
                                </div>
                                <p>{{ m.nim }} • <b>{{ m.jabatan_detail || m.role }}</b></p>
                                <p class="kd-member-task">
                                    Tugas: {{ m.done_tasks ?? 0 }}/{{ m.total_tasks ?? 0 }} • Rapat: {{ m.hadir_meetings ?? 0 }}/{{ m.total_meetings ?? 0 }}
                                </p>
                            </div>
                        </article>

                        <p v-if="members.length === 0" class="kd-muted">Belum ada anggota di divisi ini.</p>
                    </div>
                </section>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.kd {
    --wine-950: #300313;
    --wine-900: #4b061e;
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

.kd-in {
    animation: kdUp 0.7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 60ms);
}

/* banner */
.kd-banner {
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

.kd-banner-deco {
    position: absolute;
    top: -40px;
    right: -30px;
    width: 220px;
    color: rgba(255, 255, 255, 0.13);
    pointer-events: none;
}

.kd-banner-text {
    position: relative;
    z-index: 1;
    max-width: 58ch;
}

.kd-eyebrow {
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

.kd-banner h1 {
    margin: 0;
    font-size: clamp(1.25rem, 2.6vw, 1.75rem);
    font-weight: 800;
    line-height: 1.25;
}

.kd-banner p {
    margin: 8px 0 0;
    font-size: 0.88rem;
    line-height: 1.6;
    color: rgba(255, 255, 255, 0.78);
}

.kd-cta {
    position: relative;
    z-index: 1;
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    font-size: 0.84rem;
    font-weight: 800;
    color: var(--wine-800);
    text-decoration: none;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 14px 26px -14px rgba(0, 0, 0, 0.6);
    transition: transform 0.25s var(--ease), box-shadow 0.25s;
}

.kd-cta:hover {
    transform: translateY(-2px);
}

.kd-cta svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.3;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* stats */
.kd-stat {
    padding: 20px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
}

.kd-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.kd-stat-top p {
    margin: 0;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--muted);
}

.kd-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 12px;
}

.kd-icon svg {
    width: 19px;
    height: 19px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.kd-icon-wine {
    color: var(--wine-700);
    background: var(--pink-100);
}

.kd-icon-green {
    color: #065f46;
    background: #d1fae5;
}

.kd-num {
    display: block;
    margin: 10px 0 4px;
    font-size: 1.85rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}

.kd-subnum {
    font-size: 1rem;
    font-weight: 700;
    color: var(--muted);
}

.kd-stat small {
    font-size: 0.74rem;
    color: var(--muted);
}

/* panel pintasan divisi & cms */
.kd-cms {
    padding: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
}

.kd-cms-head {
    margin-bottom: 14px;
}

.kd-cms-badge {
    display: inline-block;
    padding: 3px 10px;
    font-size: 0.68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--wine-700);
    background: var(--pink-100);
    border-radius: 999px;
}

.kd-cms-head h2 {
    margin: 6px 0 0;
    font-size: 1rem;
    font-weight: 800;
}

.kd-tile {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 16px;
    text-decoration: none;
    color: var(--ink);
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 16px;
    transition: transform 0.25s var(--ease), border-color 0.25s;
}

.kd-tile:hover {
    transform: translateY(-2px);
    border-color: #dcaec3;
}

.kd-tile strong {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--wine-700);
}

.kd-tile span {
    font-size: 0.78rem;
    font-weight: 700;
}

.kd-tile-alert {
    background: #fff1f3;
    border-color: #fecdd6;
}

/* card & list */
.kd-card {
    padding: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 20px;
}

.kd-card-head h2 {
    margin: 0 0 14px;
    font-size: 1rem;
    font-weight: 800;
}

.kd-item {
    padding: 16px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 16px;
    transition: border-color 0.3s, transform 0.3s var(--ease), box-shadow 0.3s;
}

.kd-item:hover {
    border-color: #dcaec3;
    transform: translateX(4px);
    box-shadow: 0 12px 28px -20px rgba(75, 6, 30, 0.45);
}

.kd-item-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}

.kd-item h3 {
    margin: 0;
    font-size: 0.92rem;
    font-weight: 700;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.kd-status {
    flex-shrink: 0;
    padding: 3px 11px;
    font-size: 0.66rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    border-radius: 999px;
}

.kd-status.is-approved { color: #065f46; background: #d1fae5; }
.kd-status.is-completed { color: #1e40af; background: #dbeafe; }
.kd-status.is-pending { color: #92400e; background: #fef3c7; }
.kd-status.is-revision { color: #9a3412; background: #ffedd5; }
.kd-status.is-rejected { color: #9f1239; background: #ffe4e6; }

.kd-meta {
    margin: 6px 0 10px;
    font-size: 0.76rem;
    color: var(--muted);
}

.kd-bar {
    height: 7px;
    overflow: hidden;
    background: #f0dbe5;
    border-radius: 999px;
}

.kd-bar span {
    display: block;
    height: 100%;
    background: linear-gradient(90deg, var(--wine-700), var(--wine-500));
    border-radius: 999px;
    transition: width 1.1s var(--ease);
}

.kd-empty {
    padding: 36px 16px;
    font-size: 0.8rem;
    text-align: center;
    color: var(--muted);
    border: 1px dashed #e3c3d3;
    border-radius: 16px;
}

.kd-muted {
    margin: 0;
    padding: 8px 0;
    font-size: 0.8rem;
    text-align: center;
    color: var(--muted);
}

/* anggota */
.kd-member {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 14px;
}

.kd-avatar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 38px;
    height: 38px;
    font-size: 0.9rem;
    font-weight: 800;
    color: #fff;
    background: linear-gradient(145deg, var(--wine-500), var(--wine-900));
    border-radius: 50%;
}

.kd-member h3 {
    margin: 0;
    font-size: 0.88rem;
    font-weight: 700;
    overflow-wrap: anywhere;
}

.kd-member p {
    margin: 2px 0 0;
    font-size: 0.74rem;
    color: var(--muted);
}

.kd-member p b {
    font-weight: 700;
    text-transform: uppercase;
    color: var(--wine-700);
}

.kd-member-task {
    margin-top: 3px !important;
    font-size: 0.71rem !important;
    font-weight: 600;
    color: var(--wine-800) !important;
}

@media (min-width: 640px) {
    .kd-banner {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: 32px 36px;
    }

    .kd-cta {
        align-self: center;
        flex-shrink: 0;
    }
}

@keyframes kdUp {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: none; }
}

@media (prefers-reduced-motion: reduce) {
    .kd *,
    .kd *::before,
    .kd *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>