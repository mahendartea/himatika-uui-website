<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    nim: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const showHint = ref(false);
const year = new Date().getFullYear();

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Login Anggota | HIMATIKA UUI" />

    <div class="lg">
        <div class="lg-stage">
            <div class="lg-ribbon" aria-hidden="true"></div>

            <!-- sisi kiri: foto kampus + teks -->
            <section class="lg-hero">
                <div class="lg-photo" aria-hidden="true"></div>

                <div class="lg-hero-inner">
                    <Link :href="route('welcome')" class="lg-brand">
                        <img src="/images/logo-uui.png" alt="Logo UUI" />
                        <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" />
                        <div>
                            <strong>HIMATIKA</strong>
                            <span>Himpunan Mahasiswa Informatika</span>
                        </div>
                    </Link>

                    <div class="lg-copy">
                        <div class="lg-welcome">
                            <span>Selamat Datang di</span>
                            <i></i>
                        </div>
                        <h1>HIMATIKA</h1>
                        <h2>Bersama Membangun Inovasi di Dunia Teknologi</h2>
                        <p>
                            Mewadahi karya dan inovasi mahasiswa agar mampu berkontribusi nyata dalam kompetisi akademik maupun solusi teknologi bagi masyarakat
                        </p>
                    </div>

                    <small class="lg-hero-foot">Universitas Ubudiyah Indonesia</small>
                </div>
            </section>

            <!-- sisi kanan: kartu login -->
            <div class="lg-side">
                <svg class="lg-deco lg-deco-top" viewBox="0 0 220 220" aria-hidden="true">
                    <g fill="none" stroke="#c98aa5" stroke-width="3" stroke-linejoin="round">
                        <rect x="60" y="20" width="70" height="70" rx="22" transform="rotate(45 95 55)" />
                        <rect x="110" y="20" width="70" height="70" rx="22" transform="rotate(45 145 55)" />
                        <rect x="60" y="70" width="70" height="70" rx="22" transform="rotate(45 95 105)" />
                        <rect x="110" y="70" width="70" height="70" rx="22" transform="rotate(45 145 105)" />
                    </g>
                </svg>
                <svg class="lg-deco lg-deco-flower" viewBox="0 0 200 200" aria-hidden="true">
                    <g fill="#d89ab5" opacity=".7">
                        <ellipse cx="100" cy="52" rx="20" ry="46" />
                        <ellipse cx="100" cy="52" rx="20" ry="46" transform="rotate(72 100 100)" />
                        <ellipse cx="100" cy="52" rx="20" ry="46" transform="rotate(144 100 100)" />
                        <ellipse cx="100" cy="52" rx="20" ry="46" transform="rotate(216 100 100)" />
                        <ellipse cx="100" cy="52" rx="20" ry="46" transform="rotate(288 100 100)" />
                    </g>
                </svg>

                <section class="lg-card">
                    <Link :href="route('welcome')" class="lg-card-logo" aria-label="Kembali ke beranda">
                        <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" />
                    </Link>

                    <h3>Login Anggota</h3>
                    <p class="lg-card-sub">Masuk untuk mengakses akun Anda</p>

                    <form @submit.prevent="submit" novalidate>
                        <div class="lg-field">
                            <div class="lg-input" :class="{ 'is-error': form.errors.nim }">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4" />
                                    <path d="M4.5 20c.8-4 3.7-6 7.5-6s6.7 2 7.5 6" />
                                </svg>
                                <input
                                    id="nim"
                                    v-model="form.nim"
                                    type="text"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="NIM"
                                    aria-label="NIM (Nomor Induk Mahasiswa)"
                                />
                            </div>
                            <Transition name="lg-err">
                                <p v-if="form.errors.nim" class="lg-error">{{ form.errors.nim }}</p>
                            </Transition>
                        </div>

                        <div class="lg-field">
                            <div class="lg-input" :class="{ 'is-error': form.errors.password }">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="5" y="11" width="14" height="9.5" rx="2.5" />
                                    <path d="M8.5 11V8a3.5 3.5 0 0 1 7 0v3" />
                                </svg>
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Password"
                                    aria-label="Password"
                                />
                                <button
                                    type="button"
                                    class="lg-eye"
                                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                    @click="showPassword = !showPassword"
                                >
                                    <svg v-if="!showPassword" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                        <path d="M4 4l16 16" />
                                    </svg>
                                    <svg v-else viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </button>
                            </div>
                            <Transition name="lg-err">
                                <p v-if="form.errors.password" class="lg-error">{{ form.errors.password }}</p>
                            </Transition>
                        </div>

                        <div class="lg-row">
                            <label class="lg-check">
                                <input v-model="form.remember" type="checkbox" />
                                <span class="lg-box">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="m5 12.5 4.5 4.5L19 7.5" />
                                    </svg>
                                </span>
                                Ingat saya
                            </label>
                            <button type="button" class="lg-forgot" @click="showHint = !showHint">
                                Lupa password?
                            </button>
                        </div>

                        <Transition name="lg-hint">
                            <p v-if="showHint" class="lg-hint">Hubungi Super Admin untuk mengatur ulang password.</p>
                        </Transition>

                        <button type="submit" class="lg-submit" :disabled="form.processing">
                            <span v-if="form.processing" class="lg-spinner"></span>
                            {{ form.processing ? 'Memproses' : 'Masuk' }}
                            <svg v-if="!form.processing" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" />
                            </svg>
                        </button>
                    </form>
                </section>
            </div>
        </div>

        <!-- footer: bar lurus selebar layar, di bawah panggung -->
        <footer class="lg-footer">
            <span>© {{ year }} HIMATIKA UUI</span>
        </footer>
    </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.lg {
    --wine-950: #300313;
    --wine-900: #4b061e;
    --wine-800: #6a0a2c;
    --wine-700: #790d35;
    --wine-600: hwb(338 7% 72%);
    --pink-100: #f7dde8;
    --pink-200: #efc3d5;
    --serif: 'Playfair Display', Georgia, 'Times New Roman', serif;
    --ease: cubic-bezier(0.2, 0.8, 0.2, 1);
    --spring: cubic-bezier(0.34, 1.56, 0.64, 1);
    --cut: 72px;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    min-height: 100svh;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    color: var(--wine-900);
    background: #f6e6ee;
}

