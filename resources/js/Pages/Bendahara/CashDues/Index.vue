<script setup>
import { computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';

const props = defineProps({ dues: Array, filter: Object });

const genForm = useForm({
    month: props.filter.month,
    year: props.filter.year,
    amount: 15000,
});

const generate = () => genForm.post(route('sekben.cash-dues.generate'), { preserveScroll: true });
const toggle = (id) => router.post(route('sekben.cash-dues.toggle', id), { _method: 'patch' }, { preserveScroll: true });

const lunasCount = computed(() => (props.dues ?? []).filter((d) => d.status === 'lunas').length);
const totalCount = computed(() => props.dues?.length ?? 0);

const field =
    'w-full rounded-xl border border-[#e9cbd9] bg-white px-3.5 py-2.5 text-sm text-[#321321] placeholder:text-[#b59aa9] ' +
    'transition focus:border-[#a72c5b] focus:outline-none focus:ring-4 focus:ring-[#a72c5b]/15';

const label = 'mb-1.5 block text-xs font-bold text-[#321321]';
</script>

<template>
    <Head title="Iuran Kas Pengurus" />
    <DashboardLayout>
        <div class="mb-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#321321]">Tracking Iuran Kas Bulanan Pengurus</h1>
            <p class="mt-1 text-sm text-[#7d6272]">Buat tagihan kas bulanan dan tandai pengurus yang sudah membayar.</p>
            <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
        </div>

        <form
            @submit.prevent="generate"
            class="mb-10 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
        >
            <h2 class="mb-5 text-base font-bold text-[#321321]">Generate tagihan</h2>

            <div class="flex flex-wrap items-end gap-4">
                <div class="w-24">
                    <label :class="label">Bulan</label>
                    <input v-model="genForm.month" type="number" min="1" max="12" placeholder="Bulan" :class="field" />
                </div>
                <div class="w-28">
                    <label :class="label">Tahun</label>
                    <input v-model="genForm.year" type="number" min="2025" placeholder="Tahun" :class="field" />
                </div>
                <div class="w-40">
                    <label :class="label">Nominal Kas (Rp)</label>
                    <input
                        v-model="genForm.amount"
                        type="number"
                        min="1000"
                        placeholder="Nominal Kas"
                        :class="[field, 'font-bold tabular-nums']"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="genForm.processing"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                >
                    {{ genForm.processing ? 'Memproses...' : 'Generate Tagihan Bulan Ini' }}
                </button>
            </div>

            <p v-if="genForm.errors.month" class="mt-3 text-xs font-medium text-rose-600">{{ genForm.errors.month }}</p>
            <p v-if="genForm.errors.year" class="mt-3 text-xs font-medium text-rose-600">{{ genForm.errors.year }}</p>
            <p v-if="genForm.errors.amount" class="mt-3 text-xs font-medium text-rose-600">{{ genForm.errors.amount }}</p>
        </form>

        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-[#321321]">Daftar iuran</h2>
            <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-bold text-[#790d35]">
                {{ lunasCount }} / {{ totalCount }} lunas
            </span>
        </div>

        <div class="divide-y divide-[#f3e3ea] overflow-hidden rounded-2xl border border-[#efd7e2] bg-white shadow-sm">
            <div
                v-for="d in dues"
                :key="d.id"
                class="flex items-center justify-between gap-4 p-4 transition hover:bg-[#fdf3f7] sm:px-6 sm:py-5"
            >
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-[#321321]">
                        {{ d.user?.name }}
                        <span class="font-medium text-[#a88b9b]">({{ d.user?.nim }})</span>
                    </p>
                    <p class="mt-0.5 text-xs text-[#7d6272]">
                        {{ d.user?.division?.name || 'BPH' }} •
                        <span class="font-semibold tabular-nums">Rp {{ Number(d.amount).toLocaleString('id-ID') }}</span>
                    </p>
                </div>

                <button
                    @click="toggle(d.id)"
                    :class="
                        d.status === 'lunas'
                            ? 'border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700'
                            : 'border-rose-200 bg-rose-50 text-rose-700 hover:border-rose-600 hover:bg-rose-600 hover:text-white'
                    "
                    class="shrink-0 rounded-lg border px-3.5 py-2 text-xs font-bold uppercase tracking-wide transition active:scale-95"
                >
                    {{ d.status.replace('_', ' ') }}
                </button>
            </div>

            <p v-if="!dues?.length" class="p-10 text-center text-sm text-[#7d6272]">
                Belum ada tagihan. Generate tagihan bulan ini terlebih dahulu.
            </p>
        </div>
    </DashboardLayout>
</template>