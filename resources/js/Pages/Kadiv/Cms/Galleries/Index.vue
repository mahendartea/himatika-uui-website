<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({ galleries: Array });

const page = usePage();
const isKahim = computed(() => page.props.auth.user?.role === 'kahim');
const prefix = computed(() => (isKahim.value ? 'kahim.cms.galleries' : 'kadiv.cms.galleries'));

const form = useForm({
    title: '',
    caption: '',
    event_date: '',
    image: null,
});

const submit = () => {
    form.post(route(`${prefix.value}.store`), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const editingGallery = ref(null);
const editForm = useForm({
    _method: 'PUT',
    title: '',
    caption: '',
    event_date: '',
    image: null,
});

const openEdit = (g) => {
    editingGallery.value = g;
    editForm.clearErrors();
    editForm.title = g.title;
    editForm.caption = g.caption ?? '';
    editForm.event_date = g.event_date ? String(g.event_date).slice(0, 10) : '';
    editForm.image = null;
};

const submitEdit = () => {
    if (!editingGallery.value) return;
    editForm.post(route(`${prefix.value}.update`, editingGallery.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingGallery.value = null;
        },
    });
};

const remove = (id) => {
    if (confirm('Hapus foto dari galeri?')) {
        router.post(
            route(`${prefix.value}.destroy`, id),
            { _method: 'delete' },
            { preserveScroll: true }
        );
    }
};

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const label = 'mb-1.5 block text-xs font-bold text-[#321321]';

const fileField =
    'w-full cursor-pointer rounded-xl border border-dashed border-[#e3bfd0] bg-white p-2 text-xs text-[#7d6272] ' +
    'transition hover:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15 ' +
    'file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#f9e8ef] file:px-3.5 file:py-2 ' +
    'file:text-xs file:font-bold file:text-[#790d35] hover:file:bg-[#f3d3e1]';
</script>

<template>
    <Head title="CMS Galeri" />
    <DashboardLayout>
        <div class="mb-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#321321]">CMS Galeri Dokumentasi</h1>
            <p class="mt-1 text-sm text-[#7d6272]">Kelola foto kegiatan HIMATIKA yang tampil di halaman publik.</p>
            <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
        </div>

        <form
            @submit.prevent="submit"
            class="mb-10 space-y-5 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
        >
            <h2 class="text-base font-bold text-[#321321]">Upload foto baru</h2>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label :class="label">Judul Foto</label>
                    <input v-model="form.title" type="text" required :class="field" />
                </div>
                <div>
                    <label :class="label">Tanggal Kegiatan</label>
                    <input v-model="form.event_date" type="date" :class="field" />
                </div>
                <div>
                    <label :class="label">File Foto (JPG/PNG/WEBP, Max 3MB)</label>
                    <input
                        @input="form.image = $event.target.files[0]"
                        type="file"
                        accept="image/*"
                        required
                        :class="fileField"
                    />
                    <p v-if="form.errors.image" class="mt-1.5 text-xs font-medium text-rose-600">{{ form.errors.image }}</p>
                </div>
            </div>

            <div>
                <label :class="label">Caption Singkat</label>
                <input v-model="form.caption" type="text" :class="field" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{ form.processing ? 'Mengunggah...' : 'Upload Foto Galeri' }}
            </button>
        </form>

        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-[#321321]">Koleksi foto</h2>
            <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-bold text-[#790d35]">
                {{ galleries?.length ?? 0 }} foto
            </span>
        </div>

        <div v-if="galleries?.length" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="g in galleries"
                :key="g.id"
                class="group overflow-hidden rounded-2xl border border-[#efd7e2] bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#e3bfd0] hover:shadow-xl hover:shadow-[#4b061e]/10"
            >
                <div class="aspect-[4/3] overflow-hidden bg-gradient-to-br from-[#6d1539] to-[#d18ba8]">
                    <img
                        :src="`/storage/${g.image_path}`"
                        :alt="g.title"
                        loading="lazy"
                        class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                    />
                </div>
                <div class="flex items-center justify-between gap-2 p-4">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-[#321321]">{{ g.title }}</p>
                        <p v-if="g.caption" class="mt-0.5 truncate text-xs text-[#7d6272]">{{ g.caption }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button
                            type="button"
                            @click="openEdit(g)"
                            class="rounded-lg border border-[#e3bfd0] bg-[#fffafd] px-2.5 py-1.5 text-xs font-bold text-[#790d35] transition hover:bg-[#790d35] hover:text-white"
                        >
                            Edit
                        </button>
                        <button
                            v-if="!isKahim"
                            type="button"
                            @click="remove(g.id)"
                            class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <p v-else class="rounded-2xl border border-dashed border-[#e3c3d3] p-10 text-center text-sm text-[#7d6272]">
            Belum ada foto di galeri.
        </p>

        <!-- Modal Edit Galeri -->
        <div v-if="editingGallery" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-2xl border border-[#efd7e2] bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#321321]">Edit Foto Galeri</h3>
                    <button type="button" @click="editingGallery = null" class="text-sm font-bold text-[#7d6272] hover:text-[#321321]">Tutup</button>
                </div>
                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div>
                        <label :class="label">Judul Foto</label>
                        <input v-model="editForm.title" type="text" required :class="field" />
                    </div>
                    <div>
                        <label :class="label">Tanggal Kegiatan</label>
                        <input v-model="editForm.event_date" type="date" :class="field" />
                    </div>
                    <div>
                        <label :class="label">Caption Singkat</label>
                        <input v-model="editForm.caption" type="text" :class="field" />
                    </div>
                    <div>
                        <label :class="label">Ganti Foto (Kosongkan jika tidak diubah)</label>
                        <input @input="editForm.image = $event.target.files[0]" type="file" accept="image/*" :class="fileField" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editingGallery = null" class="rounded-xl border border-[#e3bfd0] px-4 py-2 text-xs font-bold text-[#7d6272]">Batal</button>
                        <button type="submit" :disabled="editForm.processing" class="rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-5 py-2 text-xs font-bold text-white">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DashboardLayout>
</template>