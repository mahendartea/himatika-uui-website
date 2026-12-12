<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({
    members: { type: Array, default: () => [] },
});

const search = ref('');
const selectedDivision = ref('all');

const divisions = computed(() => {
    const names = new Set();
    props.members.forEach((m) => {
        if (m.division && m.division !== '-') names.add(m.division);
    });
    return Array.from(names);
});

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.members.filter((m) => {
        const matchDiv = selectedDivision.value === 'all' || m.division === selectedDivision.value;
        const matchQuery =
            !q ||
            String(m.name || '').toLowerCase().includes(q) ||
            String(m.nim || '').toLowerCase().includes(q) ||
            String(m.division || '').toLowerCase().includes(q);
        return matchDiv && matchQuery;
    });
});
</script>

<template>
    <Head title="Monitoring Keaktifan - PSDM" />

    <DashboardLayout>
        <div class="space-y-6 text-[#321321]">
            <section class="rounded-[22px] bg-gradient-to-r from-[#300313] via-[#790d35] to-[#a72c5b] p-7 text-white shadow-lg">
                <span class="inline-block rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-bold tracking-widest text-[#efc3d5] uppercase">
                    Divisi Pengembangan SDM
                </span>
                <h1 class="mt-2.5 text-2xl font-extrabold">Monitoring Keaktifan &amp; Kaderisasi Pengurus</h1>
                <p class="mt-1.5 max-w-2xl text-sm text-white/80">
                    Rekap real-time penyelesaian tugas program kerja dan tingkat kehadiran rapat seluruh pengurus aktif HIMATIKA.
                </p>
            </section>

            <section class="rounded-[20px] border border-[#efdae4] bg-white p-6 space-y-4">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <h2 class="text-base font-extrabold">Indeks Keaktifan Pengurus ({{ filtered.length }})</h2>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari nama atau NIM..."
                            class="w-full rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm sm:w-64 focus:border-[#790d35] focus:ring-[#790d35]"
                        />
                        <select
                            v-model="selectedDivision"
                            class="rounded-xl border-[#efdae4] bg-[#fdf3f7] text-sm focus:border-[#790d35] focus:ring-[#790d35]"
                        >
                            <option value="all">Semua Divisi</option>
                            <option v-for="div in divisions" :key="div" :value="div">{{ div }}</option>
                        </select>
                    </div>
                </div>

                <div v-if="filtered.length" class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#efdae4] text-xs font-extrabold tracking-wider text-[#7d6272] uppercase">
                                <th class="pb-3 pr-4">Pengurus</th>
                                <th class="pb-3 pr-4">Divisi</th>
                                <th class="pb-3 pr-4">Tugas Selesai</th>
                                <th class="pb-3 pr-4">Kehadiran Rapat</th>
                                <th class="pb-3">Indeks Keaktifan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f5e7ee]">
                            <tr v-for="m in filtered" :key="m.id" class="hover:bg-[#fdf3f7]">
                                <td class="py-3.5 pr-4">
                                    <div class="font-bold">{{ m.name }}</div>
                                    <div class="text-xs text-[#7d6272]">{{ m.nim }} • Angkatan {{ m.angkatan || '-' }}</div>
                                </td>
                                <td class="py-3.5 pr-4 text-xs font-semibold text-[#790d35]">{{ m.division }}</td>
                                <td class="py-3.5 pr-4 text-xs font-bold">{{ m.done_tasks }} / {{ m.total_tasks }}</td>
                                <td class="py-3.5 pr-4 text-xs font-bold">{{ m.hadir_meetings }} / {{ m.total_meetings }}</td>
                                <td class="py-3.5">
                                    <span
                                        class="inline-block rounded-full px-3 py-1 text-xs font-extrabold"
                                        :class="
                                            m.activity_score >= 80
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : m.activity_score >= 50
                                                  ? 'bg-amber-100 text-amber-800'
                                                  : 'bg-rose-100 text-rose-800'
                                        "
                                    >
                                        {{ m.activity_score }}%
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p v-else class="rounded-2xl border border-dashed border-[#e3c3d3] py-10 text-center text-xs text-[#7d6272]">
                    Data pengurus tidak ditemukan.
                </p>
            </section>
        </div>
    </DashboardLayout>
</template>