/* panggung */
.lg-stage {
    position: relative;
    flex: 1;
    display: grid;
    grid-template-columns: 56% 44%;
    min-height: 640px;
    overflow: hidden;
    background: linear-gradient(135deg, #fbeff4 0%, #f4dce7 100%);
}

.lg-ribbon {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: calc(56% + 28px);
    background: linear-gradient(160deg, var(--wine-900), var(--wine-600));
    clip-path: polygon(0 0, 100% 0, calc(100% - var(--cut)) 100%, 0 100%);
    animation: lgRibbon 1s var(--ease) both;
}

/* ---------- kiri ---------- */
.lg-hero {
    position: relative;
    z-index: 1;
    display: flex;
    overflow: hidden;
    color: #fff;
    background: var(--wine-950);
    clip-path: polygon(0 0, 100% 0, calc(100% - var(--cut)) 100%, 0 100%);
}

.lg-photo {
    position: absolute;
    inset: 0;
    background: url('/images/welcome-campus.jpg') center / cover no-repeat;
    filter: saturate(0.85);
    animation: lgZoom 22s ease-in-out infinite alternate;
}

.lg-photo::after {
    content: '';
    position: absolute;
    inset: 0;
    background:
        linear-gradient(100deg, rgba(40, 2, 16, 0.92) 0%, rgba(75, 6, 30, 0.82) 55%, rgba(121, 13, 53, 0.66) 100%),
        linear-gradient(0deg, rgba(30, 1, 12, 0.55), transparent 45%);
}

.lg-hero-inner {
    position: relative;
    z-index: 1;
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: space-between;
    gap: 32px;
    padding: 36px calc(var(--cut) + 4%) 32px 6%;
}

.lg-brand {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: 12px;
    color: #fff;
    text-decoration: none;
    animation: lgDown 0.7s 0.2s var(--ease) both;
}

.lg-brand img {
    height: 54px;
    width: auto;
    object-fit: contain;
    filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.35));
    transition: transform 0.5s var(--spring);
}

.lg-brand:hover img:first-child { transform: rotate(-8deg) scale(1.1); }
.lg-brand:hover img:nth-child(2) { transform: rotate(8deg) scale(1.1); }

.lg-brand div {
    display: flex;
    flex-direction: column;
    margin-left: 4px;
    padding-left: 14px;
    border-left: 1px solid rgba(255, 255, 255, 0.35);
}

.lg-brand strong {
    font-family: var(--serif);
    font-size: 1.3rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    line-height: 1.1;
}

.lg-brand span {
    margin-top: 3px;
    font-size: 0.72rem;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.8);
}

.lg-copy > * {
    animation: lgUp 0.8s var(--ease) both;
}

.lg-welcome {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
    animation-delay: 0.3s;
}

