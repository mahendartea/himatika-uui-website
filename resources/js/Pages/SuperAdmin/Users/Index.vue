<script setup>
import { Head, useForm, usePage, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import DashboardLayout from '@/Layouts/DashboardLayout.vue'

const props = defineProps({
    users: { type: Array, default: () => [] },
    divisions: { type: Array, default: () => [] },
})

const page = usePage()

const roleOptions = [
    { value: 'kahim', label: 'Kahim' },
    { value: 'wakahim', label: 'Wakahim' },
    { value: 'sekben', label: 'Sekben (Sekretaris & Bendahara)' },
    { value: 'kadiv', label: 'Kadiv' },
    { value: 'anggota', label: 'Anggota' },
]

const statusOptions = [
    { value: 'all', label: 'Semua status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
    { value: 'default-pass', label: 'Wajib ganti sandi' },
]

// ---------- modal kredensial sekali tampil (SEC-01 / SEC-02) ----------

const generatedCredential = ref(null)
const copied = ref(false)

watch(
    () => page.props.flash?.generated_credential,
    (cred) => {
        if (cred) {
            generatedCredential.value = cred
            copied.value = false
        }
    },
    { immediate: true },
)

const closeCredentialModal = () => {
    generatedCredential.value = null
    copied.value = false
}

const copyCredential = async () => {
    if (!generatedCredential.value) return
    const cred = generatedCredential.value
    const text = `Akun HIMATIKA UUI\nNama: ${cred.name}\nNIM: ${cred.nim}\nSandi Sementara: ${cred.password}\n(Wajib ganti sandi saat login pertama)`

    try {
        await navigator.clipboard.writeText(text)
        copied.value = true
    } catch {
        copied.value = false
    }
}

// ---------- form tambah ----------

const form = useForm({
    nim: '',
    name: '',
    division_id: '',
    role: 'anggota',
    jabatan_detail: '',
    angkatan: '2025',
    is_public: true,
})

const submit = () => {
    form.post(route('superadmin.users.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('nim', 'name', 'jabatan_detail'),
    })
}

// ---------- form edit ----------

const editingUser = ref(null)

const editForm = useForm({
    nim: '',
    name: '',
    division_id: '',
    role: 'anggota',
    jabatan_detail: '',
    angkatan: '',
    is_public: true,
    reset_to_default: false,
})

const openEdit = (user) => {
    editingUser.value = user
    editForm.clearErrors()
    editForm.nim = user.nim
    editForm.name = user.name
    editForm.division_id = user.division_id || ''
    editForm.role = user.role
    editForm.jabatan_detail = user.jabatan_detail || ''
    editForm.angkatan = user.angkatan || ''
    editForm.is_public = Boolean(user.is_public)
    editForm.reset_to_default = false
}

const closeEdit = () => {
    if (editForm.processing) return
    editingUser.value = null
}

const submitEdit = () => {
    editForm.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('superadmin.users.update', editingUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null
        },
    })
}

// ---------- konfirmasi ----------

const confirmState = ref(null)

const askConfirm = (options) => {
    confirmState.value = options
}

const closeConfirm = () => {
    confirmState.value = null
}

const runConfirm = () => {
    const action = confirmState.value?.action
    confirmState.value = null
    action?.()
}

const resetPassword = (user) => {
    askConfirm({
        title: 'Reset password unik',
        message: `Password baru acak yang unik akan dibuat untuk ${user.name} (${user.nim}) dan sesi aktifnya akan diputus.`,
        confirmLabel: 'Buat sandi baru',
        tone: 'warn',
        action: () => router.post(route('superadmin.users.reset-password', user.id), { _method: 'patch' }, { preserveScroll: true }),
    })
}

const deleteUser = (user) => {
    askConfirm({
        title: 'Hapus akun permanen',
        message: `Akun ${user.name} (${user.nim}) akan dihapus permanen. Data tidak bisa dikembalikan.`,
        confirmLabel: 'Hapus akun',
        tone: 'danger',
        action: () => router.post(route('superadmin.users.destroy', user.id), { _method: 'delete' }, { preserveScroll: true }),
    })
}

const toggleActive = (user) => {
    router.post(route('superadmin.users.toggle-active', user.id), { _method: 'patch' }, { preserveScroll: true })
}

// ---------- pencarian & filter ----------

