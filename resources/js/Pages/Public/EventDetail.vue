<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { formatTanggal } from '../../Utils/formatters'

const props = defineProps({
    event: { type: Object, required: true },
})

const image = computed(() => {
    const path = props.event.banner
    if (!path) return null
    if (/^(https?:)?\/\//.test(path) || path.startsWith('/')) return path
    return `/storage/${path}`
})

const statusLabel = computed(() => {
    const map = {
        upcoming: 'Akan datang',
        ongoing: 'Berlangsung',
        completed: 'Selesai',
    }

    return map[props.event.status] ?? props.event.status
})
</script>

<template>
    <Head :title="`${event.title} | Agenda HIMATIKA UUI`" />

    <div class="min-h-screen bg-[#fdf7fa] text-[#321321]">
        <header class="border-b border-[#efd7e2] bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-5 py-4">
                <Link :href="route('welcome')" class="flex items-center gap-2 font-extrabold text-[#790d35]">
                    <img src="/images/logo-himatika.png" alt="Logo HIMATIKA" class="h-8 w-8 object-contain" />
                    HIMATIKA UUI
                </Link>
                <Link :href="route('welcome')" class="text-sm font-semibold text-[#7d6272] hover:text-[#790d35]">
                    ← Kembali ke beranda
                </Link>
            </div>
        </header>

        <main class="mx-auto max-w-3xl px-5 py-10">
            <span class="inline-block rounded-full bg-[#790d35]/10 px-3 py-1 text-xs font-bold uppercase tracking-wide text-[#790d35]">
                {{ statusLabel }}
            </span>

            <h1 class="mt-4 text-3xl font-extrabold leading-tight sm:text-4xl">{{ event.title }}</h1>

            <dl class="mt-4 space-y-1 text-sm text-[#7d6272]">
                <div v-if="event.event_date" class="flex gap-2">
                    <dt class="font-semibold">Tanggal:</dt>
                    <dd>{{ formatTanggal(event.event_date) }}</dd>
                </div>
                <div v-if="event.location" class="flex gap-2">
                    <dt class="font-semibold">Lokasi:</dt>
                    <dd>{{ event.location }}</dd>
                </div>
                <div v-if="event.division?.name" class="flex gap-2">
                    <dt class="font-semibold">Divisi:</dt>
                    <dd>{{ event.division.name }}</dd>
                </div>
            </dl>

            <img
                v-if="image"
                :src="image"
                :alt="event.title"
                class="mt-6 w-full rounded-2xl border border-[#efd7e2] object-cover"
            />

            <article class="mt-6 whitespace-pre-line text-[15px] leading-relaxed text-[#4a2b3a]">
                {{ event.description }}
            </article>

            <div class="mt-10 flex flex-wrap gap-3 border-t border-[#efd7e2] pt-6">
                <a
                    v-if="event.registration_link"
                    :href="event.registration_link"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-block rounded-xl bg-[#790d35] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#5d0926]"
                >
                    Daftar sekarang →
                </a>
                <Link
                    :href="route('welcome')"
                    class="inline-block rounded-xl border border-[#e3bfd0] px-5 py-3 text-sm font-bold text-[#790d35] transition hover:border-[#790d35] hover:bg-[#790d35] hover:text-white"
                >
                    ← Kembali ke beranda
                </Link>
            </div>
        </main>
    </div>
</template>
