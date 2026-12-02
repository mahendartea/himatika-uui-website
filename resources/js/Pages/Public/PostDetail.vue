<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { formatTanggal } from '../../Utils/formatters'

const props = defineProps({
    post: { type: Object, required: true },
})

const image = computed(() => {
    const path = props.post.thumbnail
    if (!path) return null
    if (/^(https?:)?\/\//.test(path) || path.startsWith('/')) return path
    return `/storage/${path}`
})
</script>

<template>
    <Head :title="`${post.title} | HIMATIKA UUI`" />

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
                {{ post.category }}
            </span>

            <h1 class="mt-4 text-3xl font-extrabold leading-tight sm:text-4xl">{{ post.title }}</h1>

            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-[#7d6272]">
                <span v-if="post.author?.name">Oleh {{ post.author.name }}</span>
                <span v-if="post.author?.name && post.created_at">·</span>
                <time v-if="post.created_at">{{ formatTanggal(post.created_at) }}</time>
            </p>

            <img
                v-if="image"
                :src="image"
                :alt="post.title"
                class="mt-6 w-full rounded-2xl border border-[#efd7e2] object-cover"
            />

            <article class="mt-6 whitespace-pre-line text-[15px] leading-relaxed text-[#4a2b3a]">
                {{ post.content }}
            </article>

            <div class="mt-10 border-t border-[#efd7e2] pt-6">
                <Link
                    :href="route('welcome')"
                    class="inline-block rounded-xl bg-[#790d35] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#5d0926]"
                >
                    ← Kembali ke beranda
                </Link>
            </div>
        </main>
    </div>
</template>
