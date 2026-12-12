<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';

defineProps({
    projects: { type: Array, default: () => [] },
});

const { confirmDialog } = useConfirm();
const editingId = ref(null);

const form = useForm({
    title: '',
    creator_name: '',
    creator_nim: '',
    category: 'Web',
    repo_url: '',
    demo_url: '',
    description: '',
    status: 'curated',
});

const submit = () => {
    if (editingId.value) {
        form.patch(route('kadiv.ristek.projects.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    } else {
        form.post(route('kadiv.ristek.projects.store'), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    }
};

const editItem = (item) => {
    editingId.value = item.id;
    form.title = item.title;
    form.creator_name = item.creator_name;
    form.creator_nim = item.creator_nim || '';
    form.category = item.category;
    form.repo_url = item.repo_url || '';
    form.demo_url = item.demo_url || '';
    form.description = item.description || '';
    form.status = item.status;
};

const resetForm = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
};

const destroyItem = async (item) => {
    const ok = await confirmDialog({
        title: 'Hapus Karya Mahasiswa?',
        message: `Karya "${item.title}" akan dihapus permanen dari Bank Karya Ristek.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (ok) {
        router.delete(route('kadiv.ristek.projects.destroy', item.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Bank Karya & Repositori - Ristek" />

    <DashboardLayout>
        <div class="space-y-6 text-[#321321]">
            <section class="rounded-[22px] bg-gradient-to-r from-[#300313] via-[#790d35] to-[#a72c5b] p-7 text-white shadow-lg">
                <span class="inline-block rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-bold tracking-widest text-[#efc3d5] uppercase">
                    Divisi Riset &amp; Teknologi
                </span>
                <h1 class="mt-2.5 text-2xl font-extrabold">Bank Karya &amp; Repositori Informatika</h1>
                <p class="mt-1.5 max-w-2xl text-sm text-white/80">
                    Kurasi proyek aplikasi, IoT, riset keamanan siber, dan inovasi teknologi karya mahasiswa Informatika UUI.
                </p>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <form @submit.prevent="submit" class="space-y-4 rounded-[20px] border border-[#efdae4] bg-white p-6">
                    <h2 class="text-base font-extrabold">
                        {{ editingId ? 'Edit Karya Mahasiswa' : 'Tambah Karya Baru' }}
                    </h2>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Judul Proyek *</label>
                        <input v-model="form.title" type="text" required class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Nama Kreator *</label>
                            <input v-model="form.creator_name" type="text" required class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">NIM</label>
                            <input v-model="form.creator_nim" type="text" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Kategori</label>
                            <select v-model="form.category" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                                <option>Web</option>
                                <option>Mobile</option>
                                <option>IoT</option>
                                <option>Cyber</option>
                                <option>AI/Data</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Status Kurasi</label>
                            <select v-model="form.status" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                                <option value="draft">Draft</option>
                                <option value="curated">Terkurasi</option>
                                <option value="featured">Unggulan</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Link GitHub / Repo</label>
                        <input v-model="form.repo_url" type="url" placeholder="https://github.com/..." class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Link Demo (Opsional)</label>
                        <input v-model="form.demo_url" type="url" placeholder="https://..." class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Deskripsi Singkat</label>
                        <textarea v-model="form.description" rows="3" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]"></textarea>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" :disabled="form.processing" class="flex-1 rounded-xl bg-[#790d35] px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#5b0928]">
                            {{ editingId ? 'Simpan Perubahan' : '+ Tambah Karya' }}
                        </button>
                        <button v-if="editingId" type="button" @click="resetForm" class="rounded-xl border border-[#efdae4] px-3 py-2.5 text-xs font-bold text-[#7d6272]">
                            Batal
                        </button>
                    </div>
                </form>

                <div class="space-y-3 rounded-[20px] border border-[#efdae4] bg-white p-6 lg:col-span-2">
                    <h2 class="text-base font-extrabold">Daftar Karya Terdata ({{ projects.length }})</h2>

                    <div v-if="projects.length" class="space-y-3">
                        <article v-for="p in projects" :key="p.id" class="flex flex-col justify-between gap-3 rounded-2xl border border-[#efdae4] bg-[#fdf3f7] p-4 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-[#f9e8ef] px-2.5 py-0.5 text-[10px] font-extrabold text-[#790d35] uppercase">
                                        {{ p.category }}
                                    </span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase" :class="p.status === 'featured' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'">
                                        {{ p.status }}
                                    </span>
                                </div>
                                <h3 class="mt-1.5 text-sm font-extrabold">{{ p.title }}</h3>
                                <p class="text-xs text-[#7d6272]">
                                    Oleh: <b>{{ p.creator_name }}</b> <span v-if="p.creator_nim">({{ p.creator_nim }})</span>
                                </p>
                                <p v-if="p.description" class="mt-1 text-xs text-[#5c4251]">{{ p.description }}</p>
                                <div class="mt-2 flex gap-3 text-xs font-bold text-[#790d35]">
                                    <a v-if="p.repo_url" :href="p.repo_url" target="_blank" rel="noopener" class="underline">Repositori ↗</a>
                                    <a v-if="p.demo_url" :href="p.demo_url" target="_blank" rel="noopener" class="underline">Live Demo ↗</a>
                                </div>
                            </div>

                            <div class="flex shrink-0 gap-2">
                                <button type="button" @click="editItem(p)" class="rounded-lg border border-[#efdae4] bg-white px-3 py-1.5 text-xs font-bold text-[#790d35] hover:bg-[#f9e8ef]">
                                    Edit
                                </button>
                                <button type="button" @click="destroyItem(p)" class="rounded-lg bg-rose-100 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-200">
                                    Hapus
                                </button>
                            </div>
                        </article>
                    </div>

                    <p v-else class="rounded-2xl border border-dashed border-[#e3c3d3] py-10 text-center text-xs text-[#7d6272]">
                        Belum ada karya mahasiswa yang dicatat.
                    </p>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>