.lg-welcome span {
    padding: 8px 20px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    color: #fff;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.35);
    border-radius: 999px;
    backdrop-filter: blur(6px);
}

.lg-welcome i {
    flex: 1;
    max-width: 110px;
    height: 1px;
    background: rgba(255, 255, 255, 0.5);
    transform-origin: left;
    animation: lgGrow 1s 0.9s var(--ease) both;
}

.lg-copy h1 {
    margin: 0;
    font-family: var(--serif);
    font-size: clamp(3rem, 6.6vw, 5.6rem);
    font-weight: 700;
    line-height: 1;
    letter-spacing: 0.005em;
    color: #fff;
    text-shadow: 0 8px 36px rgba(20, 0, 8, 0.45);
    animation-delay: 0.4s;
}

.lg-copy h2 {
    max-width: 22ch;
    margin: 18px 0 16px;
    font-family: var(--serif);
    font-size: clamp(1.2rem, 2.2vw, 1.75rem);
    font-style: italic;
    font-weight: 500;
    line-height: 1.35;
    color: var(--pink-200);
    animation-delay: 0.5s;
}

.lg-copy p {
    max-width: 40ch;
    margin: 0;
    font-size: 0.95rem;
    font-weight: 500;
    line-height: 1.7;
    color: rgba(255, 255, 255, 0.82);
    animation-delay: 0.6s;
}

.lg-hero-foot {
    font-size: 0.74rem;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: rgba(255, 255, 255, 0.6);
}

/* ---------- kanan ---------- */
.lg-side {
    position: relative;
    z-index: 1;
    display: grid;
    place-items: center;
    padding: 40px 4% 40px 2%;
    overflow: hidden;
}

.lg-deco {
    position: absolute;
    pointer-events: none;
}

.lg-deco-top {
    top: -34px;
    right: -26px;
    width: 230px;
    opacity: 0.4;
    animation: lgDrift 12s ease-in-out infinite;
}

.lg-deco-flower {
    right: -50px;
    bottom: -30px;
    width: 220px;
    opacity: 0.45;
    animation: lgSpin 60s linear infinite;
}

/* kartu: masuk membal (boing), lalu melayang pelan */
.lg-card {
    position: relative;
    z-index: 2;
    width: min(400px, 100%);
    padding: 34px 32px 36px;
    text-align: center;
    background: rgba(255, 251, 253, 0.96);
    border: 1px solid #fff;
    border-radius: 28px;
    box-shadow: 0 40px 80px -30px rgba(75, 6, 30, 0.5);
    animation:
        lgBoing 1.1s 0.3s cubic-bezier(0.22, 1, 0.36, 1) both,
        lgFloat 7s 1.6s ease-in-out infinite;
}

.lg-card-logo {
    display: inline-block;
    transition: transform 0.5s var(--spring);
}

.lg-card-logo:hover {
    transform: rotate(-8deg) scale(1.12);
}

.lg-card-logo img {
    display: block;
    height: 68px;
    width: auto;
    object-fit: contain;
    transform-origin: center bottom;
    animation: lgJelly 1.2s 1s ease both;
}

.lg-card h3 {
    margin: 14px 0 0;
    font-family: var(--serif);
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--wine-800);
}

.lg-card-sub {
    margin: 6px 0 24px;
    font-size: 0.85rem;
    font-weight: 500;
    color: #7d5a6b;
}

.lg-card form {
    text-align: left;
}

/* isi form muncul bergantian dengan membal */
.lg-card form > * {
    animation: lgPopUp 0.7s var(--spring) both;
}
.lg-card form > :nth-child(1) { animation-delay: 0.8s; }
.lg-card form > :nth-child(2) { animation-delay: 0.9s; }
.lg-card form > :nth-child(3) { animation-delay: 1s; }
.lg-card form > :last-child { animation-delay: 1.1s; }

.lg-field {
    margin-bottom: 14px;
}

.lg-input {
    position: relative;
    display: flex;
    align-items: center;
    height: 50px;
    padding: 0 14px;
    overflow: hidden;
    background: #fff7fa;
    border: 1.5px solid #ecd2de;
    border-radius: 14px;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s, transform 0.4s var(--spring);
}

.lg-input:focus-within {
    background: #fff;
    border-color: var(--wine-700);
    box-shadow: 0 0 0 4px rgba(121, 13, 53, 0.12);
    transform: scale(1.025);
}

.lg-input.is-error {
    border-color: #d6336c;
    animation: lgShake 0.4s;
}