const search = ref('')
const roleFilter = ref('all')
const statusFilter = ref('all')

const roleFilterOptions = computed(() => {
    const known = roleOptions.map((r) => r.value)
    const extra = [...new Set(props.users.map((u) => u.role))].filter((r) => r && !known.includes(r))
    return [
        { value: 'all', label: 'Semua role' },
        ...roleOptions.map((r) => ({ value: r.value, label: r.label.split(' (')[0] })),
        ...extra.map((r) => ({ value: r, label: r })),
    ]
})

const filteredUsers = computed(() => {
    const q = search.value.trim().toLowerCase()

    return props.users.filter((u) => {
        if (q) {
            const haystack = `${u.name} ${u.nim} ${u.jabatan_detail ?? ''}`.toLowerCase()
            if (!haystack.includes(q)) return false
        }

        if (roleFilter.value !== 'all' && u.role !== roleFilter.value) return false

        if (statusFilter.value === 'active' && !u.is_active) return false
        if (statusFilter.value === 'inactive' && u.is_active) return false
        if (statusFilter.value === 'default-pass' && !u.must_change_pass) return false

        return true
    })
})

const hasFilter = computed(
    () => search.value.trim() || roleFilter.value !== 'all' || statusFilter.value !== 'all',
)

const clearFilters = () => {
    search.value = ''
    roleFilter.value = 'all'
    statusFilter.value = 'all'
}

const initial = (name) => (name ? String(name).trim().charAt(0).toUpperCase() : '?')

// ---------- keyboard & scroll lock ----------

const handleKeyboard = (event) => {
    if (event.key !== 'Escape') return
    if (generatedCredential.value) return closeCredentialModal()
    if (confirmState.value) return closeConfirm()
    if (editingUser.value) return closeEdit()
}

watch([editingUser, confirmState, generatedCredential], ([edit, confirm, cred]) => {
    document.body.style.overflow = edit || confirm || cred ? 'hidden' : ''
})

onMounted(() => window.addEventListener('keydown', handleKeyboard))

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyboard)
    document.body.style.overflow = ''
})
</script>

