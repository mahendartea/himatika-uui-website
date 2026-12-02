<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-10">
        <!-- latar foto kampus -->
        <div class="absolute inset-0 -z-20 scale-105 bg-cover bg-center" style="background-image: url('/images/login-campus.jpg')"></div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-[#300313]/90 via-[#5b0928]/80 to-[#790d35]/70"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 -z-10 h-80 w-80 rounded-full bg-white/5 blur-2xl"></div>
        <div class="pointer-events-none absolute -right-20 -top-24 -z-10 h-72 w-72 rounded-full bg-pink-300/10 blur-2xl"></div>

        <!-- logo -->
        <Link href="/" class="flex items-center gap-3 text-white" aria-label="Kembali ke beranda">
            <img src="/images/logo-uui.png" alt="Logo UUI" class="h-12 w-12 object-contain" />
            <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" class="h-14 w-14 object-contain" />
            <div class="leading-tight">
                <p class="text-lg font-extrabold tracking-wider">HIMATIKA</p>
                <p class="text-xs text-pink-100/80">Informatika UUI</p>
            </div>
        </Link>

        <!-- kartu -->
        <div class="mt-6 w-full overflow-hidden rounded-3xl border border-white/40 bg-white/95 px-6 py-6 shadow-2xl backdrop-blur sm:max-w-md sm:px-8">
            <slot />
        </div>

        <p class="mt-6 text-xs text-pink-100/70">© 2026 HIMATIKA UUI</p>
    </div>
</template>