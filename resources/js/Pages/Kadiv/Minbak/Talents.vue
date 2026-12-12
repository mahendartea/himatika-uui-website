<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';

defineProps({
    talents: { type: Array, default: () => [] },
});

const { confirmDialog } = useConfirm();
const editingId = ref(null);

const form = useForm({
    student_name: '',
    nim: '',
    category: 'E-Sport',
    specialty: '',
    achievement: '',
    status: 'ready',
});

const submit = () => {
    if (editingId.value) {
        form.patch(route('kadiv.minbak.talents.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    } else {
        form.post(route('kadiv.minbak.talents.store'), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    }
};

const editItem = (item) => {
    editingId.value = item.id;
    form.student_name = item.student_name;
    form.nim = item.nim || '';
    form.category = item.category;
    form.specialty = item.specialty;
    form.achievement = item.achievement || '';
    form.status = item.status;
};

const resetForm = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
};

const destroyItem = async (item) => {
    const ok = await confirmDialog({
        title: 'Hapus Data Bakat Mahasiswa?',
        message: `Data talenta "${item.student_name}" (${item.specialty}) akan dihapus permanen dari daftar delegasi.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (ok) {
        router.delete(route('kadiv.minbak.talents.destroy', item.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Bank Bakat & Delegasi - Minat & Bakat" />

    <DashboardLayout>
        <div class="space-y-6 text-[#321321]">
            <section class="rounded-[22px] bg-gradient-to-r from-[#300313] via-[#790d35] to-[#a72c5b] p-7 text-white shadow-lg">
                <span class="inline-block rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-bold tracking-widest text-[#efc3d5] uppercase">
                    Divisi Minat &amp; Bakat
                </span>
                <h1 class="mt-2.5 text-2xl font-extrabold">Bank Bakat &amp; Delegasi</h1>
                <p class="mt-1.5 max-w-2xl text-sm text-white/80">
                    Pendataan talenta olahraga, e-sport, seni, desain, dan delegasi lomba mahasiswa Informatika UUI.
                </p>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <form @submit.prevent="submit" class="space-y-4 rounded-[20px] border border-[#efdae4] bg-white p-6">
                    <h2 class="text-base font-extrabold">
                        {{ editingId ? 'Edit Data Talenta' : 'Tambah Talenta Baru' }}
                    </h2>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Nama Mahasiswa *</label>
                        <input v-model="form.student_name" type="text" required class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">NIM</label>
                        <input v-model="form.nim" type="text" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Bidang</label>
                            <select v-model="form.category" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                                <option>Olahraga</option>
                                <option>E-Sport</option>
                                <option>Seni &amp; Musik</option>
                                <option>Desain &amp; Konten</option>
                                <option>Akademik / Lomba</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Status Delegasi</label>
                            <select v-model="form.status" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                                <option value="ready">Siap Delegasi</option>
                                <option value="competing">Bertanding</option>
                                <option value="alumni">Selesai / Alumni</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Cabang / Spesialisasi *</label>
                        <input v-model="form.specialty" type="text" required placeholder="Misal: Futsal, Mobile Legends, UI/UX" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Catatan Prestasi / Riwayat Lomba</label>
                        <textarea v-model="form.achievement" rows="3" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]"></textarea>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" :disabled="form.processing" class="flex-1 rounded-xl bg-[#790d35] px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#5b0928]">
                            {{ editingId ? 'Simpan Perubahan' : '+ Tambah Talenta' }}
                        </button>
                        <button v-if="editingId" type="button" @click="resetForm" class="rounded-xl border border-[#efdae4] px-3 py-2.5 text-xs font-bold text-[#7d6272]">
                            Batal
                        </button>
                    </div>
                </form>

                <div class="space-y-3 rounded-[20px] border border-[#efdae4] bg-white p-6 lg:col-span-2">
                    <h2 class="text-base font-extrabold">Daftar Talenta Mahasiswa ({{ talents.length }})</h2>

                    <div v-if="talents.length" class="space-y-3">
                        <article v-for="item in talents" :key="item.id" class="flex flex-col justify-between gap-3 rounded-2xl border border-[#efdae4] bg-[#fdf3f7] p-4 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-[#f9e8ef] px-2.5 py-0.5 text-[10px] font-extrabold text-[#790d35] uppercase">
                                        {{ item.category }}
                                    </span>
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase"
                                        :class="item.status === 'competing' ? 'bg-amber-100 text-amber-800' : item.status === 'ready' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700'"
                                    >
                                        {{ item.status === 'competing' ? 'Bertanding' : item.status === 'ready' ? 'Siap Delegasi' : 'Selesai' }}
                                    </span>
                                </div>
                                <h3 class="mt-1.5 text-sm font-extrabold">
                                    {{ item.student_name }} <span v-if="item.nim" class="font-normal text-[#7d6272]">({{ item.nim }})</span>
                                </h3>
                                <p class="text-xs font-semibold text-[#790d35]">Cabang: {{ item.specialty }}</p>
                                <p v-if="item.achievement" class="mt-1 text-xs text-[#5c4251]">{{ item.achievement }}</p>
                            </div>

                            <div class="flex shrink-0 gap-2">
                                <button type="button" @click="editItem(item)" class="rounded-lg border border-[#efdae4] bg-white px-3 py-1.5 text-xs font-bold text-[#790d35] hover:bg-[#f9e8ef]">
                                    Edit
                                </button>
                                <button type="button" @click="destroyItem(item)" class="rounded-lg bg-rose-100 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-200">
                                    Hapus
                                </button>
                            </div>
                        </article>
                    </div>

                    <p v-else class="rounded-2xl border border-dashed border-[#e3c3d3] py-10 text-center text-xs text-[#7d6272]">
                        Belum ada data bakat mahasiswa yang dicatat.
                    </p>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>