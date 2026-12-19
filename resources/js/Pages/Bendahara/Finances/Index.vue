<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { handleRupiahInput } from '@/Utils/formatters';

const props = defineProps({
    finances: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({ income: 0, expense: 0, balance: 0 }),
    },
});

const proofInput = ref(null);

const form = useForm({
    type: 'pemasukan',
    category: '',
    amount: 0,
    transaction_date: new Date().toISOString().slice(0, 10),
    description: '',
    proof_file: null,
});

const nominalDisplay = ref('');

const onInputNominal = (e) => {
    const res = handleRupiahInput(e.target.value);
    nominalDisplay.value = res.display;
    form.amount = res.raw;
};

const handleProofChange = (e) => {
    const rawFile = e.target.files?.[0];
    if (!rawFile) {
        form.proof_file = null;
        return;
    }

    const ext = rawFile.name.split('.').pop()?.toLowerCase() || 'jpg';
    form.proof_file = new File([rawFile], `bukti_${Date.now()}.${ext}`, {
        type: rawFile.type,
    });
};

const totalPemasukan = computed(() =>
    props.finances
        .filter((f) => f.type === 'pemasukan')
        .reduce((acc, item) => acc + Number(item.amount || 0), 0)
);

const totalPengeluaran = computed(() =>
    props.finances
        .filter((f) => f.type === 'pengeluaran')
        .reduce((acc, item) => acc + Number(item.amount || 0), 0)
);

const saldoAkhir = computed(() => totalPemasukan.value - totalPengeluaran.value);

const submit = () => {
    form.post(route('sekben.finances.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('category', 'amount', 'description', 'proof_file');
            nominalDisplay.value = '';
            if (proofInput.value) {
                proofInput.value.value = '';
            }
        },
    });
};

