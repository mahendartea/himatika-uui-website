<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    tasks: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
});

const statusFilter = ref('all');

const statusMeta = {
    todo: { label: 'Belum', cls: 'bg-[#f3dfe8] text-[#6d4a5d]' },
    in_progress: { label: 'Berjalan', cls: 'bg-amber-100 text-amber-800' },
    done: { label: 'Selesai', cls: 'bg-emerald-100 text-emerald-800' },
};

const form = useForm({
    assigned_to_user_id: props.members[0]?.id ?? '',
    category_label: '',
    task_name: '',
    deadline: '',
    notes: '',
});

const submit = () => {
    form.post(route('kahim.tasks.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('category_label', 'task_name', 'deadline', 'notes');
        },
    });
};

const removeTask = (task) => {
    if (!confirm(`Hapus tugas "${task.task_name}" untuk ${task.assignee?.name || 'pengurus'}?`)) return;

    router.post(
        route('kahim.tasks.destroy', task.id),
        { _method: 'delete' },
        { preserveScroll: true }
    );
};

const filteredTasks = computed(() => {
    if (statusFilter.value === 'all') return props.tasks;
    return props.tasks.filter((t) => t.status === statusFilter.value);
});

const memberLabel = (m) => {
    const div = m.division?.name ? ` — ${m.division.name}` : '';
    const role = m.jabatan_detail || m.role?.toUpperCase();
    return `${m.name} (${role}${div})`;
};

const field =
    'w-full rounded-xl border border-[#efdae4] bg-[#fdf3f7] px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b898a8] ' +
    'transition focus:border-[#a72c5b] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';
</script>

<template>
    <Head title="Delegasi Tugas Pimpinan" />

    <DashboardLayout>
        <div class="space-y-6 text-[#321321]">
            <!-- Banner -->
            <section class="relative overflow-hidden rounded-[22px] bg-gradient-to-br from-[#300313] via-[#790d35] to-[#a72c5b] p-6 text-white shadow-xl shadow-[#4b061e]/25 sm:p-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="max-w-2xl">
                        <span class="inline-block rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-[#efc3d5]">
                            Instruksi Ketua Umum
                        </span>
                        <h1 class="mt-2.5 text-xl font-extrabold sm:text-2xl">
                            Delegasi Tugas Lintas Divisi &amp; Non-Proker
                        </h1>
                        <p class="mt-1.5 text-sm text-white/80">
                            Berikan penugasan langsung kepada Kepala Divisi maupun Anggota (seperti kepanitiaan seminar atau agenda insidental) di luar program kerja divisi.
                        </p>
                    </div>

                    <div class="self-start rounded-2xl border border-white/20 bg-white/10 px-5 py-3 text-center backdrop-blur-sm sm:self-center">
                        <strong class="block text-2xl font-extrabold">{{ tasks.length }}</strong>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-[#efc3d5]">Total Tugas</span>
                    </div>
                </div>
            </section>

            <!-- Form Tambah Tugas -->
            <form @submit.prevent="submit" class="space-y-4 rounded-[20px] border border-[#efdae4] bg-white p-6">
                <div>
                    <h2 class="text-base font-extrabold">Buat Penugasan Baru</h2>
                    <p class="text-xs text-[#7d6272]">Tugas akan langsung muncul di dashboard Kadiv atau Anggota yang dipilih.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold">Penerima Tugas (Kadiv / Anggota)</label>
                        <select v-model="form.assigned_to_user_id" :class="field" required>
                            <option v-for="m in members" :key="m.id" :value="m.id">
                                {{ memberLabel(m) }}
                            </option>
                        </select>
                        <p v-if="form.errors.assigned_to_user_id" class="mt-1 text-xs font-semibold text-rose-600">
                            {{ form.errors.assigned_to_user_id }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold">Label Kegiatan / Konteks (Opsional)</label>
                        <input
                            v-model="form.category_label"
                            type="text"
                            placeholder="Contoh: Panitia Seminar IT / Koordinasi Acara"
                            :class="field"
                        />
                        <p v-if="form.errors.category_label" class="mt-1 text-xs font-semibold text-rose-600">
                            {{ form.errors.category_label }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold">Nama / Rincian Tugas</label>
                        <input
                            v-model="form.task_name"
                            type="text"
                            required
                            placeholder="Contoh: Koordinasi konsumsi & registrasi peserta seminar"
                            :class="field"
                        />
                        <p v-if="form.errors.task_name" class="mt-1 text-xs font-semibold text-rose-600">
                            {{ form.errors.task_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold">Batas Waktu (Deadline)</label>
                        <input v-model="form.deadline" type="date" required :class="field" />
                        <p v-if="form.errors.deadline" class="mt-1 text-xs font-semibold text-rose-600">
                            {{ form.errors.deadline }}
                        </p>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold">Catatan Tambahan (Opsional)</label>
                    <textarea
                        v-model="form.notes"
                        rows="2"
                        placeholder="Arahan teknis atau detail koordinasi..."
                        :class="field"
                    ></textarea>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#6a0a2c] to-[#a72c5b] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#790d35]/25 transition hover:-translate-y-0.5 disabled:opacity-60"
                >
                    {{ form.processing ? 'Mengirim...' : '+ Kirim Penugasan' }}
                </button>
            </form>

            <!-- Daftar Tugas -->
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold">Daftar Tugas yang Diberikan</h2>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="tab in [
                                { k: 'all', l: 'Semua' },
                                { k: 'todo', l: 'Belum' },
                                { k: 'in_progress', l: 'Berjalan' },
                                { k: 'done', l: 'Selesai' },
                            ]"
                            :key="tab.k"
                            type="button"
                            @click="statusFilter = tab.k"
                            class="rounded-full px-3.5 py-1.5 text-xs font-bold transition"
                            :class="statusFilter === tab.k ? 'bg-[#790d35] text-white' : 'border border-[#efdae4] bg-white text-[#790d35]'"
                        >
                            {{ tab.l }}
                        </button>
                    </div>
                </div>

                <article
                    v-for="t in filteredTasks"
                    :key="t.id"
                    class="flex flex-col justify-between gap-4 rounded-[18px] border border-[#efdae4] bg-white p-5 sm:flex-row sm:items-center"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-[#f9e8ef] px-2.5 py-0.5 text-[11px] font-extrabold uppercase text-[#790d35]">
                                {{ t.category_label || 'Instruksi Kahim' }}
                            </span>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase"
                                :class="statusMeta[t.status]?.cls"
                            >
                                {{ statusMeta[t.status]?.label || t.status }}
                            </span>
                        </div>
                        <h3 class="text-base font-extrabold text-[#321321]">{{ t.task_name }}</h3>
                        <p class="text-xs text-[#7d6272]">
                            Ditugaskan ke: <strong class="text-[#321321]">{{ t.assignee?.name }}</strong>
                            ({{ t.assignee?.jabatan_detail || t.assignee?.role }}<template v-if="t.assignee?.division"> • {{ t.assignee.division.name }}</template>)
                            • Deadline: {{ $formatTanggal(t.deadline) }}
                        </p>
                        <p v-if="t.notes" class="text-xs text-[#5d4453]">{{ t.notes }}</p>
                    </div>

                    <button
                        type="button"
                        @click="removeTask(t)"
                        class="self-start rounded-lg border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-600 hover:text-white sm:self-center"
                    >
                        Hapus
                    </button>
                </article>

                <div
                    v-if="!filteredTasks.length"
                    class="rounded-[18px] border border-dashed border-[#e3c3d3] bg-white p-10 text-center text-sm text-[#7d6272]"
                >
                    Belum ada penugasan pada kategori ini.
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>