<template>
    <Head title="Kelola Akun Pengurus | HIMATIKA UUI">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        >
    </Head>

    <DashboardLayout>
        <div class="um">
            <!-- HEADER -->
            <header class="um-header" style="--i: 0">
                <h1>Kelola Akun Pengurus dan Anggota</h1>
                <p>Setiap akun baru maupun hasil reset sandi mendapatkan sandi acak unik sekali tampil dan wajib langsung diganti saat login pertama.</p>
            </header>

            <!-- FORM TAMBAH -->
            <form class="um-card um-form" style="--i: 1" @submit.prevent="submit">
                <div class="um-card-head">
                    <h2>Tambah akun baru</h2>
                </div>

                <div class="um-fields">
                    <div class="um-field">
                        <label for="new-nim">NIM</label>
                        <input id="new-nim" v-model="form.nim" type="text" inputmode="numeric" required placeholder="Contoh: 230590304001">
                        <span v-if="form.errors.nim" class="um-error">{{ form.errors.nim }}</span>
                    </div>

                    <div class="um-field">
                        <label for="new-name">Nama lengkap</label>
                        <input id="new-name" v-model="form.name" type="text" required placeholder="Nama pengurus">
                        <span v-if="form.errors.name" class="um-error">{{ form.errors.name }}</span>
                    </div>

                    <div class="um-field">
                        <label for="new-role">Role sistem</label>
                        <select id="new-role" v-model="form.role">
                            <option v-for="role in roleOptions" :key="role.value" :value="role.value">{{ role.label }}</option>
                        </select>
                        <span v-if="form.errors.role" class="um-error">{{ form.errors.role }}</span>
                    </div>

                    <div class="um-field">
                        <label for="new-division">Divisi</label>
                        <select id="new-division" v-model="form.division_id">
                            <option value="">Pilih divisi</option>
                            <option v-for="div in divisions" :key="div.id" :value="div.id">{{ div.name }}</option>
                        </select>
                        <span v-if="form.errors.division_id" class="um-error">{{ form.errors.division_id }}</span>
                    </div>

                    <div class="um-field">
                        <label for="new-jabatan">Detail jabatan</label>
                        <input id="new-jabatan" v-model="form.jabatan_detail" type="text" required placeholder="Misal: Sekretaris dan Bendahara">
                        <span v-if="form.errors.jabatan_detail" class="um-error">{{ form.errors.jabatan_detail }}</span>
                    </div>

                    <div class="um-field">
                        <label for="new-angkatan">Angkatan</label>
                        <input id="new-angkatan" v-model="form.angkatan" type="text" inputmode="numeric" placeholder="2025">
                        <span v-if="form.errors.angkatan" class="um-error">{{ form.errors.angkatan }}</span>
                    </div>
                </div>

                <div class="um-form-footer">
                    <label class="um-switch">
                        <input v-model="form.is_public" type="checkbox">
                        <span class="track" aria-hidden="true"></span>
                        <span>Tampilkan di struktur kepengurusan (halaman Welcome)</span>
                    </label>

                    <button type="submit" class="um-btn um-btn-solid" :disabled="form.processing">
                        <span v-if="form.processing" class="um-spinner" aria-hidden="true"></span>
                        <svg v-else viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        {{ form.processing ? 'Menyimpan...' : 'Buat akun pengurus' }}
                    </button>
                </div>
            </form>

            <!-- DAFTAR AKUN -->
            <section class="um-card um-list" style="--i: 2">
                <div class="um-toolbar">
                    <div class="um-search">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input v-model="search" type="search" placeholder="Cari nama, NIM, atau jabatan" aria-label="Cari akun">
                    </div>

                    <select v-model="roleFilter" class="um-select" aria-label="Filter role">
                        <option v-for="opt in roleFilterOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>

                    <select v-model="statusFilter" class="um-select" aria-label="Filter status">
                        <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                </div>

                <div class="um-count">
                    <span>Menampilkan <strong>{{ filteredUsers.length }}</strong> dari {{ users.length }} akun</span>
                    <button v-if="hasFilter" type="button" class="um-clear" @click="clearFilters">Reset filter</button>
                </div>

                <div v-if="filteredUsers.length" class="um-table-wrap">
                    <table class="um-table">
                        <thead>
                            <tr>
                                <th>Nama dan NIM</th>
                                <th>Role dan divisi</th>
                                <th>Status</th>
                                <th class="right">Aksi</th>
                            </tr>
                        </thead>

                        <TransitionGroup name="row" tag="tbody" appear>
                            <tr v-for="(u, index) in filteredUsers" :key="u.id" :style="{ '--n': Math.min(index, 12) }">
                                <td>
                                    <div class="um-person">
                                        <span class="um-avatar">{{ initial(u.name) }}</span>
                                        <div>
                                            <strong>{{ u.name }}</strong>
                                            <small>NIM {{ u.nim }}<template v-if="u.jabatan_detail"> · {{ u.jabatan_detail }}</template></small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="um-role">{{ u.role }}</span>
                                    <small class="um-division">{{ u.division?.name || 'Non-divisi' }}</small>
                                </td>

                                <td>
                                    <div class="um-status">
                                        <span class="um-pill" :class="u.is_active ? 'pill-ok' : 'pill-danger'">
                                            <i></i>{{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        <span v-if="u.must_change_pass" class="um-pill pill-warn">Wajib ganti password</span>
                                    </div>
                                </td>

                                <td class="right">
                                    <div v-if="u.role !== 'superadmin'" class="um-actions">
                                        <button type="button" class="um-act act-edit" @click="openEdit(u)">Edit</button>
                                        <button type="button" class="um-act act-warn" @click="resetPassword(u)">Reset sandi</button>
                                        <button type="button" class="um-act act-neutral" @click="toggleActive(u)">
                                            {{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        <button type="button" class="um-act act-danger" @click="deleteUser(u)">Hapus</button>
                                    </div>
                                    <span v-else class="um-root">System root</span>
                                </td>
                            </tr>
                        </TransitionGroup>
                    </table>
                </div>

                <div v-else class="um-empty">
                    <strong>{{ hasFilter ? 'Tidak ada akun yang cocok' : 'Belum ada akun' }}</strong>
                    <p>
                        {{ hasFilter ? 'Coba ubah kata kunci atau filter yang dipakai.' : 'Akun yang kamu buat akan tampil di sini.' }}
                    </p>
                    <button v-if="hasFilter" type="button" class="um-btn um-btn-outline" @click="clearFilters">
                        Reset filter
                    </button>
                </div>
            </section>
        </div>

        <!-- MODAL KREDENSIAL SEKALI TAMPIL (SEC-01 / SEC-02) -->
        <Transition name="modal">
            <div v-if="generatedCredential" class="um-overlay" @click.self="closeCredentialModal">
                <div
                    class="um-panel um-cred"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="cred-title"
                >
                    <div class="um-panel-head">
                        <div>
                            <h3 id="cred-title">{{ generatedCredential.action }}</h3>
                            <p>Sandi sementara ini hanya ditampilkan satu kali dan tidak tersimpan di log sistem.</p>
                        </div>
                        <button type="button" class="um-close" aria-label="Tutup" @click="closeCredentialModal">×</button>
                    </div>

                    <div class="um-cred-box">
                        <div class="um-cred-row">
                            <span>Nama Pengurus</span>
                            <strong>{{ generatedCredential.name }}</strong>
                        </div>
                        <div class="um-cred-row">
                            <span>NIM (Login)</span>
                            <code>{{ generatedCredential.nim }}</code>
                        </div>
                        <div class="um-cred-row">
                            <span>Sandi Sementara Unik</span>
                            <code class="um-cred-pass">{{ generatedCredential.password }}</code>
                        </div>
                    </div>

                    <p class="um-cred-note">
                        Kirimkan kredensial ini secara pribadi ke pengurus terkait. Sistem akan memaksa penggantian sandi begitu akun pertama kali masuk.
                    </p>

                    <div class="um-panel-footer">
                        <button type="button" class="um-btn um-btn-outline" @click="copyCredential">
                            {{ copied ? 'Tersalin ke clipboard!' : 'Salin kredensial' }}
                        </button>
                        <button type="button" class="um-btn um-btn-solid" @click="closeCredentialModal">
                            Sudah dicatat
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- MODAL EDIT -->
        <Transition name="modal">
            <div v-if="editingUser" class="um-overlay" @click.self="closeEdit">
                <form
                    class="um-panel"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="edit-title"
                    @submit.prevent="submitEdit"
                >
                    <div class="um-panel-head">
                        <div>
                            <h3 id="edit-title">Edit data atau pergantian pengurus</h3>
                            <p>{{ editingUser.name }} · NIM {{ editingUser.nim }}</p>
                        </div>
                        <button type="button" class="um-close" aria-label="Tutup" @click="closeEdit">×</button>
                    </div>

                    <div class="um-fields two">
                        <div class="um-field">
                            <label for="edit-nim">NIM</label>
                            <input id="edit-nim" v-model="editForm.nim" type="text" inputmode="numeric" required>
                            <span v-if="editForm.errors.nim" class="um-error">{{ editForm.errors.nim }}</span>
                        </div>

                        <div class="um-field">
                            <label for="edit-name">Nama lengkap</label>
                            <input id="edit-name" v-model="editForm.name" type="text" required>
                            <span v-if="editForm.errors.name" class="um-error">{{ editForm.errors.name }}</span>
                        </div>

                        <div class="um-field">
                            <label for="edit-role">Role sistem</label>
                            <select id="edit-role" v-model="editForm.role">
                                <option v-for="role in roleOptions" :key="role.value" :value="role.value">{{ role.label.split(' (')[0] }}</option>
                            </select>
                            <span v-if="editForm.errors.role" class="um-error">{{ editForm.errors.role }}</span>
                        </div>

                        <div class="um-field">
                            <label for="edit-division">Divisi</label>
                            <select id="edit-division" v-model="editForm.division_id">
                                <option value="">Non-divisi</option>
                                <option v-for="div in divisions" :key="div.id" :value="div.id">{{ div.name }}</option>
                            </select>
                            <span v-if="editForm.errors.division_id" class="um-error">{{ editForm.errors.division_id }}</span>
                        </div>

                        <div class="um-field">
                            <label for="edit-jabatan">Detail jabatan</label>
                            <input id="edit-jabatan" v-model="editForm.jabatan_detail" type="text" required>
                            <span v-if="editForm.errors.jabatan_detail" class="um-error">{{ editForm.errors.jabatan_detail }}</span>
                        </div>

                        <div class="um-field">
                            <label for="edit-angkatan">Angkatan</label>
                            <input id="edit-angkatan" v-model="editForm.angkatan" type="text" inputmode="numeric">
                            <span v-if="editForm.errors.angkatan" class="um-error">{{ editForm.errors.angkatan }}</span>
                        </div>
                    </div>

                    <div class="um-options">
                        <label class="um-switch">
                            <input v-model="editForm.is_public" type="checkbox">
                            <span class="track" aria-hidden="true"></span>
                            <span>Tampilkan di halaman Welcome</span>
                        </label>

                        <label class="um-switch warn">
                            <input v-model="editForm.reset_to_default" type="checkbox">
                            <span class="track" aria-hidden="true"></span>
                            <span>Buat sandi acak sementara baru (centang jika pergantian ke orang baru)</span>
                        </label>
                    </div>

                    <div class="um-panel-footer">
                        <button type="button" class="um-btn um-btn-outline" @click="closeEdit">Batal</button>
                        <button type="submit" class="um-btn um-btn-solid" :disabled="editForm.processing">
                            <span v-if="editForm.processing" class="um-spinner" aria-hidden="true"></span>
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </Transition>

        <!-- MODAL KONFIRMASI -->
        <Transition name="modal">
            <div v-if="confirmState" class="um-overlay" @click.self="closeConfirm">
                <div
                    class="um-panel um-confirm"
                    :class="`tone-${confirmState.tone}`"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="confirm-title"
                    aria-describedby="confirm-message"
                >
                    <div class="um-confirm-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 9v4M12 17h.01" />
                            <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" />
                        </svg>
                    </div>

                    <h3 id="confirm-title">{{ confirmState.title }}</h3>
                    <p id="confirm-message">{{ confirmState.message }}</p>

                    <div class="um-panel-footer center">
                        <button type="button" class="um-btn um-btn-outline" @click="closeConfirm">Batal</button>
                        <button type="button" class="um-btn um-btn-confirm" @click="runConfirm">
                            {{ confirmState.confirmLabel }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </DashboardLayout>
</template>

<style scoped>
.um {
    --burgundy: #790d35;
    --burgundy-dark: #4b061e;
    --burgundy-light: #a72c5b;
    --pink: #f5dce7;
    --text-dark: #321321;
    --muted: #7d6272;
    --line: #efdce5;
    --ease: cubic-bezier(.2, .8, .2, 1);

    display: flex;
    flex-direction: column;
    gap: 22px;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: var(--text-dark);
    -webkit-font-smoothing: antialiased;
}

.um *,
.um *::before,
.um *::after { box-sizing: border-box; }

.um button,
.um input,
.um select { font: inherit; }

.um button { cursor: pointer; }

.um :focus-visible,
.um-overlay :focus-visible {
    outline: 2px solid var(--burgundy-light);
    outline-offset: 2px;
}

.um-header,
.um-card {
    animation: umUp .7s var(--ease) both;
    animation-delay: calc(var(--i, 0) * 90ms);
}

/* ---------- HEADER ---------- */

.um-header h1 {
    margin: 0 0 6px;
    font-size: clamp(22px, 3vw, 28px);
    font-weight: 900;
    letter-spacing: -.03em;
}

.um-header p {
    max-width: 70ch;
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.65;
}

/* ---------- KARTU & FORM ---------- */

.um-card {
    padding: 26px;
    border: 1px solid var(--line);
    border-radius: 20px;
    background: white;
}

.um-card-head h2 {
    margin: 0 0 20px;
    font-size: 16px;
    font-weight: 800;
}

.um-fields {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.um-fields.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }

.um-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.um-field label {
    font-size: 13px;
    font-weight: 700;
}

.um-field input,
.um-field select,
.um-select {
    width: 100%;
    height: 46px;
    padding: 0 14px;
    border: 1px solid #e9cbd9;
    border-radius: 11px;
    outline: none;
    color: var(--text-dark);
    background: #fffafd;
    font-size: 14px;
    transition: border-color .25s, box-shadow .25s, background .25s;
}

.um-field select,
.um-select {
    padding-right: 38px;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23a88b9b' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    cursor: pointer;
}

.um-field input::placeholder { color: #b59aa9; }

.um-field input:focus,
.um-field select:focus,
.um-select:focus {
    border-color: var(--burgundy-light);
    background-color: white;
    box-shadow: 0 0 0 4px rgba(167, 44, 91, .12);
}

.um-error {
    color: #b3173f;
    font-size: 12px;
    line-height: 1.5;
    animation: umShake .4s ease;
}

.um-form-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid #f6eaf0;
}

/* ---------- SWITCH ---------- */

.um-switch {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    color: var(--muted);
    font-size: 13px;
    font-weight: 500;
    line-height: 1.5;
    cursor: pointer;
}

.um-switch input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.um-switch .track {
    position: relative;
    flex: 0 0 40px;
    width: 40px;
    height: 24px;
    border-radius: 999px;
    background: #e3cfd9;
    transition: background .3s;
}

.um-switch .track::after {
    content: '';
    position: absolute;
    top: 3px;
    left: 3px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: white;
    box-shadow: 0 2px 6px rgba(75, 6, 30, .25);
    transition: transform .35s var(--ease);
}

.um-switch input:checked + .track { background: var(--burgundy); }
.um-switch input:checked + .track::after { transform: translateX(16px); }
.um-switch.warn input:checked + .track { background: #c47d0a; }
.um-switch input:focus-visible + .track { outline: 2px solid var(--burgundy-light); outline-offset: 3px; }

/* ---------- TOMBOL ---------- */

.um-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 11px 22px;
    overflow: hidden;
    border: 1px solid transparent;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 700;
    transition: transform .3s var(--ease), box-shadow .3s, background .3s, border-color .3s, color .3s;
}

.um-btn::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 30%, rgba(255, 255, 255, .28) 50%, transparent 70%);
    transform: translateX(-120%);
    transition: transform .7s var(--ease);
}

.um-btn:hover:not(:disabled)::before { transform: translateX(120%); }
.um-btn:hover:not(:disabled) { transform: translateY(-2px); }
.um-btn:active:not(:disabled) { transform: scale(.98); }
.um-btn:disabled { opacity: .65; cursor: not-allowed; }

.um-btn-solid {
    color: white;
    background: linear-gradient(120deg, #a72c5b, #790d35);
    box-shadow: 0 10px 26px rgba(75, 6, 30, .26);
}

.um-btn-solid:hover:not(:disabled) { box-shadow: 0 14px 32px rgba(75, 6, 30, .36); }

.um-btn-outline {
    color: var(--burgundy);
    border-color: #e3bfd0;
    background: white;
}

.um-btn-outline:hover:not(:disabled) { border-color: var(--burgundy); background: #fdf5f9; }

.um-btn-confirm {
    color: white;
    background: var(--burgundy);
}

.tone-warn .um-btn-confirm { background: #b06a00; }
.tone-danger .um-btn-confirm { background: #b3173f; }

.um-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, .35);
    border-top-color: white;
    border-radius: 50%;
    animation: umSpin .7s linear infinite;
}

/* ---------- TOOLBAR ---------- */

.um-toolbar {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 190px 190px;
    gap: 12px;
}

.um-search {
    position: relative;
    display: flex;
    align-items: center;
    color: #a88b9b;
}

.um-search svg {
    position: absolute;
    left: 14px;
    pointer-events: none;
}

.um-search input {
    width: 100%;
    height: 46px;
    padding: 0 14px 0 44px;
    border: 1px solid #e9cbd9;
    border-radius: 11px;
    outline: none;
    color: var(--text-dark);
    background: #fffafd;
    font-size: 14px;
    transition: border-color .25s, box-shadow .25s, background .25s;
}

.um-search input::placeholder { color: #b59aa9; }

.um-search input:focus {
    border-color: var(--burgundy-light);
    background: white;
    box-shadow: 0 0 0 4px rgba(167, 44, 91, .12);
}

.um-search:focus-within { color: var(--burgundy); }

.um-count {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 16px 0 6px;
    color: var(--muted);
    font-size: 13px;
}

.um-count strong { color: var(--burgundy); font-weight: 800; }

.um-clear {
    padding: 6px 14px;
    border: 1px solid #e3bfd0;
    border-radius: 999px;
    color: var(--burgundy);
    background: white;
    font-size: 12px;
    font-weight: 700;
    transition: color .25s, background .25s;
}

.um-clear:hover { color: white; background: var(--burgundy); }

/* ---------- TABEL ---------- */

.um-table-wrap { overflow-x: auto; }

.um-table {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
    text-align: left;
}

.um-table th {
    padding: 12px 14px;
    border-bottom: 1px solid var(--line);
    color: var(--muted);
    font-size: 12px;
    font-weight: 700;
}

.um-table td {
    padding: 15px 14px;
    border-bottom: 1px solid #f6eaf0;
    font-size: 13px;
    vertical-align: middle;
}

.um-table th:first-child,
.um-table td:first-child { padding-left: 4px; }

.um-table th:last-child,
.um-table td:last-child { padding-right: 4px; }

.um-table tbody tr { transition: background .25s; }
.um-table tbody tr:hover { background: #fdf5f9; }
.um-table tbody tr:last-child td { border-bottom: 0; }

.right { text-align: right; }

.um-person {
    display: flex;
    align-items: center;
    gap: 12px;
}

.um-avatar {
    display: grid;
    place-items: center;
    flex: 0 0 40px;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    color: white;
    background: linear-gradient(145deg, #a72c5b, #4b061e);
    font-size: 15px;
    font-weight: 800;
    transition: transform .4s var(--ease);
}

tr:hover .um-avatar { transform: scale(1.08); }

.um-person strong { display: block; font-size: 14px; font-weight: 700; }

.um-person small,
.um-division {
    display: block;
    margin-top: 3px;
    color: var(--muted);
    font-size: 12px;
}

.um-division { margin-top: 6px; }

.um-role {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 7px;
    color: var(--burgundy-dark);
    background: #f1e4ea;
    font-size: 12px;
    font-weight: 700;
    text-transform: capitalize;
}

.um-status {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
}

.um-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}

.um-pill i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
}

.pill-ok { color: #17653f; background: #dff5e9; }
.pill-danger { color: #a3123a; background: #fde1e8; }
.pill-warn { color: #92600a; background: #fdecc2; }

.um-actions {
    display: inline-flex;
    flex-wrap: nowrap;
    gap: 6px;
}

.um-act {
    padding: 7px 12px;
    border: 1px solid transparent;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    transition: color .25s, background .25s, border-color .25s, transform .3s var(--ease);
}

.um-act:hover { transform: translateY(-2px); }

.act-edit { color: var(--burgundy); background: #f9e8ef; }
.act-edit:hover { color: white; background: var(--burgundy); }

.act-warn { color: #92600a; background: #fdf0d3; }
.act-warn:hover { color: white; background: #b06a00; }

.act-neutral { color: #5a4452; background: #f1e9ee; }
.act-neutral:hover { color: white; background: #5a4452; }

.act-danger { color: #a3123a; background: #fde4ea; }
.act-danger:hover { color: white; background: #b3173f; }

.um-root {
    color: #a88b9b;
    font-size: 12px;
    font-style: italic;
}

.um-empty {
    padding: 50px 20px;
    border: 1px dashed #e3c3d3;
    border-radius: 16px;
    text-align: center;
}

.um-empty strong { display: block; font-size: 16px; font-weight: 800; }

.um-empty p {
    margin: 6px 0 18px;
    color: var(--muted);
    font-size: 13px;
}

.row-enter-active { transition: opacity .45s ease, transform .5s var(--ease); transition-delay: calc(var(--n, 0) * 40ms); }
.row-leave-active { transition: opacity .2s ease; }
.row-enter-from { opacity: 0; transform: translateX(-14px); }
.row-leave-to { opacity: 0; }

/* ---------- MODAL ---------- */

.um-overlay {
    position: fixed;
    inset: 0;
    z-index: 200;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    overflow-y: auto;
    background: rgba(30, 2, 14, .65);
    backdrop-filter: blur(6px);
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: var(--text-dark);
}

.um-overlay *,
.um-overlay *::before,
.um-overlay *::after { box-sizing: border-box; }

.um-overlay button,
.um-overlay input,
.um-overlay select { font: inherit; }

.um-overlay button { cursor: pointer; }

.um-panel {
    --burgundy: #790d35;
    --burgundy-dark: #4b061e;
    --burgundy-light: #a72c5b;
    --muted: #7d6272;
    --text-dark: #321321;
    --ease: cubic-bezier(.2, .8, .2, 1);

    width: 100%;
    max-width: 640px;
    padding: 28px;
    border-radius: 22px;
    background: white;
    box-shadow: 0 30px 80px rgba(20, 0, 9, .45);
}

.um-cred { max-width: 480px; }

.um-cred-box {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px 18px;
    border: 1px solid #efdce5;
    border-radius: 14px;
    background: #fffafd;
}

.um-cred-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
}

.um-cred-row span { color: var(--muted); }

.um-cred-row code {
    padding: 4px 10px;
    border-radius: 8px;
    background: #f5dce7;
    color: var(--burgundy-dark);
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 13px;
    font-weight: 700;
}

.um-cred-pass {
    letter-spacing: .04em;
    font-size: 14px !important;
}

.um-cred-note {
    margin: 14px 0 0;
    color: var(--muted);
    font-size: 12.5px;
    line-height: 1.6;
}

.um-panel-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 22px;
    padding-bottom: 18px;
    border-bottom: 1px solid #f3e3ea;
}

.um-panel-head h3 { margin: 0 0 4px; font-size: 18px; font-weight: 800; letter-spacing: -.02em; }
.um-panel-head p { margin: 0; color: var(--muted); font-size: 13px; }

.um-close {
    display: grid;
    place-items: center;
    flex: 0 0 38px;
    width: 38px;
    height: 38px;
    border: 0;
    border-radius: 50%;
    color: #a88b9b;
    background: #f9f0f4;
    font-size: 24px;
    line-height: 1;
    transition: color .25s, background .25s, transform .4s var(--ease);
}

.um-close:hover { color: white; background: var(--burgundy); transform: rotate(90deg); }

.um-options {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-top: 22px;
    padding-top: 20px;
    border-top: 1px solid #f3e3ea;
}

.um-panel-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 26px;
}

.um-panel-footer.center { justify-content: center; }

.um-confirm {
    max-width: 420px;
    text-align: center;
}

.um-confirm-icon {
    display: grid;
    place-items: center;
    width: 56px;
    height: 56px;
    margin: 0 auto 18px;
    border-radius: 18px;
    color: var(--burgundy);
    background: #f9e8ef;
    animation: umPop .5s var(--ease) .1s both;
}

.tone-warn .um-confirm-icon { color: #b06a00; background: #fdf0d3; }
.tone-danger .um-confirm-icon { color: #b3173f; background: #fde4ea; }

.um-confirm h3 { margin: 0 0 8px; font-size: 19px; font-weight: 800; letter-spacing: -.02em; }

.um-confirm p {
    margin: 0;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
}

.modal-enter-active,
.modal-leave-active { transition: opacity .3s ease; }

.modal-enter-active .um-panel,
.modal-leave-active .um-panel { transition: transform .45s var(--ease), opacity .3s ease; }

.modal-enter-from,
.modal-leave-to { opacity: 0; }

.modal-enter-from .um-panel { opacity: 0; transform: translateY(24px) scale(.96); }
.modal-leave-to .um-panel { opacity: 0; transform: translateY(10px) scale(.98); }

/* ---------- ANIMASI ---------- */

@keyframes umUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes umSpin { to { transform: rotate(360deg); } }

@keyframes umShake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px); }
    75% { transform: translateX(4px); }
}

@keyframes umPop {
    from { opacity: 0; transform: scale(.5); }
    to { opacity: 1; transform: scale(1); }
}

/* ---------- RESPONSIVE ---------- */

@media (max-width: 960px) {
    .um-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .um-toolbar { grid-template-columns: 1fr 1fr; }
    .um-search { grid-column: 1 / -1; }
}

@media (max-width: 600px) {
    .um-card { padding: 20px 16px; }
    .um-fields,
    .um-fields.two,
    .um-toolbar { grid-template-columns: 1fr; }
    .um-form-footer { flex-direction: column; align-items: stretch; }
    .um-form-footer .um-btn { width: 100%; }
    .um-panel { padding: 22px 18px; }
    .um-panel-footer { flex-direction: column-reverse; }
    .um-panel-footer .um-btn { width: 100%; }
}

@media (prefers-reduced-motion: reduce) {
    .um *,
    .um *::before,
    .um *::after,
    .um-overlay *,
    .um-overlay *::before,
    .um-overlay *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        animation-delay: 0ms !important;
        transition-duration: .01ms !important;
        transition-delay: 0ms !important;
    }
}
</style>