<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
    programs: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
});

const { confirmDialog } = useConfirm();

const statusMeta = {
    approved: { label: 'Disetujui', cls: 'is-approved' },
    completed: { label: 'Selesai', cls: 'is-completed' },
    pending: { label: 'Menunggu ACC', cls: 'is-pending' },
    revision: { label: 'Revisi', cls: 'is-revision' },
    rejected: { label: 'Ditolak', cls: 'is-rejected' },
};

const meta = (status) => statusMeta[status] ?? { label: status || 'Menunggu ACC', cls: 'is-pending' };

const taskStatusMeta = {
    todo: { label: 'Belum', cls: 'is-todo' },
    in_progress: { label: 'Berjalan', cls: 'is-progress' },
    done: { label: 'Selesai', cls: 'is-done' },
};

const taskMeta = (status) => taskStatusMeta[status] ?? { label: status || 'Belum', cls: 'is-todo' };

const doneTaskCount = (prog) => (prog.tasks || []).filter((t) => t.status === 'done').length;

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

// ---------- progres & selesaikan proker ----------

const draft = reactive({});
const savingId = ref(null);

const shownProgress = (prog) => draft[prog.id] ?? (Number(prog.progress) || 0);

const updateProgress = (prog, newProgress, markCompleted = false) => {
    savingId.value = prog.id;

    router.post(
        route('kadiv.programs.update', prog.id),
        {
            _method: 'put',
            title: prog.title,
            description: prog.description,
            target_date: prog.target_date,
            progress: Number(newProgress),
            mark_completed: markCompleted,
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

const completeProgram = async (prog) => {
    const ok = await confirmDialog({
        title: 'Tandai Program Kerja Selesai?',
        message: `Proker "${prog.title}" akan ditandai Selesai dengan progres 100%. Pastikan seluruh pelaksanaan dan tugas anggota sudah tuntas.`,
        confirmText: 'Ya, Tandai Selesai',
        cancelText: 'Batal',
        variant: 'primary',
    });

    if (!ok) return;

    updateProgress(prog, 100, true);
};

const deleteProgram = async (prog) => {
    const ok = await confirmDialog({
        title: 'Hapus Draft Program Kerja?',
        message: `Draft proker "${prog.title}" akan dihapus permanen.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (!ok) return;

    router.post(
        route('kadiv.programs.destroy', prog.id),
        { _method: 'delete' },
        { preserveScroll: true },
    );
};

// ---------- delegasi tugas ke anggota ----------

const openTaskFormId = ref(null);
const taskDrafts = reactive({});
const taskSubmittingId = ref(null);
const taskErrors = reactive({});

const ensureTaskDraft = (prog) => {
    if (!taskDrafts[prog.id]) {
        taskDrafts[prog.id] = {
            assigned_to_user_id: props.members[0]?.id ?? '',
            task_name: '',
            deadline: prog.target_date ? String(prog.target_date).slice(0, 10) : '',
            notes: '',
        };
    }
    return taskDrafts[prog.id];
};

const toggleTaskForm = (prog) => {
    if (openTaskFormId.value === prog.id) {
        openTaskFormId.value = null;
        return;
    }
    ensureTaskDraft(prog);
    openTaskFormId.value = prog.id;
};

const submitTask = (prog) => {
    const payload = ensureTaskDraft(prog);
    if (taskSubmittingId.value) return;

    taskSubmittingId.value = prog.id;
    delete taskErrors[prog.id];

    router.post(route('kadiv.programs.tasks.store', prog.id), payload, {
        preserveScroll: true,
        onSuccess: () => {
            taskDrafts[prog.id] = {
                assigned_to_user_id: props.members[0]?.id ?? '',
                task_name: '',
                deadline: prog.target_date ? String(prog.target_date).slice(0, 10) : '',
                notes: '',
            };
            openTaskFormId.value = null;
        },
        onError: (errors) => {
            taskErrors[prog.id] = Object.values(errors)[0] || 'Gagal menambahkan tugas.';
        },
        onFinish: () => {
            taskSubmittingId.value = null;
        },
    });
};

const deleteTask = async (task) => {
    const ok = await confirmDialog({
        title: 'Hapus Tugas Anggota?',
        message: `Tugas "${task.task_name}" akan dihapus dari daftar tugas anggota terkait.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (!ok) return;

    router.post(
        route('kadiv.tasks.destroy', task.id),
        { _method: 'delete' },
        { preserveScroll: true },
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
                    <h1>Program Kerja &amp; Delegasi Tugas</h1>
                    <p>Ajukan proker baru, bagikan tugas ke anggota divisi, perbarui progres, dan tandai proker yang telah selesai.</p>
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

                        <div class="wp-top-actions">
                            <span class="wp-status" :class="meta(prog.status).cls">{{ meta(prog.status).label }}</span>

                            <button
                                v-if="prog.status === 'approved'"
                                type="button"
                                class="wp-complete-prog"
                                :disabled="savingId === prog.id"
                                @click="completeProgram(prog)"
                            >
                                ✓ Tandai Selesai
                            </button>

                            <button
                                v-if="prog.status !== 'approved' && prog.status !== 'completed'"
                                type="button"
                                class="wp-del-prog"
                                @click="deleteProgram(prog)"
                            >
                                Hapus Draft
                            </button>
                        </div>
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

                    <!-- Tugas anggota pada proker ini -->
                    <div class="wp-tasks">
                        <div class="wp-tasks-head">
                            <div>
                                <h4>
                                    Pembagian Tugas Anggota ({{ doneTaskCount(prog) }}/{{ prog.tasks?.length || 0 }} selesai)
                                </h4>
                                <p>Tugas yang dibagikan otomatis muncul di menu "Daftar Tugas Saya" pada dashboard anggota.</p>
                            </div>

                            <button
                                type="button"
                                class="wp-task-toggle"
                                :disabled="!members.length"
                                @click="toggleTaskForm(prog)"
                            >
                                {{ openTaskFormId === prog.id ? 'Tutup Form' : '+ Bagi Tugas ke Anggota' }}
                            </button>
                        </div>

                        <p v-if="!members.length" class="wp-task-hint">
                            Belum ada anggota terdaftar di divisi ini untuk diberi tugas.
                        </p>

                        <!-- Form delegasi tugas -->
                        <form
                            v-if="openTaskFormId === prog.id && members.length"
                            class="wp-task-form"
                            @submit.prevent="submitTask(prog)"
                        >
                            <div class="grid sm:grid-cols-3 gap-3">
                                <div class="wp-field">
                                    <label>Anggota Penerima</label>
                                    <select v-model="taskDrafts[prog.id].assigned_to_user_id" required>
                                        <option v-for="m in members" :key="m.id" :value="m.id">
                                            {{ m.name }} ({{ m.jabatan_detail || m.role }})
                                        </option>
                                    </select>
                                </div>

                                <div class="wp-field">
                                    <label>Nama Tugas</label>
                                    <input
                                        v-model="taskDrafts[prog.id].task_name"
                                        type="text"
                                        required
                                        placeholder="Misal: Buat desain pamflet acara"
                                    />
                                </div>

                                <div class="wp-field">
                                    <label>Deadline</label>
                                    <input v-model="taskDrafts[prog.id].deadline" type="date" required />
                                </div>
                            </div>

                            <div class="wp-field">
                                <label>Catatan / Arahan Tugas (Opsional)</label>
                                <input
                                    v-model="taskDrafts[prog.id].notes"
                                    type="text"
                                    placeholder="Detail teknis atau koordinasi yang dibutuhkan"
                                />
                            </div>

                            <p v-if="taskErrors[prog.id]" class="wp-error">{{ taskErrors[prog.id] }}</p>

                            <button
                                type="submit"
                                class="wp-task-save"
                                :disabled="taskSubmittingId === prog.id"
                            >
                                {{ taskSubmittingId === prog.id ? 'Menyimpan...' : 'Kirim Tugas ke Anggota' }}
                            </button>
                        </form>

                        <!-- Daftar tugas proker -->
                        <div v-if="prog.tasks?.length" class="wp-task-list">
                            <div v-for="t in prog.tasks" :key="t.id" class="wp-task-row">
                                <div class="min-w-0">
                                    <div class="wp-task-title-wrap">
                                        <strong :class="{ 'is-done': t.status === 'done' }">{{ t.task_name }}</strong>
                                        <span class="wp-tbadge" :class="taskMeta(t.status).cls">
                                            {{ taskMeta(t.status).label }}
                                        </span>
                                    </div>
                                    <p class="wp-task-sub">
                                        PIC: <b>{{ t.assignee?.name || '-' }}</b> • Deadline: {{ $formatTanggal(t.deadline) }}
                                    </p>
                                    <p v-if="t.notes" class="wp-task-note">{{ t.notes }}</p>
                                </div>

                                <button type="button" class="wp-task-del" @click="deleteTask(t)">Hapus</button>
                            </div>
                        </div>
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
.wp-field textarea,
.wp-field select {
    width: 100%;
    padding: 11px 14px;
    font: inherit;
    font-size: 0.86rem;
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
.wp-field textarea:focus,
.wp-field select:focus {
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

.wp-top-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.wp-complete-prog {
    padding: 5px 13px;
    font: inherit;
    font-size: 0.72rem;
    font-weight: 800;
    color: #fff;
    background: linear-gradient(135deg, #047857, #10b981);
    border: 0;
    border-radius: 999px;
    cursor: pointer;
    box-shadow: 0 8px 16px -8px rgba(4, 120, 87, 0.8);
    transition: transform 0.2s, opacity 0.2s;
}

.wp-complete-prog:hover:not(:disabled) {
    transform: translateY(-1px);
}

.wp-complete-prog:disabled {
    opacity: 0.6;
    cursor: wait;
}

.wp-del-prog {
    padding: 5px 11px;
    font: inherit;
    font-size: 0.7rem;
    font-weight: 700;
    color: #be123c;
    background: #fff1f3;
    border: 1px solid #fecdd6;
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}

.wp-del-prog:hover {
    color: #fff;
    background: #be123c;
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
.wp-status.is-completed { color: #1e40af; background: #dbeafe; }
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

/* ---------- tugas anggota ---------- */
.wp-tasks {
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid #f3e3ea;
}

.wp-tasks-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.wp-tasks-head h4 {
    margin: 0;
    font-size: 0.88rem;
    font-weight: 800;
    color: var(--ink);
}

.wp-tasks-head p {
    margin: 2px 0 0;
    font-size: 0.75rem;
    color: var(--muted);
}

.wp-task-toggle {
    padding: 8px 14px;
    font: inherit;
    font-size: 0.78rem;
    font-weight: 700;
    color: #fff;
    background: var(--wine-700);
    border: 1px solid var(--wine-700);
    border-radius: 10px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}

.wp-task-toggle:hover:not(:disabled) {
    background: var(--wine-800);
}

.wp-task-toggle:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.wp-task-hint {
    margin: 10px 0 0;
    font-size: 0.76rem;
    color: var(--muted);
}

.wp-task-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 14px;
    padding: 16px;
    background: #fff;
    border: 1px dashed #dfbacb;
    border-radius: 14px;
}

.wp-task-save {
    align-self: flex-start;
    padding: 9px 18px;
    font: inherit;
    font-size: 0.8rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-500));
    border: 0;
    border-radius: 10px;
    cursor: pointer;
}

.wp-task-save:disabled {
    opacity: 0.6;
    cursor: wait;
}

.wp-task-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 12px;
}

.wp-task-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 11px 14px;
    background: var(--pink-50);
    border: 1px solid var(--line);
    border-radius: 12px;
}

.wp-task-title-wrap {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.wp-task-title-wrap strong {
    font-size: 0.84rem;
    font-weight: 700;
    color: var(--ink);
}

.wp-task-title-wrap strong.is-done {
    color: #9e8491;
    text-decoration: line-through;
}

.wp-tbadge {
    padding: 2px 9px;
    font-size: 0.65rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    border-radius: 999px;
}

.wp-tbadge.is-todo { color: #6d4a5d; background: #f3dfe8; }
.wp-tbadge.is-progress { color: #92400e; background: #fef3c7; }
.wp-tbadge.is-done { color: #065f46; background: #d1fae5; }

.wp-task-sub {
    margin: 3px 0 0;
    font-size: 0.74rem;
    color: var(--muted);
}

.wp-task-note {
    margin: 3px 0 0;
    font-size: 0.75rem;
    color: #5d4453;
}

.wp-task-del {
    flex-shrink: 0;
    padding: 6px 11px;
    font: inherit;
    font-size: 0.72rem;
    font-weight: 700;
    color: #be123c;
    background: #fff;
    border: 1px solid #fecdd6;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
}

.wp-task-del:hover {
    color: #fff;
    background: #be123c;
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