<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';

defineProps({
    partners: { type: Array, default: () => [] },
});

const { confirmDialog } = useConfirm();
const editingId = ref(null);

const form = useForm({
    organization: '',
    type: 'Himpunan',
    pic_name: '',
    contact: '',
    status: 'active',
    notes: '',
});

const submit = () => {
    if (editingId.value) {
        form.patch(route('kadiv.humas.partners.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    } else {
        form.post(route('kadiv.humas.partners.store'), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    }
};

const editItem = (item) => {
    editingId.value = item.id;
    form.organization = item.organization;
    form.type = item.type;
    form.pic_name = item.pic_name || '';
    form.contact = item.contact || '';
    form.status = item.status;
    form.notes = item.notes || '';
};

const resetForm = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
};

const destroyItem = async (item) => {
    const ok = await confirmDialog({
        title: 'Hapus Mitra Eksternal?',
        message: `Data mitra "${item.organization}" akan dihapus permanen dari database relasi Humas.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (ok) {
        router.delete(route('kadiv.humas.partners.destroy', item.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Mitra & Relasi Eksternal - Humas" />

    <DashboardLayout>
        <div class="space-y-6 text-[#321321]">
            <section class="rounded-[22px] bg-gradient-to-r from-[#300313] via-[#790d35] to-[#a72c5b] p-7 text-white shadow-lg">
                <span class="inline-block rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-bold tracking-widest text-[#efc3d5] uppercase">
                    Divisi Hubungan Masyarakat
                </span>
                <h1 class="mt-2.5 text-2xl font-extrabold">Database Mitra &amp; Relasi Eksternal</h1>
                <p class="mt-1.5 max-w-2xl text-sm text-white/80">
                    Kelola kontak jaringan himpunan kampus lain, komunitas IT, media partner, dan sponsor kegiatan HIMATIKA.
                </p>
            </section>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <form @submit.prevent="submit" class="space-y-4 rounded-[20px] border border-[#efdae4] bg-white p-6">
                    <h2 class="text-base font-extrabold">
                        {{ editingId ? 'Edit Data Mitra' : 'Tambah Mitra / Relasi' }}
                    </h2>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Nama Instansi / Komunitas *</label>
                        <input v-model="form.organization" type="text" required class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Kategori</label>
                            <select v-model="form.type" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                                <option>Himpunan</option>
                                <option>Kampus</option>
                                <option>Komunitas</option>
                                <option>Sponsor</option>
                                <option>Media Partner</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Status Relasi</label>
                            <select v-model="form.status" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                                <option value="prospect">Penjajakan</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">Nama PIC</label>
                            <input v-model="form.pic_name" type="text" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#7d6272]">No. WA / Email</label>
                            <input v-model="form.contact" type="text" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#7d6272]">Catatan Kerja Sama</label>
                        <textarea v-model="form.notes" rows="3" class="mt-1 w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]"></textarea>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" :disabled="form.processing" class="flex-1 rounded-xl bg-[#790d35] px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#5b0928]">
                            {{ editingId ? 'Simpan Perubahan' : '+ Simpan Mitra' }}
                        </button>
                        <button v-if="editingId" type="button" @click="resetForm" class="rounded-xl border border-[#efdae4] px-3 py-2.5 text-xs font-bold text-[#7d6272]">
                            Batal
                        </button>
                    </div>
                </form>

                <div class="space-y-3 rounded-[20px] border border-[#efdae4] bg-white p-6 lg:col-span-2">
                    <h2 class="text-base font-extrabold">Daftar Relasi Eksternal ({{ partners.length }})</h2>

                    <div v-if="partners.length" class="space-y-3">
                        <article v-for="item in partners" :key="item.id" class="flex flex-col justify-between gap-3 rounded-2xl border border-[#efdae4] bg-[#fdf3f7] p-4 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-[#f9e8ef] px-2.5 py-0.5 text-[10px] font-extrabold text-[#790d35] uppercase">
                                        {{ item.type }}
                                    </span>
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase"
                                        :class="item.status === 'active' ? 'bg-emerald-100 text-emerald-800' : item.status === 'prospect' ? 'bg-amber-100 text-amber-800' : 'bg-gray-200 text-gray-700'"
                                    >
                                        {{ item.status === 'active' ? 'Aktif' : item.status === 'prospect' ? 'Penjajakan' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <h3 class="mt-1.5 text-sm font-extrabold">{{ item.organization }}</h3>
                                <p class="text-xs text-[#7d6272]">
                                    PIC: <b>{{ item.pic_name || '-' }}</b> • Kontak: {{ item.contact || '-' }}
                                </p>
                                <p v-if="item.notes" class="mt-1 text-xs text-[#5c4251]">{{ item.notes }}</p>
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
                        Belum ada data mitra atau relasi eksternal.
                    </p>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>