const hapusTransaksi = (id) => {
    if (confirm('Yakin ingin menghapus catatan transaksi ini?')) {
        router.post(
            route('sekben.finances.destroy', id),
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

const errorText = 'mt-1.5 text-xs font-medium text-rose-600';
</script>

<template>
    <Head title="Arus Kas Himpunan" />

    <DashboardLayout>
        <div class="space-y-8">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-[#321321] sm:text-2xl">
                    Catatan Pemasukan &amp; Pengeluaran Himpunan
                </h1>
                <p class="mt-1 text-sm text-[#7d6272]">
                    Kelola buku kas umum HIMATIKA secara transparan dan terarsip.
                </p>
                <div class="mt-4 h-[3px] w-14 rounded-full bg-gradient-to-r from-[#790d35] to-[#e7a9c3]"></div>
            </div>

            <!-- Ringkasan Saldo -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-[#efd7e2] bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#7d6272]">Total Pemasukan</p>
                    </div>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-emerald-600">
                        {{ $formatRupiah(totalPemasukan) }}
                    </p>
                </div>

                <div class="rounded-2xl border border-[#efd7e2] bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#7d6272]">Total Pengeluaran</p>
                    </div>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-rose-600">
                        {{ $formatRupiah(totalPengeluaran) }}
                    </p>
                </div>

                <div
                    class="rounded-2xl bg-gradient-to-br from-[#360416] to-[#790d35] p-5 text-white shadow-lg shadow-[#4b061e]/25"
                >
                    <p class="text-xs font-bold uppercase tracking-wider text-[#e7a9c3]">Saldo Kas Saat Ini</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight">{{ $formatRupiah(saldoAkhir) }}</p>
                </div>
            </div>

            <!-- Form Input Transaksi -->
            <form
                @submit.prevent="submit"
                class="space-y-5 rounded-2xl border border-[#efd7e2] bg-[#fffafd] p-6 shadow-sm sm:p-8"
            >
                <h2 class="text-base font-bold text-[#321321]">Catat transaksi baru</h2>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label :class="label">Jenis Transaksi</label>
                        <select v-model="form.type" :class="field">
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                        <p v-if="form.errors.type" :class="errorText">{{ form.errors.type }}</p>
                    </div>

                    <div>
                        <label :class="label">Kategori</label>
                        <input
                            v-model="form.category"
                            type="text"
                            placeholder="Contoh: Kas Bulanan / Konsumsi"
                            :class="field"
                            required
                        />
                        <p v-if="form.errors.category" :class="errorText">{{ form.errors.category }}</p>
                    </div>

                    <div>
                        <label :class="label">Nominal (Rp)</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-[#a88b9b]">
                                Rp
                            </span>
                            <input
                                :value="nominalDisplay"
                                @input="onInputNominal"
                                type="text"
                                inputmode="numeric"
                                placeholder="0"
                                :class="[field, 'pl-10 font-bold tabular-nums']"
                                required
                            />
                        </div>
                        <p v-if="form.errors.amount" :class="errorText">{{ form.errors.amount }}</p>
                    </div>

                    <div>
                        <label :class="label">Tanggal Transaksi</label>
                        <input v-model="form.transaction_date" type="date" :class="field" required />
                        <p v-if="form.errors.transaction_date" :class="errorText">{{ form.errors.transaction_date }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label :class="label">Keterangan Detail</label>
                        <input
                            v-model="form.description"
                            type="text"
                            placeholder="Keterangan detail transaksi..."
                            :class="field"
                            required
                        />
                        <p v-if="form.errors.description" :class="errorText">{{ form.errors.description }}</p>
                    </div>

                    <div>
                        <label :class="label">Bukti Nota / Struk (Opsional)</label>
                        <input
                            ref="proofInput"
                            type="file"
                            accept="image/*,.pdf"
                            @change="handleProofChange"
                            :class="fileField"
                        />
                        <p v-if="form.errors.proof_file" :class="errorText">{{ form.errors.proof_file }}</p>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-gradient-to-br from-[#a72c5b] to-[#790d35] px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-[#4b061e]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#4b061e]/30 active:translate-y-0 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Transaksi' }}
                </button>
            </form>

            <!-- Daftar Riwayat Transaksi -->
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#321321]">Riwayat transaksi</h2>
                    <span class="rounded-full bg-[#f9e8ef] px-3 py-1 text-xs font-bold text-[#790d35]">
                        {{ finances.length }} transaksi
                    </span>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="item in finances"
                        :key="item.id"
                        class="flex items-center justify-between gap-4 rounded-2xl border border-[#efd7e2] bg-white p-4 shadow-sm transition hover:border-[#e3bfd0] hover:shadow-md hover:shadow-[#4b061e]/5 sm:p-5"
                    >
                        <div class="min-w-0">
                            <span
                                class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide"
                                :class="item.type === 'pemasukan' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                            >
                                {{ item.type === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran' }} • {{ item.category }}
                            </span>
                            <p class="mt-1.5 text-base font-extrabold text-[#321321]">
                                {{ $formatRupiah(item.amount) }}
                                <span class="font-medium text-[#7d6272]">— {{ item.description }}</span>
                            </p>
                            <p class="mt-0.5 text-xs text-[#a88b9b]">
                                Tanggal: {{ $formatTanggal(item.transaction_date) }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a
                                v-if="item.proof_file"
                                :href="route('sekben.finances.proof', item.id)"
                                class="rounded-lg border border-[#e3bfd0] px-3 py-2 text-xs font-bold text-[#790d35] transition hover:border-[#790d35] hover:bg-[#790d35] hover:text-white"
                            >
                                Lihat Bukti
                            </a>
                            <button
                                @click="hapusTransaksi(item.id)"
                                class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="finances.length === 0"
                        class="rounded-2xl border border-dashed border-[#e3c3d3] bg-white p-10 text-center text-sm text-[#7d6272]"
                    >
                        Belum ada catatan transaksi kas.
                    </div>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>