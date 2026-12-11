<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({ programs: { type: Array, default: () => [] } });

const form = useForm({ status: 'approved', approval_note: '' });
const notes = reactive({});
const activeId = ref(null);
const search = ref('');
const filter = ref('all');

const keyOf = (p) => (['approved', 'revision', 'rejected'].includes(p.status) ? p.status : 'pending');

const META = {
    pending: { label: 'Menunggu', cls: 'bg-amber-50 text-amber-700 ring-amber-200' },
    approved: { label: 'Disetujui', cls: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    revision: { label: 'Revisi', cls: 'bg-sky-50 text-sky-700 ring-sky-200' },
    rejected: { label: 'Ditolak', cls: 'bg-rose-50 text-rose-700 ring-rose-200' },
};

const counts = computed(() => {
    const c = { all: props.programs.length, pending: 0, approved: 0, revision: 0, rejected: 0 };
    props.programs.forEach((p) => c[keyOf(p)]++);
    return c;
});

const tabs = computed(() => [
    { key: 'all', label: 'Semua' },
    { key: 'pending', label: 'Menunggu' },
    { key: 'approved', label: 'Disetujui' },
    { key: 'revision', label: 'Revisi' },
    { key: 'rejected', label: 'Ditolak' },
]);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.programs.filter((p) => {
        if (filter.value !== 'all' && keyOf(p) !== filter.value) return false;
        if (!q) return true;
        return [p.title, p.description, p.division?.name].some((v) => (v || '').toLowerCase().includes(q));
    });
});

const decide = (prog, status) => {
    activeId.value = prog.id;
    form.status = status;
    form.approval_note = notes[prog.id] || '';
    form.transform((data) => ({
        ...data,
        _method: 'patch',
    })).post(route('wakahim.approvals.decide', prog.id), {
        preserveScroll: true,
        onSuccess: () => delete notes[prog.id],
        onFinish: () => (activeId.value = null),
    });
};
</script>

<template>
    <Head title="Backup ACC Proker" />
    <DashboardLayout>
        <!-- Banner -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#5c1030] via-[#7a1b42] to-[#9b2a55] p-6 sm:p-8 text-white shadow-lg">
            <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-12 left-1/3 h-40 w-40 rounded-full bg-pink-300/10 blur-2xl"></div>
            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold leading-tight">Backup Approval Program Kerja</h1>
                    <p class="mt-1 text-sm text-pink-100/90">Putuskan proker saat Kahim berhalangan.</p>
                </div>
                <div class="flex gap-3">
                    <div class="rounded-xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur">
                        <p class="text-2xl font-bold leading-none">{{ counts.pending }}</p>
                        <p class="mt-1 text-xs text-pink-100">Menunggu</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-4 py-3 ring-1 ring-white/15 backdrop-blur">
                        <p class="text-2xl font-bold leading-none">{{ counts.all }}</p>
                        <p class="mt-1 text-xs text-pink-100">Total proker</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Filter & cari -->
        <div class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                <button
                    v-for="t in tabs"
                    :key="t.key"
                    @click="filter = t.key"
                    class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition"
                    :class="filter === t.key ? 'bg-[#7a1b42] text-white shadow' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-rose-50'"
                >
                    {{ t.label }}
                    <span class="ml-1 opacity-70">{{ counts[t.key] }}</span>
                </button>
            </div>
            <input
                v-model="search"
                type="text"
                placeholder="Cari judul, deskripsi, atau divisi"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-[#7a1b42] focus:ring-[#7a1b42] lg:w-80"
            />
        </div>

        <!-- Daftar -->
        <div class="mt-4 space-y-4">
            <article
                v-for="prog in filtered"
                :key="prog.id"
                class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 transition hover:border-rose-200 hover:shadow-md"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <span class="inline-block rounded-md bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-[#7a1b42] ring-1 ring-rose-100">
                            {{ prog.division?.name || 'Tanpa divisi' }}
                        </span>
                        <h2 class="mt-2 text-lg font-bold text-slate-900 break-words">{{ prog.title }}</h2>
                        <p class="mt-1 text-sm text-slate-600 break-words">{{ prog.description }}</p>
                    </div>
                    <span
                        class="w-fit shrink-0 rounded-full px-3 py-1 text-xs font-bold ring-1"
                        :class="META[keyOf(prog)].cls"
                    >
                        {{ META[keyOf(prog)].label }}
                    </span>
                </div>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    <input
                        v-model="notes[prog.id]"
                        type="text"
                        placeholder="Catatan Wakahim (opsional)"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-[#7a1b42] focus:ring-[#7a1b42]"
                    />
                    <div class="mt-3 grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">
                        <button
                            @click="decide(prog, 'approved')"
                            :disabled="form.processing"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-50"
                        >
                            {{ form.processing && activeId === prog.id && form.status === 'approved' ? 'Memproses...' : 'ACC proker' }}
                        </button>
                        <button
                            @click="decide(prog, 'revision')"
                            :disabled="form.processing"
                            class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-amber-600 disabled:opacity-50"
                        >
                            {{ form.processing && activeId === prog.id && form.status === 'revision' ? 'Memproses...' : 'Minta revisi' }}
                        </button>
                        <button
                            @click="decide(prog, 'rejected')"
                            :disabled="form.processing"
                            class="rounded-lg bg-[#7a1b42] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#5c1030] disabled:opacity-50"
                        >
                            {{ form.processing && activeId === prog.id && form.status === 'rejected' ? 'Memproses...' : 'Tolak' }}
                        </button>
                    </div>
                    <p v-if="form.errors.status || form.errors.approval_note" class="mt-2 text-xs text-rose-600">
                        {{ form.errors.status || form.errors.approval_note }}
                    </p>
                </div>
            </article>

            <!-- Kosong -->
            <div
                v-if="!filtered.length"
                class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"
            >
                <p class="font-semibold text-slate-800">
                    {{ programs.length ? 'Tidak ada proker yang cocok' : 'Belum ada proker untuk diputuskan' }}
                </p>
                <p class="mt-1 text-sm text-slate-500">
                    {{ programs.length ? 'Ubah filter atau kata pencarian.' : 'Proker dari divisi akan muncul di sini.' }}
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>