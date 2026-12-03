<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    members: { type: Array, default: () => [] },
    divisions: { type: Array, default: () => [] },
});

const selectedDivision = ref('all');
const search = ref('');

const filteredMembers = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.members.filter((m) => {
        if (selectedDivision.value !== 'all' && String(m.division_id) !== String(selectedDivision.value)) {
            return false;
        }
        if (!q) return true;
        return [m.name, m.nim, m.division_name, m.jabatan_detail, m.role]
            .filter(Boolean)
            .some((v) => String(v).toLowerCase().includes(q));
    });
});

const badgeTone = (rate) => {
    if (rate === null) return 'bg-slate-100 text-slate-500';
    if (rate >= 80) return 'bg-emerald-50 text-emerald-700';
    if (rate >= 50) return 'bg-amber-50 text-amber-700';
    return 'bg-rose-50 text-rose-700';
};

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';
</script>

<template>
    <Head title="Monitoring Kinerja Pengurus" />

    <DashboardLayout>
        <div class="space-y-6">
            <section class="relative overflow-hidden rounded-[22px] bg-gradient-to-br from-[#300313] via-[#790d35] to-[#a72c5b] p-7 text-white shadow-xl">
                <span class="inline-block rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-[#efc3d5]">
                    Monitoring Kahim
                </span>
                <h1 class="mt-2.5 text-2xl font-extrabold tracking-tight sm:text-3xl">
                    Kinerja &amp; Keaktifan Pengurus
                </h1>
                <p class="mt-1.5 max-w-2xl text-sm text-white/80">
                    Pantau progres tugas program kerja, persentase kehadiran rapat, dan kedisiplinan iuran kas setiap pengurus secara real-time.
                </p>
            </section>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="sm:w-64">
                    <select v-model="selectedDivision" :class="field">
                        <option value="all">Semua Divisi ({{ members.length }})</option>
                        <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>

                <div class="sm:w-72">
                    <input v-model="search" type="search" placeholder="Cari nama, NIM, atau jabatan..." :class="field" />
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-[#efd7e2] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#f3e3ea] text-left text-sm">
                        <thead class="bg-[#fdf3f7] text-xs font-extrabold uppercase tracking-wider text-[#790d35]">
                            <tr>
                                <th class="px-5 py-3.5">Pengurus</th>
                                <th class="px-5 py-3.5">Divisi &amp; Jabatan</th>
                                <th class="px-5 py-3.5">Tugas Proker</th>
                                <th class="px-5 py-3.5">Kehadiran Rapat</th>
                                <th class="px-5 py-3.5">Iuran Kas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f3e3ea]">
                            <tr v-for="m in filteredMembers" :key="m.id" class="transition hover:bg-[#fffafd]">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-[#321321]">{{ m.name }}</p>
                                    <p class="text-xs text-[#7d6272]">NIM {{ m.nim }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-block rounded-full bg-[#f9e8ef] px-2.5 py-0.5 text-[11px] font-bold text-[#790d35]">
                                        {{ m.division_name }}
                                    </span>
                                    <p class="mt-1 text-xs font-medium capitalize text-[#5d4453]">
                                        {{ m.jabatan_detail || m.role }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-extrabold" :class="badgeTone(m.task_rate)">
                                            {{ m.task_rate !== null ? `${m.task_rate}%` : 'Belum ada' }}
                                        </span>
                                        <span class="text-xs text-[#7d6272]">
                                            ({{ m.completed_tasks }}/{{ m.total_tasks }} tugas)
                                        </span>
                                    </div>
                                    <p v-if="m.pic_proker_count > 0" class="mt-1 text-[11px] font-semibold text-[#790d35]">
                                        PIC {{ m.pic_proker_count }} Proker
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-extrabold" :class="badgeTone(m.attendance_rate)">
                                            {{ m.attendance_rate !== null ? `${m.attendance_rate}%` : 'Belum ada' }}
                                        </span>
                                        <span class="text-xs text-[#7d6272]">
                                            ({{ m.hadir_count }}/{{ m.total_meetings }} hadir)
                                        </span>
                                    </div>
                                    <p v-if="m.alfa_count > 0" class="mt-1 text-[11px] font-bold text-rose-600">
                                        {{ m.alfa_count }}x Alfa
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-extrabold" :class="badgeTone(m.dues_rate)">
                                        {{ m.dues_rate !== null ? `${m.paid_dues}/${m.total_dues} Lunas` : 'Belum ada tagihan' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p v-if="!filteredMembers.length" class="p-10 text-center text-sm text-[#7d6272]">
                    Tidak ada data pengurus yang sesuai dengan filter.
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>