.lg-input > svg {
    flex-shrink: 0;
    width: 19px;
    height: 19px;
    margin-right: 12px;
    fill: none;
    stroke: var(--wine-800);
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: stroke 0.2s, transform 0.4s var(--spring);
}

.lg-input:focus-within > svg {
    stroke: var(--wine-600);
    transform: scale(1.2) rotate(-6deg);
}

.lg-input input {
    flex: 1;
    min-width: 0;
    height: 100%;
    font: inherit;
    font-size: 0.9rem;
    color: var(--wine-950);
    background: transparent;
    border: 0;
    outline: none;
    box-shadow: none;
}

.lg-input input::placeholder {
    color: #b898a8;
}

/* autofill browser tidak lagi membuat kolom jadi biru */
.lg-input input:-webkit-autofill,
.lg-input input:-webkit-autofill:hover,
.lg-input input:-webkit-autofill:focus {
    -webkit-text-fill-color: var(--wine-950);
    caret-color: var(--wine-950);
    box-shadow: 0 0 0 1000px #fff7fa inset;
    transition: background-color 9999s ease-in-out 0s;
}

.lg-eye {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    margin-right: -6px;
    color: var(--wine-800);
    background: transparent;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.2s, transform 0.3s var(--spring);
}

.lg-eye:hover {
    background: var(--pink-100);
    transform: scale(1.12);
}

.lg-eye:active {
    transform: scale(0.88);
}

.lg-eye svg {
    width: 19px;
    height: 19px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.lg-error {
    margin: 6px 4px 0;
    font-size: 0.78rem;
    font-weight: 600;
    color: #c2255c;
}

.lg-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 16px 0 18px;
}

.lg-check {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 0.82rem;
    font-weight: 500;
    cursor: pointer;
}

.lg-check input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.lg-box {
    display: grid;
    place-items: center;
    width: 20px;
    height: 20px;
    background: #fff;
    border: 1.5px solid var(--wine-800);
    border-radius: 6px;
    transition: background 0.2s, transform 0.4s var(--spring);
}

.lg-box svg {
    width: 14px;
    height: 14px;
    fill: none;
    stroke: #fff;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 24;
    stroke-dashoffset: 24;
    transition: stroke-dashoffset 0.25s;
}

.lg-check input:checked + .lg-box {
    background: var(--wine-700);
    transform: scale(1.2);
}

.lg-check input:checked + .lg-box svg {
    stroke-dashoffset: 0;
}

.lg-check input:focus-visible + .lg-box {
    outline: 3px solid rgba(155, 19, 70, 0.4);
    outline-offset: 2px;
}

.lg-forgot {
    padding: 0;
    font: inherit;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--wine-800);
    text-decoration: underline;
    text-underline-offset: 3px;
    background: none;
    border: 0;
    cursor: pointer;
}

.lg-forgot:hover {
    color: var(--wine-600);
}

.lg-hint {
    margin: -4px 0 16px;
    padding: 10px 14px;
    font-size: 0.8rem;
    font-weight: 600;
    line-height: 1.5;
    color: var(--wine-800);
    background: var(--pink-100);
    border-radius: 12px;
}

.lg-hint-enter-active {
    transition: opacity 0.25s, transform 0.5s var(--spring);
}

.lg-hint-leave-active {
    transition: opacity 0.2s, transform 0.2s;
}

.lg-hint-enter-from,
.lg-hint-leave-to {
    opacity: 0;
    transform: translateY(-8px) scale(0.94);
}

.lg-submit {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    height: 50px;
    font: inherit;
    font-size: 0.95rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(135deg, var(--wine-800), var(--wine-600));
    border: 0;
    border-radius: 14px;
    cursor: pointer;
    box-shadow: 0 14px 26px -14px rgba(121, 13, 53, 0.9);
    transition: transform 0.4s var(--spring), box-shadow 0.2s, opacity 0.2s;
}

.lg-submit::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, 0.35) 50%, transparent 70%);
    transform: translateX(-120%);
}

.lg-submit:hover:not(:disabled) {
    transform: translateY(-3px) scale(1.03);
    box-shadow: 0 22px 32px -14px rgba(121, 13, 53, 1);
}

.lg-submit:hover:not(:disabled)::after {
    transform: translateX(120%);
    transition: transform 0.7s;
}

/* ditekan: gepeng sebentar, lalu membal balik */
.lg-submit:active:not(:disabled) {
    transform: translateY(1px) scale(0.95, 0.9);
    transition-duration: 0.1s;
}

.lg-submit:disabled {
    opacity: 0.75;
    cursor: wait;
}

.lg-submit svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.4s var(--spring);
}

