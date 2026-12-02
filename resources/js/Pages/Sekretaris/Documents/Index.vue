<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({
    documents: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    title: '',
    document_number: '',
    category: 'surat_masuk',
    document_date: new Date().toISOString().slice(0, 10),
    file: null,
});

const submit = () => {
    form.post(route('sekben.documents.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'document_number', 'file'),
    });
};

const hapusDokumen = (id) => {
    if (confirm('Yakin ingin menghapus arsip dokumen ini?')) {
        router.delete(route('sekben.documents.destroy', id), {
            preserveScroll: true,
        });
    }
};

const labelKategori = (cat) => {
    return {
        surat_masuk: 'SURAT MASUK',
        surat_keluar: 'SURAT KELUAR',
        proposal: 'PROPOSAL',
        lpj: 'LPJ',
    }[cat] || cat.toUpperCase();
};

const kategoriClass = (cat) =>
    ({
        surat_masuk: 'bg-sky-50 text-sky-700',
        surat_keluar: 'bg-[#f9e8ef] text-[#790d35]',
        proposal: 'bg-amber-50 text-amber-700',
        lpj: 'bg-emerald-50 text-emerald-700',
    })[cat] ?? 'bg-slate-100 text-slate-500';

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const label = 'mb-1.5 block text-xs font-bold text-[#321321]';

const fileField =
    'w-full cursor-pointer rounded-xl border border-dashed border-[#e3bfd0] bg-white p-2 text-xs text-[#7d6272] ' +
    'transition hover:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15 ' +
    'file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#f9e8ef] file:px-3.5 file:py-2 ' +
    'file:text-xs file:font-bold file:text-[#790d35] hover:file:bg-[#f3d3e1]';

const errorText = 'mt-1.5 text-xs font-medium text-rose-600';
</script>

<template>
    <Head title="Arsip Surat & Berkas" />

    <DashboardLayout>
        <div class="space-y-8">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-[#321321] sm:text-2xl">
                    Arsip Surat Masuk/Keluar &amp; Berkas Organisasi
                </h1>
                <p class="mt-1 text-sm text-[#7d6272]">
                    Penyimpanan dokumen resmi HIMATIKA (format PDF, DOC, atau DOCX).
                </p>
                <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
            </div>

            <form
                @submit.prevent="submit"
                class="space-y-5 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
            >
                <h2 class="text-base font-bold text-[#321321]">Unggah dokumen baru</h2>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label :class="label">Judul Dokumen</label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="Contoh: Surat Undangan Rapat"
                            :class="field"
                            required
                        />
                        <p v-if="form.errors.title" :class="errorText">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label :class="label">Nomor Surat / Berkas</label>
                        <input
                            v-model="form.document_number"
                            type="text"
                            placeholder="001/HIMATIKA/XI/2026"
                            :class="field"
                        />
                        <p v-if="form.errors.document_number" :class="errorText">{{ form.errors.document_number }}</p>
                    </div>

                    <div>
                        <label :class="label">Kategori</label>
                        <select v-model="form.category" :class="field">
                            <option value="surat_masuk">Surat Masuk</option>
                            <option value="surat_keluar">Surat Keluar</option>
                            <option value="proposal">Proposal</option>
                            <option value="lpj">LPJ</option>
                        </select>
                    </div>

                    <div>
                        <label :class="label">Tanggal Dokumen</label>
                        <input v-model="form.document_date" type="date" :class="field" required />
                    </div>
                </div>

                <div>
                    <label :class="label">File Dokumen (PDF / DOC / DOCX)</label>
                    <input
                        type="file"
                        accept=".pdf,.doc,.docx"
                        @change="form.file = $event.target.files[0]"
                        :class="fileField"
                        required
                    />
                    <p v-if="form.errors.file" :class="errorText">{{ form.errors.file }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                >
                    {{ form.processing ? 'Mengunggah...' : 'Upload ke Arsip' }}
                </button>
            </form>

            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#321321]">Daftar arsip</h2>
                    <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-bold text-[#790d35]">
                        {{ documents.length }} dokumen
                    </span>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="doc in documents"
                        :key="doc.id"
                        class="flex items-center justify-between gap-4 rounded-2xl border border-[#efd7e2] bg-white p-4 shadow-sm transition hover:border-[#e3bfd0] hover:shadow-md hover:shadow-[#4b061e]/5 sm:p-5"
                    >
                        <div class="min-w-0">
                            <span
                                class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide"
                                :class="kategoriClass(doc.category)"
                            >
                                {{ labelKategori(doc.category) }}
                            </span>
                            <h3 class="mt-1.5 truncate text-base font-bold text-[#321321]">{{ doc.title }}</h3>
                            <p class="mt-0.5 text-xs text-[#7d6272]">
                                No: {{ doc.document_number || '-' }} • Tanggal: {{ $formatTanggal(doc.document_date) }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a
                                :href="route('sekben.documents.download', doc.id)"
                                class="rounded-lg border border-[#e3bfd0] px-3.5 py-2 text-xs font-bold text-[#790d35] transition hover:border-[#790d35] hover:bg-[#790d35] hover:text-white"
                            >
                                Download
                            </a>
                            <button
                                @click="hapusDokumen(doc.id)"
                                class="rounded-lg border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="documents.length === 0"
                        class="rounded-2xl border border-dashed border-[#e3c3d3] bg-white p-10 text-center text-sm text-[#7d6272]"
                    >
                        Belum ada arsip dokumen yang diunggah.
                    </div>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>