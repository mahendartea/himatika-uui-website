<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({ posts: Array });

const page = usePage();
const isKahim = computed(() => page.props.auth.user?.role === 'kahim');
const prefix = computed(() => (isKahim.value ? 'kahim.cms.posts' : 'kadiv.cms.posts'));

const form = useForm({
    title: '',
    category: 'berita',
    content: '',
    thumbnail: null,
    is_published: true,
});

const submit = () => {
    form.post(route(`${prefix.value}.store`), {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'content', 'thumbnail'),
    });
};

const editingPost = ref(null);
const editForm = useForm({
    _method: 'PUT',
    title: '',
    category: 'berita',
    content: '',
    thumbnail: null,
    is_published: true,
});

const openEdit = (post) => {
    editingPost.value = post;
    editForm.clearErrors();
    editForm.title = post.title;
    editForm.category = post.category;
    editForm.content = post.content;
    editForm.thumbnail = null;
    editForm.is_published = Boolean(post.is_published);
};

const submitEdit = () => {
    if (!editingPost.value) return;
    editForm.post(route(`${prefix.value}.update`, editingPost.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingPost.value = null;
        },
    });
};

const remove = (id) => {
    if (confirm('Hapus postingan ini dari halaman Welcome?')) {
        router.post(
            route(`${prefix.value}.destroy`, id),
            { _method: 'delete' },
            { preserveScroll: true }
        );
    }
};

const categoryClass = (category) =>
    ({
        berita: 'bg-[#f9e8ef] text-[#790d35]',
        pengumuman: 'bg-amber-50 text-amber-700',
        artikel: 'bg-sky-50 text-sky-700',
    })[String(category).toLowerCase()] ?? 'bg-slate-100 text-slate-500';

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const label = 'mb-1.5 block text-xs font-bold text-[#321321]';
</script>

<template>
    <Head title="CMS Berita & Info" />
    <DashboardLayout>
        <div class="mb-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#321321]">CMS Berita &amp; Pengumuman</h1>
            <p class="mt-1 text-sm text-[#7d6272]">Kelola berita dan pengumuman yang tampil di halaman publik.</p>
            <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
        </div>

        <form
            @submit.prevent="submit"
            class="mb-10 space-y-5 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
        >
            <h2 class="text-base font-bold text-[#321321]">Tulis postingan baru</h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label :class="label">Judul Berita / Pengumuman</label>
                    <input v-model="form.title" type="text" required :class="field" />
                </div>
                <div>
                    <label :class="label">Kategori</label>
                    <select v-model="form.category" :class="field">
                        <option value="berita">Berita</option>
                        <option value="pengumuman">Pengumuman</option>
                        <option value="artikel">Artikel</option>
                    </select>
                </div>
            </div>

            <div>
                <label :class="label">Thumbnail (Opsional, JPG/PNG/WEBP Max 2MB)</label>
                <input @input="form.thumbnail = $event.target.files[0]" type="file" accept="image/*" :class="field" />
            </div>

            <div>
                <label :class="label">Isi Konten</label>
                <textarea v-model="form.content" rows="5" required :class="[field, 'resize-y leading-relaxed']"></textarea>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{ form.processing ? 'Menyimpan...' : 'Publikasikan ke Welcome' }}
            </button>
        </form>

        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-[#321321]">Daftar postingan</h2>
            <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-bold text-[#790d35]">
                {{ posts?.length ?? 0 }} postingan
            </span>
        </div>

        <div class="divide-y divide-[#f3e3ea] overflow-hidden rounded-2xl border border-[#efd7e2] bg-white shadow-sm">
            <div
                v-for="post in posts"
                :key="post.id"
                class="flex items-center justify-between gap-4 p-4 transition hover:bg-[#fdf3f7] sm:px-6 sm:py-5"
            >
                <div class="min-w-0">
                    <span
                        class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide"
                        :class="categoryClass(post.category)"
                    >
                        {{ post.category }}
                    </span>
                    <h3 class="mt-1.5 truncate text-sm font-bold text-[#321321]">{{ post.title }}</h3>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        @click="openEdit(post)"
                        class="rounded-lg border border-[#e3bfd0] bg-[#fffafd] px-3.5 py-2 text-xs font-bold text-[#790d35] transition hover:bg-[#790d35] hover:text-white"
                    >
                        Edit
                    </button>
                    <button
                        v-if="!isKahim"
                        type="button"
                        @click="remove(post.id)"
                        class="rounded-lg border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white"
                    >
                        Hapus
                    </button>
                </div>
            </div>

            <p v-if="!posts?.length" class="p-10 text-center text-sm text-[#7d6272]">Belum ada postingan yang dipublikasikan.</p>
        </div>

        <!-- Modal Edit Post -->
        <div v-if="editingPost" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[#efd7e2] bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#321321]">Edit Postingan</h3>
                    <button type="button" @click="editingPost = null" class="text-sm font-bold text-[#7d6272] hover:text-[#321321]">Tutup</button>
                </div>
                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label :class="label">Judul Berita / Pengumuman</label>
                            <input v-model="editForm.title" type="text" required :class="field" />
                        </div>
                        <div>
                            <label :class="label">Kategori</label>
                            <select v-model="editForm.category" :class="field">
                                <option value="berita">Berita</option>
                                <option value="pengumuman">Pengumuman</option>
                                <option value="artikel">Artikel</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label :class="label">Ganti Thumbnail (Kosongkan jika tidak diubah)</label>
                        <input @input="editForm.thumbnail = $event.target.files[0]" type="file" accept="image/*" :class="field" />
                    </div>
                    <div>
                        <label :class="label">Isi Konten</label>
                        <textarea v-model="editForm.content" rows="5" required :class="[field, 'resize-y leading-relaxed']"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editingPost = null" class="rounded-xl border border-[#e3bfd0] px-4 py-2 text-xs font-bold text-[#7d6272]">Batal</button>
                        <button type="submit" :disabled="editForm.processing" class="rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-5 py-2 text-xs font-bold text-white">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DashboardLayout>
</template>