.lg-submit:hover svg {
    transform: translateX(5px);
}

.lg-submit:focus-visible,
.lg-forgot:focus-visible,
.lg-eye:focus-visible,
.lg-brand:focus-visible,
.lg-card-logo:focus-visible {
    outline: 3px solid rgba(155, 19, 70, 0.4);
    outline-offset: 2px;
}

.lg-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-top-color: #fff;
    border-radius: 50%;
    animation: lgSpinFast 0.7s linear infinite;
}

.lg-err-enter-active,
.lg-err-leave-active {
    transition: opacity 0.25s, transform 0.25s;
}

.lg-err-enter-from,
.lg-err-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}

/* ---------- footer: bar lurus di bawah ---------- */
.lg-footer {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 10px 24px;
    font-size: 0.76rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-align: center;
    color: rgba(255, 255, 255, 0.9);
    background: linear-gradient(90deg, var(--wine-900), var(--wine-700));
}

/* ---------- animasi ---------- */
@keyframes lgZoom {
    from { transform: scale(1); }
    to { transform: scale(1.07); }
}
@keyframes lgRibbon {
    from { opacity: 0; transform: translateX(-40px); }
    to { opacity: 1; transform: none; }
}
@keyframes lgUp {
    from { opacity: 0; transform: translateY(22px); }
    to { opacity: 1; transform: none; }
}
@keyframes lgDown {
    from { opacity: 0; transform: translateY(-16px); }
    to { opacity: 1; transform: none; }
}
/* boing: jatuh dari bawah, melewati titik, lalu mantul-mantul sampai diam */
@keyframes lgBoing {
    0% { opacity: 0; transform: translateY(80px) scale(0.82, 0.9); }
    40% { opacity: 1; transform: translateY(-22px) scale(1.04, 0.97); }
    58% { transform: translateY(9px) scale(0.99, 1.02); }
    74% { transform: translateY(-6px) scale(1.01, 0.995); }
    88% { transform: translateY(2px); }
    100% { opacity: 1; transform: none; }
}
@keyframes lgFloat {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
}
@keyframes lgJelly {
    0% { transform: scale(1); }
    25% { transform: scale(1.18, 0.82); }
    45% { transform: scale(0.88, 1.14); }
    65% { transform: scale(1.07, 0.94); }
    82% { transform: scale(0.97, 1.03); }
    100% { transform: scale(1); }
}
@keyframes lgPopUp {
    from { opacity: 0; transform: translateY(26px) scale(0.92); }
    to { opacity: 1; transform: none; }
}
@keyframes lgGrow {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
}
@keyframes lgDrift {
    0%, 100% { transform: translate(0, 0) rotate(0); }
    50% { transform: translate(-14px, 12px) rotate(4deg); }
}
@keyframes lgSpin {
    to { transform: rotate(360deg); }
}
@keyframes lgSpinFast {
    to { transform: rotate(360deg); }
}
@keyframes lgShake {
    20%, 60% { transform: translateX(-5px); }
    40%, 80% { transform: translateX(5px); }
}

/* ---------- laptop kecil / tablet ---------- */
@media (max-width: 1100px) {
    .lg { --cut: 52px; }
    .lg-copy p { display: none; }
}

/* ---------- HP: foto di atas, kartu menimpa bagian bawahnya ---------- */
@media (max-width: 860px) {
    .lg-stage {
        display: flex;
        flex-direction: column;
        min-height: 0;
        overflow: visible;
    }

    .lg-ribbon { display: none; }

    .lg-hero {
        clip-path: none;
        border-radius: 0 0 36px 36px;
    }

    .lg-hero-inner {
        gap: 26px;
        padding: 24px 6% 84px;
    }

    .lg-brand img { height: 42px; }
    .lg-brand strong { font-size: 1.05rem; }
    .lg-brand span { font-size: 0.66rem; }

    .lg-copy { text-align: center; }
    .lg-welcome { justify-content: center; }
    .lg-welcome i,
    .lg-copy p,
    .lg-hero-foot { display: none; }

    .lg-copy h1 { font-size: clamp(2.6rem, 13vw, 3.6rem); }

    .lg-copy h2 {
        max-width: none;
        margin: 12px 0 0;
        font-size: 1.05rem;
    }

    .lg-side {
        margin-top: -64px;
        padding: 0 16px 20px;
        overflow: visible;
    }

    .lg-deco { display: none; }
    .lg-card { width: min(420px, 100%); padding: 28px 22px 30px; }
}

@media (prefers-reduced-motion: reduce) {
    .lg *,
    .lg *::before,
    .lg *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>