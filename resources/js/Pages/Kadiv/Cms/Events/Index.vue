<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

defineProps({ events: Array, divisions: Array });

const page = usePage();
const isKahim = computed(() => page.props.auth.user?.role === 'kahim');
const prefix = computed(() => (isKahim.value ? 'kahim.cms.events' : 'kadiv.cms.events'));

const form = useForm({
    division_id: '',
    title: '',
    description: '',
    event_date: '',
    location: '',
    registration_link: '',
    status: 'upcoming',
    banner: null,
});

const submit = () => {
    form.post(route(`${prefix.value}.store`), {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'description', 'event_date', 'location', 'registration_link', 'banner'),
    });
};

const editingEvent = ref(null);
const editForm = useForm({
    _method: 'PUT',
    division_id: '',
    title: '',
    description: '',
    event_date: '',
    location: '',
    registration_link: '',
    status: 'upcoming',
    banner: null,
});

const openEdit = (ev) => {
    editingEvent.value = ev;
    editForm.clearErrors();
    editForm.division_id = ev.division_id ?? '';
    editForm.title = ev.title;
    editForm.description = ev.description;
    editForm.event_date = ev.event_date ? String(ev.event_date).slice(0, 16) : '';
    editForm.location = ev.location;
    editForm.registration_link = ev.registration_link ?? '';
    editForm.status = ev.status;
    editForm.banner = null;
};

const submitEdit = () => {
    if (!editingEvent.value) return;
    editForm.post(route(`${prefix.value}.update`, editingEvent.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingEvent.value = null;
        },
    });
};

const remove = (id) => {
    if (confirm('Hapus event ini?')) {
        router.post(
            route(`${prefix.value}.destroy`, id),
            { _method: 'delete' },
            { preserveScroll: true }
        );
    }
};

const statusClass = (status) =>
    ({
        upcoming: 'bg-[#f9e8ef] text-[#790d35]',
        ongoing: 'bg-amber-50 text-amber-700',
        completed: 'bg-slate-100 text-slate-500',
    })[status] ?? 'bg-slate-100 text-slate-500';

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const label = 'mb-1.5 block text-xs font-bold text-[#321321]';
</script>

<template>
    <Head title="CMS Events" />
    <DashboardLayout>
        <div class="mb-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#321321]">CMS Agenda &amp; Events</h1>
            <p class="mt-1 text-sm text-[#7d6272]">Kelola kegiatan HIMATIKA yang tampil di halaman publik.</p>
            <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
        </div>

        <form
            @submit.prevent="submit"
            class="mb-10 space-y-5 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
        >
            <h2 class="text-base font-bold text-[#321321]">Tambah event baru</h2>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label :class="label">Nama Event</label>
                    <input v-model="form.title" type="text" required :class="field" />
                </div>
                <div>
                    <label :class="label">Waktu Pelaksanaan</label>
                    <input v-model="form.event_date" type="datetime-local" required :class="field" />
                </div>
                <div>
                    <label :class="label">Lokasi</label>
                    <input v-model="form.location" type="text" required placeholder="Aula Kampus / Zoom" :class="field" />
                </div>
                <div>
                    <label :class="label">Divisi Pelaksana</label>
                    <select v-model="form.division_id" :class="field">
                        <option value="">Umum / Himpunan</option>
                        <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>
                <div>
                    <label :class="label">Link Pendaftaran (Opsional)</label>
                    <input v-model="form.registration_link" type="url" placeholder="https://..." :class="field" />
                </div>
                <div>
                    <label :class="label">Status</label>
                    <select v-model="form.status" :class="field">
                        <option value="upcoming">Upcoming</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>

            <div>
                <label :class="label">Banner Event (Opsional, Max 3MB)</label>
                <input @input="form.banner = $event.target.files[0]" type="file" accept="image/*" :class="field" />
            </div>

            <div>
                <label :class="label">Deskripsi Event</label>
                <textarea v-model="form.description" rows="3" required :class="[field, 'resize-y leading-relaxed']"></textarea>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{ form.processing ? 'Menyimpan...' : 'Publikasikan Event' }}
            </button>
        </form>

        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-[#321321]">Daftar event</h2>
            <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-bold text-[#790d35]">
                {{ events?.length ?? 0 }} event
            </span>
        </div>

        <div class="divide-y divide-[#f3e3ea] overflow-hidden rounded-2xl border border-[#efd7e2] bg-white shadow-sm">
            <div
                v-for="ev in events"
                :key="ev.id"
                class="flex items-center justify-between gap-4 p-4 transition hover:bg-[#fdf3f7] sm:px-6 sm:py-5"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide"
                            :class="statusClass(ev.status)"
                        >
                            {{ ev.status }}
                        </span>
                        <span v-if="ev.location" class="truncate text-xs font-semibold text-[#7d6272]">
                            {{ ev.location }}
                        </span>
                    </div>
                    <h3 class="mt-1.5 truncate text-sm font-bold text-[#321321]">{{ ev.title }}</h3>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        @click="openEdit(ev)"
                        class="rounded-lg border border-[#e3bfd0] bg-[#fffafd] px-3.5 py-2 text-xs font-bold text-[#790d35] transition hover:bg-[#790d35] hover:text-white"
                    >
                        Edit
                    </button>
                    <button
                        v-if="!isKahim"
                        type="button"
                        @click="remove(ev.id)"
                        class="rounded-lg border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white"
                    >
                        Hapus
                    </button>
                </div>
            </div>

            <p v-if="!events?.length" class="p-10 text-center text-sm text-[#7d6272]">Belum ada event yang dipublikasikan.</p>
        </div>

        <!-- Modal Edit Event -->
        <div v-if="editingEvent" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[#efd7e2] bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-[#321321]">Edit Agenda &amp; Event</h3>
                    <button type="button" @click="editingEvent = null" class="text-sm font-bold text-[#7d6272] hover:text-[#321321]">Tutup</button>
                </div>
                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label :class="label">Nama Event</label>
                            <input v-model="editForm.title" type="text" required :class="field" />
                        </div>
                        <div>
                            <label :class="label">Waktu Pelaksanaan</label>
                            <input v-model="editForm.event_date" type="datetime-local" required :class="field" />
                        </div>
                        <div>
                            <label :class="label">Lokasi</label>
                            <input v-model="editForm.location" type="text" required :class="field" />
                        </div>
                        <div>
                            <label :class="label">Divisi Pelaksana</label>
                            <select v-model="editForm.division_id" :class="field">
                                <option value="">Umum / Himpunan</option>
                                <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label :class="label">Link Pendaftaran</label>
                            <input v-model="editForm.registration_link" type="url" :class="field" />
                        </div>
                        <div>
                            <label :class="label">Status</label>
                            <select v-model="editForm.status" :class="field">
                                <option value="upcoming">Upcoming</option>
                                <option value="ongoing">Ongoing</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label :class="label">Ganti Banner (Kosongkan jika tidak diubah)</label>
                        <input @input="editForm.banner = $event.target.files[0]" type="file" accept="image/*" :class="field" />
                    </div>
                    <div>
                        <label :class="label">Deskripsi Event</label>
                        <textarea v-model="editForm.description" rows="3" required :class="[field, 'resize-y leading-relaxed']"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editingEvent = null" class="rounded-xl border border-[#e3bfd0] px-4 py-2 text-xs font-bold text-[#7d6272]">Batal</button>
                        <button type="submit" :disabled="editForm.processing" class="rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-5 py-2 text-xs font-bold text-white">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DashboardLayout>
</template>