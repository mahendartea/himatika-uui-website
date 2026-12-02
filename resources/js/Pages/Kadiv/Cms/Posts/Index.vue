<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({ posts: Array });

const form = useForm({
    title: '',
    category: 'berita',
    content: '',
    is_published: true,
});

const submit = () => {
    form.post(route('kadiv.cms.posts.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'content'),
    });
};

const remove = (id) => {
    if (confirm('Hapus postingan ini dari halaman Welcome?')) {
        router.delete(route('kadiv.cms.posts.destroy', id), { preserveScroll: true });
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
            <p class="mt-1 text-sm text-[#7d6272]">Kelola berita dan pengumuman yang tampil di halaman publik (Kominfo).</p>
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
                <label :class="label">Isi Konten</label>
                <textarea v-model="form.content" rows="5" required :class="[field, 'resize-y leading-relaxed']"></textarea>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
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

                <button
                    @click="remove(post.id)"
                    class="shrink-0 rounded-lg border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white"
                >
                    Hapus
                </button>
            </div>

            <p v-if="!posts?.length" class="p-10 text-center text-sm text-[#7d6272]">Belum ada postingan yang dipublikasikan.</p>
        </div>
    </DashboardLayout>
</template>