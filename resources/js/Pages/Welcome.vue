<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'

const props = defineProps({
    divisions: { type: Array, default: () => [] },
    coreLeaders: { type: Array, default: () => [] },
    posts: { type: Array, default: () => [] },
    events: { type: Array, default: () => [] },
    galleries: { type: Array, default: () => [] },
    answeredSuggestions: { type: Array, default: () => [] },
})

const page = usePage()
const authUser = computed(() => page.props.auth?.user ?? null)
const flashSuccess = computed(() => page.props.flash?.success ?? null)

const navLinks = [
    { id: 'about', label: 'Tentang' },
    { id: 'information', label: 'Informasi' },
    { id: 'member', label: 'Pengurus' },
    { id: 'events', label: 'Agenda' },
    { id: 'galeri', label: 'Galeri' },
    { id: 'kotak-saran', label: 'Aspirasi' },
]

// GANTI username di bawah ini dengan akun resmi HIMATIKA UUI
const socials = [
    {
        key: 'instagram',
        label: 'Instagram',
        handle: '@username_instagram',
        href: 'https://www.instagram.com/himatikauui/',
    },
    /*
    {
        key: 'tiktok',
        label: 'TikTok',
        handle: '@username_tiktok',
        href: '',
    },
    */
]

const heroLetters = 'HIMATIKA'.split('')

const suggestionCategories = [
    { value: 'aspirasi', label: 'Aspirasi' },
    { value: 'saran', label: 'Saran' },
    { value: 'kritik', label: 'Kritik' },
    { value: 'keluhan', label: 'Keluhan' },
]

// ---------- helpers ----------

const reduceMotion =
    typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches

const formatDate = (value, fallback = '') =>
    value
        ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
        : fallback

const storageUrl = (path) => {
    if (!path) return null
    if (/^(https?:)?\/\//.test(path) || path.startsWith('/')) return path
    return `/storage/${path}`
}

const stripTags = (value) => (value ? String(value).replace(/<[^>]*>/g, '') : '')

const initial = (name) => (name ? String(name).trim().charAt(0).toUpperCase() : '?')

const eventDate = (item) => item.event_date || item.date || item.start_date || item.starts_at || null

const dateParts = (raw) => {
    if (!raw) return null
    const d = new Date(raw)
    if (Number.isNaN(d.getTime())) return null
    return {
        day: String(d.getDate()).padStart(2, '0'),
        month: d.toLocaleDateString('id-ID', { month: 'short' }),
        year: d.getFullYear(),
    }
}

// ---------- data ----------

const postList = computed(() =>
    props.posts.map((post) => ({
        id: post.id,
        slug: post.slug,
        category: post.category || 'Berita',
        title: post.title,
        excerpt: stripTags(post.content),
        date: formatDate(post.published_at || post.created_at),
        image: storageUrl(post.image || post.image_path || post.thumbnail),
    })),
)

const eventList = computed(() =>
    props.events.map((item) => {
        const raw = eventDate(item)
        return {
            id: item.id,
            slug: item.slug,
            title: item.title,
            status: item.status || 'upcoming',
            location: item.location,
            description: stripTags(item.description),
            link: item.registration_link,
            raw,
            parts: dateParts(raw),
            dateLabel: formatDate(raw),
        }
    }),
)

// Ketua himpunan selalu di tengah barisan pengurus inti
const leaderTitle = (leader) => leader.jabatan_detail || leader.jabatan || leader.position || ''

const isKetua = (leader) => {
    const title = leaderTitle(leader)
    return /(ketua|kahim)/i.test(title) && !/wakil|wakahim/i.test(title)
}

const leaderList = computed(() => {
    const list = props.coreLeaders.map((leader) => ({ ...leader, isKetua: isKetua(leader) }))
    const ketuaIndex = list.findIndex((leader) => leader.isKetua)

    if (ketuaIndex === -1 || list.length < 3) return list

    const [ketua] = list.splice(ketuaIndex, 1)
    list.splice(Math.floor((list.length + 1) / 2), 0, ketua)

    return list
})

const galleryList = computed(() =>
    props.galleries.map((item) => ({
        id: item.id,
        src: storageUrl(item.image_path),
        title: item.title,
        caption: item.caption,
        category: item.category || null,
    })),
)

const answeredList = computed(() =>
    props.answeredSuggestions.map((item) => ({
        id: item.id,
        category: item.category || 'aspirasi',
        message: item.message,
        reply: item.reply ?? item.response ?? item.answer ?? item.admin_reply ?? item.admin_response ?? '',
        sender: 'Mahasiswa UUI',
        date: formatDate(item.answered_at || item.updated_at),
    })),
)

// ---------- scroll, navbar, progress, parallax ----------

const heroEl = ref(null)
const parallaxEl = ref(null)
const scrolled = ref(false)
const progress = ref(0)
const showTop = ref(false)
const activeSection = ref('')
const menuOpen = ref(false)
let scrollFrame = null

const handleScroll = () => {
    if (scrollFrame !== null) return

    scrollFrame = window.requestAnimationFrame(() => {
        const y = window.scrollY
        const max = document.documentElement.scrollHeight - window.innerHeight

        progress.value = max > 0 ? Math.min(1, y / max) : 0
        showTop.value = y > 700

        if (heroEl.value) scrolled.value = heroEl.value.getBoundingClientRect().bottom <= 100

        if (parallaxEl.value && !reduceMotion && y < window.innerHeight * 1.2) {
            parallaxEl.value.style.translate = `0 ${(y * 0.22).toFixed(1)}px`
        }

        scrollFrame = null
    })
}

const scrollToSection = (id) => {
    menuOpen.value = false
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

const backToTop = () => window.scrollTo({ top: 0, behavior: 'smooth' })

watch(menuOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : ''
})

// ---------- hero: cahaya lembut yang mengikuti kursor ----------

let pointerFrame = null

const handleHeroPointer = (event) => {
    if (reduceMotion || event.pointerType === 'touch' || pointerFrame !== null) return

    const { clientX, clientY } = event

    pointerFrame = window.requestAnimationFrame(() => {
        const rect = heroEl.value?.getBoundingClientRect()

        if (rect) {
            heroEl.value.style.setProperty('--mx', `${(clientX - rect.left).toFixed(0)}px`)
            heroEl.value.style.setProperty('--my', `${(clientY - rect.top).toFixed(0)}px`)
        }

        pointerFrame = null
    })
}

// ---------- interactive logo badge (About section) ----------

const logoBadgeEl = ref(null)
const logoFlipped = ref(false)

const handleLogoMove = (event) => {
    if (reduceMotion || (event.pointerType && event.pointerType !== 'mouse')) return
    const el = logoBadgeEl.value
    if (!el) return

    const rect = el.getBoundingClientRect()
    const x = (event.clientX - rect.left) / rect.width
    const y = (event.clientY - rect.top) / rect.height

    el.style.setProperty('--rx', `${((y - 0.5) * -22).toFixed(2)}deg`)
    el.style.setProperty('--ry', `${((x - 0.5) * 22).toFixed(2)}deg`)
    el.style.setProperty('--gx', `${(x * 100).toFixed(1)}%`)
    el.style.setProperty('--gy', `${(y * 100).toFixed(1)}%`)
}

const resetLogoMove = () => {
    const el = logoBadgeEl.value
    if (!el) return
    el.style.setProperty('--rx', '0deg')
    el.style.setProperty('--ry', '0deg')
    el.style.setProperty('--gx', '50%')
    el.style.setProperty('--gy', '50%')
}

const triggerLogoSpin = () => {
    if (reduceMotion) return
    logoFlipped.value = !logoFlipped.value
}

// ---------- reveal & section observers (animasi berulang saat scroll atas/bawah) ----------

let revealObserver = null
let sectionObserver = null

const observeReveal = () => {
    if (!revealObserver) return

    document.querySelectorAll('.reveal').forEach((el) => {
        if (el.dataset.observed === 'true') return
        el.dataset.observed = 'true'
        revealObserver.observe(el)
    })
}

// ---------- count up ----------

const stats = computed(() => [
    { label: 'Divisi', value: props.divisions.length },
    {
        label: 'Pengurus',
        value: props.coreLeaders.length + props.divisions.reduce((sum, d) => sum + (d.users?.length ?? 0), 0),
    },
    { label: 'Agenda', value: props.events.length },
    { label: 'Dokumentasi', value: props.galleries.length },
])

const shownStats = ref([0, 0, 0, 0])
let statsPlayed = false
let statsFrame = null

const playStats = () => {
    if (statsPlayed) return
    statsPlayed = true

    const targets = stats.value.map((s) => s.value)

    if (reduceMotion) {
        shownStats.value = targets
        return
    }

    const start = performance.now()
    const duration = 1200

    const tick = (now) => {
        if (!statsPlayed) return
        const t = Math.min(1, (now - start) / duration)
        const eased = 1 - Math.pow(1 - t, 4)
        shownStats.value = targets.map((v) => Math.round(v * eased))
        if (t < 1) {
            statsFrame = window.requestAnimationFrame(tick)
        }
    }

    statsFrame = window.requestAnimationFrame(tick)
}

// ---------- divisions tabs ----------

const activeDivisionId = ref(props.divisions[0]?.id ?? null)

watch(
    () => props.divisions,
    (list) => {
        if (!list.some((d) => d.id === activeDivisionId.value)) activeDivisionId.value = list[0]?.id ?? null
    },
)

const activeDivision = computed(() => props.divisions.find((d) => d.id === activeDivisionId.value) ?? null)

// ---------- tilt ----------

const handleTilt = (event) => {
    const card = event.currentTarget
    const rect = card.getBoundingClientRect()
    const x = (event.clientX - rect.left) / rect.width
    const y = (event.clientY - rect.top) / rect.height

    card.style.setProperty('--glow-x', `${(x * 100).toFixed(1)}%`)
    card.style.setProperty('--glow-y', `${(y * 100).toFixed(1)}%`)

    if (event.pointerType && event.pointerType !== 'mouse') return

    card.style.transform = `perspective(1000px) rotateX(${((y - 0.5) * -7).toFixed(2)}deg) rotateY(${((x - 0.5) * 7).toFixed(2)}deg) translateY(-4px)`
}

const resetTilt = (event) => {
    const card = event.currentTarget
    card.style.transform = ''
    card.style.setProperty('--glow-x', '50%')
    card.style.setProperty('--glow-y', '50%')
}

// ---------- countdown ----------

const countdown = ref({ days: '00', hours: '00', minutes: '00', seconds: '00' })
let countdownTimer = null

const nextEvent = computed(() => {
    const now = Date.now()

    return (
        eventList.value
            .filter((e) => e.raw && new Date(e.raw).getTime() > now)
            .sort((a, b) => new Date(a.raw) - new Date(b.raw))[0] ?? null
    )
})

const pad = (value) => String(value).padStart(2, '0')

const updateCountdown = () => {
    if (!nextEvent.value) return

    const distance = Math.max(0, new Date(nextEvent.value.raw).getTime() - Date.now())

    countdown.value = {
        days: pad(Math.floor(distance / 86400000)),
        hours: pad(Math.floor((distance % 86400000) / 3600000)),
        minutes: pad(Math.floor((distance % 3600000) / 60000)),
        seconds: pad(Math.floor((distance % 60000) / 1000)),
    }
}

// ---------- gallery & lightbox ----------

const activeFilter = ref('Semua')

const galleryFilters = computed(() => {
    const categories = [...new Set(galleryList.value.map((g) => g.category).filter(Boolean))]
    return categories.length ? ['Semua', ...categories] : []
})

const filteredGallery = computed(() =>
    activeFilter.value === 'Semua'
        ? galleryList.value
        : galleryList.value.filter((item) => item.category === activeFilter.value),
)

const lightboxOpen = ref(false)
const selectedImage = ref(null)

const selectedIndex = computed(() =>
    filteredGallery.value.findIndex((item) => item.id === selectedImage.value?.id),
)

const openLightbox = (item) => {
    selectedImage.value = item
    lightboxOpen.value = true
    document.body.style.overflow = 'hidden'
}

const closeLightbox = () => {
    lightboxOpen.value = false
    selectedImage.value = null
    document.body.style.overflow = menuOpen.value ? 'hidden' : ''
}

const stepImage = (direction) => {
    const list = filteredGallery.value
    if (!list.length) return

    const current = selectedIndex.value
    const next = current < 0 ? 0 : (current + direction + list.length) % list.length
    selectedImage.value = list[next]
}

watch(filteredGallery, async (list) => {
    await nextTick()
    observeReveal()

    if (!lightboxOpen.value) return
    if (!list.length) return closeLightbox()
    if (!list.some((item) => item.id === selectedImage.value?.id)) selectedImage.value = list[0]
})

// ---------- suggestions ----------

const suggestionForm = useForm({
    sender_name: '',
    sender_nim: '',
    category: 'aspirasi',
    message: '',
})

const submitSuggestion = () => {
    suggestionForm.post(route('public.suggestions.store'), {
        preserveScroll: true,
        onSuccess: () => suggestionForm.reset(),
    })
}

const showAllAnswers = ref(false)

const visibleAnswers = computed(() =>
    showAllAnswers.value ? answeredList.value : answeredList.value.slice(0, 3),
)

const categoryLabel = (value) =>
    suggestionCategories.find((c) => c.value === value)?.label ?? value

// ---------- toast ----------

const toastOpen = ref(false)
let toastTimer = null

const closeToast = () => {
    toastOpen.value = false
    if (toastTimer) window.clearTimeout(toastTimer)
}

watch(
    flashSuccess,
    (value) => {
        if (!value) return
        toastOpen.value = true
        if (toastTimer) window.clearTimeout(toastTimer)
        toastTimer = window.setTimeout(closeToast, 6000)
    },
    { immediate: true },
)

// ---------- keyboard ----------

const handleKeyboard = (event) => {
    if (event.key === 'Escape') {
        if (lightboxOpen.value) return closeLightbox()
        if (menuOpen.value) return (menuOpen.value = false)
    }

    if (!lightboxOpen.value) return

    if (event.key === 'ArrowRight') stepImage(1)
    if (event.key === 'ArrowLeft') stepImage(-1)
}

// ---------- lifecycle ----------

onMounted(async () => {
    handleScroll()

    window.addEventListener('scroll', handleScroll, { passive: true })
    window.addEventListener('resize', handleScroll, { passive: true })
    window.addEventListener('keydown', handleKeyboard)

    revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible')
                    if (entry.target.dataset.counter) playStats()
                } else {
                    entry.target.classList.remove('is-visible')
                    if (entry.target.dataset.counter) statsPlayed = false
                }
            })
        },
        { threshold: 0.08, rootMargin: '0px 0px -20px 0px' },
    )

    sectionObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) activeSection.value = entry.target.id
            })
        },
        { rootMargin: '-40% 0px -55% 0px' },
    )

    navLinks.forEach((link) => {
        const el = document.getElementById(link.id)
        if (el) sectionObserver.observe(el)
    })

    await nextTick()
    observeReveal()

    updateCountdown()
    countdownTimer = window.setInterval(updateCountdown, 1000)
})

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll)
    window.removeEventListener('resize', handleScroll)
    window.removeEventListener('keydown', handleKeyboard)

    revealObserver?.disconnect()
    sectionObserver?.disconnect()

    if (countdownTimer) window.clearInterval(countdownTimer)
    if (toastTimer) window.clearTimeout(toastTimer)
    if (scrollFrame !== null) window.cancelAnimationFrame(scrollFrame)
    if (pointerFrame !== null) window.cancelAnimationFrame(pointerFrame)
    if (statsFrame !== null) window.cancelAnimationFrame(statsFrame)

    document.body.style.overflow = ''
})
</script>

<template>
    <Head title="HIMATIKA UUI | Himpunan Mahasiswa Informatika">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        >
    </Head>

    <main class="landing-page">
        <div class="scroll-progress" aria-hidden="true">
            <span :style="{ transform: `scaleX(${progress})` }"></span>
        </div>

        <!-- 1. HERO (BURGUNDY + FOTO KAMPUS) -->
        <section id="home" ref="heroEl" class="hero bg-burgundy" @pointermove="handleHeroPointer">
            <div ref="parallaxEl" class="campus-parallax">
                <div class="campus-background"></div>
            </div>
            <div class="campus-overlay"></div>
            <div class="burgundy-shape"></div>
            <div class="burgundy-inner-shape"></div>
            <div class="burgundy-pattern" aria-hidden="true"></div>
            <div class="hero-spotlight" aria-hidden="true"></div>
            <div class="hero-grain" aria-hidden="true"></div>

            <header class="landing-header">
                <div class="brand">
                    <div class="brand-logos">
                        <img src="/images/logo-uui.png" alt="Logo UUI">
                        <img src="/images/logo-himatika.png" alt="Logo HIMATIKA">
                    </div>

                    <div class="brand-text">
                        <h3>HIMATIKA</h3>
                        <p>Informatika UUI</p>
                    </div>
                </div>

                <Link v-if="authUser" :href="route(`${authUser.role}.dashboard`)" class="header-action">
                    Dashboard
                </Link>
            </header>

            <div class="hero-content">
                <div class="hero-copy">
                    <p class="hero-eyebrow">
                        <span class="eyebrow-line" aria-hidden="true"></span>
                        Website resmi himpunan
                    </p>

                    <div class="hero-title-wrap reveal">
                        <h1 class="hero-wipe-title" aria-label="HIMATIKA">
                            <span class="wipe-highlight" aria-hidden="true"></span>
                            <span class="wipe-text">
                                <span
                                    v-for="(letter, index) in heroLetters"
                                    :key="index"
                                    class="hero-letter"
                                    :style="{ '--i': index }"
                                    aria-hidden="true"
                                >{{ letter }}</span>
                            </span>
                        </h1>
                    </div>

                    <h2>
                        Himpunan Mahasiswa Informatika
                        <br>
                        Universitas Ubudiyah Indonesia
                    </h2>

                    <p class="hero-lead">
                        Informasi kegiatan, agenda, struktur kepengurusan, dan ruang aspirasi untuk seluruh mahasiswa Informatika.
                    </p>

                    <div class="hero-actions">
                        <button type="button" class="btn btn-solid" @click="scrollToSection('events')">
                            Lihat agenda
                        </button>
                        <button type="button" class="btn btn-ghost" @click="scrollToSection('kotak-saran')">
                            Kirim aspirasi
                        </button>
                    </div>
                </div>
            </div>

            <footer class="landing-footer">
                <span>© 2026 HIMATIKA UUI</span>

                <button type="button" class="scroll-cue" aria-label="Gulir ke bagian tentang" @click="scrollToSection('about')">
                    <span>Gulir</span>
                    <span class="scroll-cue-track" aria-hidden="true"></span>
                </button>
            </footer>
        </section>

        <!-- FLOATING NAVBAR -->
        <Transition name="navbar">
            <nav
                v-if="scrolled"
                class="floating-navbar"
                :class="{ 'has-auth': Boolean(authUser) }"
                aria-label="Navigasi utama"
            >
                <button type="button" class="floating-brand" aria-label="Kembali ke atas" @click="backToTop">
                    <img src="/images/logo-uui.png" alt="">
                    <img src="/images/logo-himatika.png" alt="">
                    <span>HIMATIKA</span>
                </button>

                <ul class="nav-links">
                    <li v-for="link in navLinks" :key="link.id">
                        <button
                            type="button"
                            :class="{ active: activeSection === link.id }"
                            :aria-current="activeSection === link.id ? 'true' : undefined"
                            @click="scrollToSection(link.id)"
                        >
                            {{ link.label }}
                        </button>
                    </li>
                </ul>

                <div class="nav-actions">
                    <Link v-if="authUser" :href="route(`${authUser.role}.dashboard`)" class="floating-login">
                        Dashboard
                    </Link>

                    <button
                        type="button"
                        class="menu-toggle"
                        :class="{ open: menuOpen }"
                        :aria-expanded="menuOpen"
                        aria-controls="mobile-menu"
                        :aria-label="menuOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                        @click="menuOpen = !menuOpen"
                    >
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>

                <Transition name="mobile-menu">
                    <ul v-if="menuOpen" id="mobile-menu" class="mobile-menu">
                        <li v-for="(link, index) in navLinks" :key="link.id" :style="{ '--i': index }">
                            <button
                                type="button"
                                :class="{ active: activeSection === link.id }"
                                @click="scrollToSection(link.id)"
                            >
                                <span>{{ link.label }}</span>
                                <span class="mobile-item-arrow" aria-hidden="true">›</span>
                            </button>
                        </li>
                    </ul>
                </Transition>
            </nav>
        </Transition>

        <!-- 2. TENTANG (PUTIH) -->
        <section id="about" class="section bg-white about-section">
            <div class="section-container">
                <div class="section-heading reveal">
                    <h2>Tentang HIMATIKA</h2>
                    <p>Identitas dan tujuan organisasi mahasiswa Informatika UUI.</p>
                </div>

                <div class="about-grid">
                    <div class="about-visual reveal">
                        <button
                            ref="logoBadgeEl"
                            type="button"
                            class="about-logo-badge"
                            :class="{ 'is-flipped': logoFlipped }"
                            aria-label="Logo HIMATIKA UUI"
                            title="Arahkan kursor atau klik logo"
                            @pointermove="handleLogoMove"
                            @pointerleave="resetLogoMove"
                            @click="triggerLogoSpin"
                        >
                            <span class="badge-orbit" aria-hidden="true"></span>
                            <span class="badge-sheen" aria-hidden="true"></span>
                            <img src="/images/logo-himatika.png" alt="Logo HIMATIKA">
                        </button>
                    </div>

                    <div class="about-content reveal" style="--d: 120ms">
                        <h3>Wadah keilmuan, kepemimpinan, dan pengabdian</h3>
                        <p>
                            Menjadikan HIMATIKA Universitas Ubudiyah Indonesia sebagai wadah pengembangan mahasiswa
                            Informatika yang adaptif, inovatif, dan berdaya saing tinggi di era transformasi digital dengan berlandaskan solidaritas
                        </p>
                    </div>
                </div>

                <div class="stats reveal" data-counter="true">
                    <div v-for="(stat, index) in stats" :key="stat.label" class="stat">
                        <strong>{{ shownStats[index] }}</strong>
                        <span>{{ stat.label }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. INFORMASI (BURGUNDY + FOTO LATAR PENGURUS) -->
        <section id="information" class="section bg-burgundy information-section">
            <img
                src="/images/tentang-himatika.jpg"
                alt=""
                aria-hidden="true"
                class="section-bg-photo"
                loading="lazy"
                @error="$event.target.style.display = 'none'"
            >
            <div class="burgundy-photo-overlay" aria-hidden="true"></div>
            <div class="burgundy-pattern" aria-hidden="true"></div>

            <div class="section-container">
                <div class="section-heading on-burgundy reveal">
                    <h2>Informasi dan Berita</h2>
                    <p>Kabar dan pengumuman terbaru dari HIMATIKA.</p>
                </div>

                <div v-if="postList.length" class="information-grid">
                    <article
                        v-for="(post, index) in postList"
                        :key="post.id"
                        class="information-card reveal"
                        :style="{ '--d': `${(index % 3) * 90}ms` }"
                    >
                        <div class="information-image">
                            <img
                                v-if="post.image"
                                :src="post.image"
                                :alt="post.title"
                                loading="lazy"
                                @error="$event.target.style.display = 'none'"
                            >
                            <img v-else class="information-fallback" src="/images/logo-himatika.png" alt="">
                        </div>

                        <div class="information-content">
                            <div class="information-meta">
                                <span class="card-category">{{ post.category }}</span>
                                <time v-if="post.date">{{ post.date }}</time>
                            </div>
                            <h3>{{ post.title }}</h3>
                            <p>{{ post.excerpt }}</p>
                        </div>
                    </article>
                </div>

                <p v-else class="empty-state on-dark reveal">Belum ada berita atau pengumuman yang dipublikasikan.</p>
            </div>
        </section>

        <!-- 4. PENGURUS (PUTIH) -->
        <section id="member" class="section bg-white member-section">
            <div class="section-container">
                <div class="section-heading reveal">
                    <h2>Struktur Kepengurusan</h2>
                    <p>Pengurus inti dan jajaran pengurus di setiap divisi.</p>
                </div>

                <div v-if="leaderList.length" class="leader-grid">
                    <article
                        v-for="(leader, index) in leaderList"
                        :key="leader.id ?? index"
                        class="member-card tilt reveal"
                        :class="{ 'member-card-featured': leader.isKetua }"
                        :style="{ '--d': `${index * 80}ms` }"
                        @pointermove="handleTilt"
                        @pointerleave="resetTilt"
                    >
                        <div class="member-avatar">
                            <img
                                v-if="storageUrl(leader.photo || leader.photo_path || leader.avatar)"
                                :src="storageUrl(leader.photo || leader.photo_path || leader.avatar)"
                                :alt="leader.name"
                                loading="lazy"
                                @error="$event.target.style.display = 'none'"
                            >
                            <span v-else>{{ initial(leader.name) }}</span>
                        </div>
                        <span class="member-position">
                            {{ leader.jabatan_detail || leader.jabatan || leader.position }}
                        </span>
                        <h3>{{ leader.name }}</h3>
                    </article>
                </div>

                <template v-if="divisions.length">
                    <h3 class="member-subheading reveal">Divisi</h3>

                    <div class="division-tabs reveal" role="tablist" aria-label="Pilih divisi">
                        <button
                            v-for="division in divisions"
                            :key="division.id"
                            type="button"
                            role="tab"
                            :aria-selected="activeDivisionId === division.id"
                            :class="{ active: activeDivisionId === division.id }"
                            @click="activeDivisionId = division.id"
                        >
                            {{ division.name }}
                        </button>
                    </div>

                    <Transition name="division-panel" mode="out-in">
                        <div v-if="activeDivision" :key="activeDivision.id" class="division-panel">
                            <p v-if="activeDivision.description" class="division-description">
                                {{ activeDivision.description }}
                            </p>

                            <TransitionGroup
                                v-if="activeDivision.users?.length"
                                name="people"
                                tag="div"
                                class="people-grid"
                                appear
                            >
                                <article
                                    v-for="(person, index) in activeDivision.users"
                                    :key="person.id"
                                    class="person-card tilt"
                                    :style="{ '--d': `${index * 60}ms` }"
                                    @pointermove="handleTilt"
                                    @pointerleave="resetTilt"
                                >
                                    <div class="person-avatar">{{ initial(person.name) }}</div>
                                    <div>
                                        <strong>{{ person.name }}</strong>
                                        <span>{{ person.jabatan_detail }}</span>
                                        <small>Angkatan {{ person.angkatan || '-' }}</small>
                                    </div>
                                </article>
                            </TransitionGroup>

                            <p v-else class="empty-state reveal">Belum ada anggota terdaftar di divisi ini.</p>
                        </div>
                    </Transition>
                </template>
            </div>
        </section>

        <!-- 5. AGENDA (BURGUNDY + LATAR GRID & CAHAYA) -->
        <section id="events" class="section bg-burgundy events-section">
            <div class="burgundy-pattern" aria-hidden="true"></div>
            <div class="burgundy-glow-orb" aria-hidden="true"></div>

            <div class="section-container">
                <div class="section-heading on-burgundy reveal">
                    <h2>Agenda dan Kegiatan</h2>
                    <p>Kegiatan HIMATIKA yang akan datang dan yang sudah berjalan.</p>
                </div>

                <div v-if="nextEvent" class="event-feature reveal">
                    <div class="event-feature-content">
                        <span class="feature-label">Kegiatan berikutnya</span>
                        <h3>{{ nextEvent.title }}</h3>
                        <p v-if="nextEvent.description">{{ nextEvent.description }}</p>
                        <p v-if="nextEvent.location" class="feature-location">{{ nextEvent.location }}</p>

                        <a
                            v-if="nextEvent.link"
                            :href="nextEvent.link"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-solid feature-cta"
                        >
                            Daftar sekarang
                        </a>
                    </div>

                    <div class="countdown" role="timer" aria-label="Hitung mundur kegiatan">
                        <div>
                            <strong>{{ countdown.days }}</strong>
                            <span>Hari</span>
                        </div>
                        <div>
                            <strong>{{ countdown.hours }}</strong>
                            <span>Jam</span>
                        </div>
                        <div>
                            <strong>{{ countdown.minutes }}</strong>
                            <span>Menit</span>
                        </div>
                        <div>
                            <strong>{{ countdown.seconds }}</strong>
                            <span>Detik</span>
                        </div>
                    </div>
                </div>

                <div v-if="eventList.length" class="event-list">
                    <article
                        v-for="(event, index) in eventList"
                        :key="event.id"
                        class="event-card reveal"
                        :style="{ '--d': `${(index % 4) * 70}ms` }"
                    >
                        <div v-if="event.parts" class="event-badge">
                            <strong>{{ event.parts.day }}</strong>
                            <span>{{ event.parts.month }}</span>
                        </div>

                        <div class="event-body">
                            <span class="event-status">{{ event.status }}</span>
                            <h3>{{ event.title }}</h3>
                            <p v-if="event.location" class="event-location">{{ event.location }}</p>
                            <p v-if="event.description" class="event-description">{{ event.description }}</p>
                        </div>

                        <a
                            v-if="event.link"
                            :href="event.link"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="event-link"
                        >
                            Daftar
                        </a>
                    </article>
                </div>

                <p v-else class="empty-state on-dark reveal">Belum ada agenda dalam waktu dekat.</p>
            </div>
        </section>

        <!-- 6. GALERI (PUTIH) -->
        <section id="galeri" class="section bg-white gallery-section">
            <div class="section-container">
                <div class="section-heading reveal">
                    <h2>Galeri Kegiatan</h2>
                    <p>Dokumentasi kegiatan HIMATIKA.</p>
                </div>

                <div v-if="galleryFilters.length" class="gallery-filters reveal">
                    <button
                        v-for="filter in galleryFilters"
                        :key="filter"
                        type="button"
                        :class="{ active: activeFilter === filter }"
                        :aria-pressed="activeFilter === filter"
                        @click="activeFilter = filter"
                    >
                        {{ filter }}
                    </button>
                </div>

                <div v-if="filteredGallery.length" class="gallery-grid">
                    <button
                        v-for="(item, index) in filteredGallery"
                        :key="item.id"
                        type="button"
                        class="gallery-item reveal"
                        :style="{ '--d': `${(index % 4) * 70}ms` }"
                        :aria-label="`Lihat ${item.title}`"
                        @click="openLightbox(item)"
                    >
                        <img
                            :src="item.src"
                            :alt="item.title"
                            loading="lazy"
                            @error="$event.target.style.display = 'none'; $event.target.nextElementSibling.style.display = 'grid'"
                        >
                        <span class="gallery-placeholder">{{ item.title }}</span>
                        <span class="gallery-overlay">
                            <strong>{{ item.title }}</strong>
                            <small v-if="item.caption">{{ item.caption }}</small>
                        </span>
                    </button>
                </div>

                <p v-else class="empty-state reveal">Dokumentasi galeri belum tersedia.</p>
            </div>
        </section>

        <!-- 7. KOTAK SARAN (BURGUNDY + LATAR PATTERN) -->
        <section id="kotak-saran" class="section bg-burgundy suggestion-section">
            <div class="burgundy-pattern" aria-hidden="true"></div>
            <div class="burgundy-glow-orb orb-left" aria-hidden="true"></div>

            <div class="section-container">
                <div class="section-heading on-burgundy reveal">
                    <h2>Kotak Saran dan Aspirasi</h2>
                    <p>Sampaikan kritik, saran, atau aspirasi tanpa perlu login. Nama dan NIM boleh dikosongkan.</p>
                </div>

                <div class="suggestion-layout" :class="{ 'has-answers': answeredList.length }">
                    <form class="suggestion-form reveal" @submit.prevent="submitSuggestion">
                        <div class="form-row">
                            <div class="form-field">
                                <label for="sender-name">Nama (opsional)</label>
                                <input
                                    id="sender-name"
                                    v-model="suggestionForm.sender_name"
                                    type="text"
                                    placeholder="Kosongkan jika anonim"
                                    autocomplete="name"
                                >
                                <span v-if="suggestionForm.errors.sender_name" class="form-error">
                                    {{ suggestionForm.errors.sender_name }}
                                </span>
                            </div>

                            <div class="form-field">
                                <label for="sender-nim">NIM (opsional)</label>
                                <input
                                    id="sender-nim"
                                    v-model="suggestionForm.sender_nim"
                                    type="text"
                                    inputmode="numeric"
                                    placeholder="Contoh: 2305..."
                                >
                                <span v-if="suggestionForm.errors.sender_nim" class="form-error">
                                    {{ suggestionForm.errors.sender_nim }}
                                </span>
                            </div>
                        </div>

                        <div class="form-field">
                            <span class="field-label" id="category-label">Kategori</span>
                            <div class="category-chips" role="radiogroup" aria-labelledby="category-label">
                                <button
                                    v-for="category in suggestionCategories"
                                    :key="category.value"
                                    type="button"
                                    role="radio"
                                    :aria-checked="suggestionForm.category === category.value"
                                    :class="{ active: suggestionForm.category === category.value }"
                                    @click="suggestionForm.category = category.value"
                                >
                                    {{ category.label }}
                                </button>
                            </div>
                            <span v-if="suggestionForm.errors.category" class="form-error">
                                {{ suggestionForm.errors.category }}
                            </span>
                        </div>

                        <div class="form-field">
                            <label for="suggestion-message">Pesan</label>
                            <textarea
                                id="suggestion-message"
                                v-model="suggestionForm.message"
                                rows="5"
                                required
                                minlength="10"
                                placeholder="Tulis pesan minimal 10 karakter"
                            ></textarea>
                            <div class="field-footer">
                                <span v-if="suggestionForm.errors.message" class="form-error">
                                    {{ suggestionForm.errors.message }}
                                </span>
                                <span
                                    class="char-count"
                                    :class="{ ready: suggestionForm.message.trim().length >= 10 }"
                                >
                                    {{ suggestionForm.message.trim().length }} karakter
                                </span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-solid form-submit" :disabled="suggestionForm.processing">
                            <span v-if="suggestionForm.processing" class="spinner" aria-hidden="true"></span>
                            {{ suggestionForm.processing ? 'Mengirim...' : 'Kirim pesan' }}
                        </button>
                    </form>

                    <aside v-if="answeredList.length" class="answers reveal" style="--d: 120ms">
                        <h3>Sudah dijawab pengurus</h3>

                        <TransitionGroup name="answer" tag="ul" class="answer-list">
                            <li v-for="answer in visibleAnswers" :key="answer.id" class="answer-item">
                                <span class="answer-category">{{ categoryLabel(answer.category) }}</span>
                                <p class="answer-message">{{ answer.message }}</p>

                                <div v-if="answer.reply" class="answer-reply">
                                    <strong>Jawaban pengurus</strong>
                                    <p>{{ answer.reply }}</p>
                                </div>

                                <small>{{ answer.sender }}<template v-if="answer.date"> · {{ answer.date }}</template></small>
                            </li>
                        </TransitionGroup>

                        <button
                            v-if="answeredList.length > 3"
                            type="button"
                            class="answers-toggle"
                            @click="showAllAnswers = !showAllAnswers"
                        >
                            {{ showAllAnswers ? 'Tampilkan lebih sedikit' : `Lihat semua (${answeredList.length})` }}
                        </button>
                    </aside>
                </div>
            </div>
        </section>

        <!-- 8. FOOTER (PUTIH PENUTUP SELANG-SELING) -->
        <footer id="contact" class="main-footer">
            <div class="footer-glow-line"></div>

            <div class="footer-container">
                <div class="footer-top">
                    <div class="footer-brand reveal">
                        <div class="footer-logos">
                            <img src="/images/logo-uui.png" alt="Logo UUI">
                            <img src="/images/logo-himatika.png" alt="Logo HIMATIKA">
                        </div>

                        <h2>HIMATIKA</h2>
                        <p>Himpunan Mahasiswa Informatika, Universitas Ubudiyah Indonesia.</p>
                    </div>

                    <div class="footer-social reveal" style="--d: 120ms">
                        <h3>Terhubung dengan Kami</h3>

                        <ul class="social-list">
                            <li v-for="social in socials" :key="social.key">
                                <a
                                    :href="social.href"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="social-link"
                                    :aria-label="`${social.label} HIMATIKA UUI`"
                                >
                                    <svg
                                        v-if="social.key === 'instagram'"
                                        viewBox="0 0 24 24"
                                        width="20"
                                        height="20"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <rect x="3" y="3" width="18" height="18" rx="5" />
                                        <circle cx="12" cy="12" r="4" />
                                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                                    </svg>
                                    <svg
                                        v-else
                                        viewBox="0 0 24 24"
                                        width="20"
                                        height="20"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path d="M19.6 6.7a4.9 4.9 0 0 1-3.8-4.2V2h-3.4v13.6a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .8.1V9.3a6.3 6.3 0 1 0 5.5 6.3V9a8.2 8.2 0 0 0 4.8 1.5V7.1a4.9 4.9 0 0 1-1-.4z" />
                                    </svg>
                                    <span>{{ social.label }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="footer-wordmark reveal" aria-hidden="true">HIMATIKA</div>

                <div class="footer-bottom">
                    <span>© 2026 HIMATIKA UUI. Hak cipta dilindungi.</span>
                    <button type="button" @click="backToTop">Kembali ke atas</button>
                </div>
            </div>
        </footer>

        <Transition name="lightbox">
            <div
                v-if="lightboxOpen"
                class="gallery-lightbox"
                role="dialog"
                aria-modal="true"
                aria-label="Pratinjau foto galeri"
                @click.self="closeLightbox"
            >
                <button type="button" class="lightbox-close" aria-label="Tutup" @click="closeLightbox">×</button>
                <button type="button" class="lightbox-arrow" aria-label="Foto sebelumnya" @click="stepImage(-1)">‹</button>

                <div v-if="selectedImage" class="lightbox-content">
                    <Transition name="lightbox-image" mode="out-in">
                        <img :key="selectedImage.id" :src="selectedImage.src" :alt="selectedImage.title">
                    </Transition>
                    <div class="lightbox-caption">
                        <strong>{{ selectedImage.title }}</strong>
                        <small v-if="selectedImage.caption">{{ selectedImage.caption }}</small>
                        <span v-if="selectedIndex >= 0">{{ selectedIndex + 1 }} / {{ filteredGallery.length }}</span>
                    </div>
                </div>

                <button type="button" class="lightbox-arrow" aria-label="Foto berikutnya" @click="stepImage(1)">›</button>
            </div>
        </Transition>
    </main>
</template>

<style>
:root {
    --burgundy: #790d35;
    --burgundy-dark: #4b061e;
    --burgundy-deep: #300313;
    --burgundy-light: #a72c5b;
    --pink: #f5dce7;
    --pink-soft: #e7a9c3;
    --text-dark: #321321;
    --muted: #7d6272;
    --ease: cubic-bezier(.2, .8, .2, 1);
}

* { box-sizing: border-box; }

html {
    scroll-behavior: smooth;
    scroll-padding-top: 90px;
}

body {
    margin: 0;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    -webkit-font-smoothing: antialiased;
    text-rendering: optimizeLegibility;
}

h1, h2, h3 { text-wrap: balance; }
p { text-wrap: pretty; }

::selection {
    color: white;
    background: var(--burgundy-light);
}

button, a, input, textarea { font: inherit; }
button { cursor: pointer; }

.landing-page {
    overflow: clip;
    color: var(--text-dark);
    background: #ffffff;
}

:focus-visible {
    outline: 2px solid var(--burgundy-light);
    outline-offset: 3px;
}

/* ---------- POLA LATAR BURGUNDY & PUTIH ---------- */

.bg-white {
    color: var(--text-dark);
    background: #ffffff;
}

.bg-burgundy {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    color: white;
    background: linear-gradient(155deg, #4b061e 0%, #6d0d31 55%, #3a0317 100%);
}

.burgundy-pattern {
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background-image:
        linear-gradient(rgba(255, 255, 255, 0.045) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
    background-size: 64px 64px;
    -webkit-mask-image: radial-gradient(ellipse 80% 75% at 50% 45%, #000 10%, transparent 82%);
    mask-image: radial-gradient(ellipse 80% 75% at 50% 45%, #000 10%, transparent 82%);
}

.burgundy-glow-orb {
    position: absolute;
    top: -120px;
    right: -120px;
    z-index: -1;
    width: 460px;
    height: 460px;
    border-radius: 50%;
    pointer-events: none;
    background: radial-gradient(circle, rgba(231, 169, 195, 0.16), transparent 68%);
}

.burgundy-glow-orb.orb-left {
    top: auto;
    bottom: -140px;
    right: auto;
    left: -120px;
}

.section-bg-photo {
    position: absolute;
    inset: -8px;
    z-index: -2;
    width: calc(100% + 16px);
    height: calc(100% + 16px);
    object-fit: cover;
    object-position: center;
    filter: blur(2.5px);
    transform: scale(1.02);
}

.burgundy-photo-overlay {
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background: linear-gradient(135deg, rgba(42, 3, 18, 0.72), rgba(75, 6, 30, 0.64));
}

/* ---------- SCROLL PROGRESS ---------- */

.scroll-progress {
    position: fixed;
    inset: 0 0 auto;
    z-index: 120;
    height: 3px;
    pointer-events: none;
}

.scroll-progress span {
    display: block;
    height: 100%;
    background: linear-gradient(90deg, var(--burgundy-light), var(--pink-soft));
    transform-origin: left;
    transform: scaleX(0);
}

.btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 48px;
    padding: 13px 26px;
    overflow: hidden;
    border: 1px solid transparent;
    border-radius: 12px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    transition: transform .3s var(--ease), box-shadow .3s, background .3s, border-color .3s;
}

.btn::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(105deg, transparent 30%, rgba(255,255,255,.28) 50%, transparent 70%);
    transform: translateX(-120%);
    transition: transform .7s var(--ease);
}

.btn:hover:not(:disabled)::before { transform: translateX(120%); }
.btn:hover:not(:disabled) { transform: translateY(-3px); }
.btn:active:not(:disabled) { transform: translateY(0) scale(.98); }
.btn:disabled { opacity: .65; cursor: not-allowed; }

.btn-solid {
    color: white;
    background: linear-gradient(120deg, #a72c5b, #790d35);
    box-shadow: 0 10px 28px rgba(75,6,30,.28);
}

.btn-solid:hover:not(:disabled) { box-shadow: 0 16px 36px rgba(75,6,30,.38); }

.btn-ghost {
    color: white;
    border-color: rgba(255,255,255,.35);
    background: rgba(255,255,255,.08);
    backdrop-filter: blur(8px);
}

.btn-ghost:hover:not(:disabled) {
    border-color: rgba(255,255,255,.6);
    background: rgba(255,255,255,.16);
}

.hero {
    --mx: 62vw;
    --my: 38vh;

    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 100vh;
    min-height: 100svh;
    isolation: isolate;
    overflow: hidden;
    color: white;
    background: var(--burgundy-dark);
}

.campus-parallax {
    position: absolute;
    inset: -8% 0 0;
    z-index: -6;
    will-change: translate;
}

.campus-background {
    position: absolute;
    inset: 0;
    background: url('/images/login-campus.jpg') center / cover no-repeat;
    transform: scale(1.03);
    animation: campusZoom 20s ease-in-out infinite alternate;
}

.campus-overlay {
    position: absolute;
    inset: 0;
    z-index: -5;
    background:
        linear-gradient(90deg, rgba(45,3,19,.78), rgba(65,5,29,.56), rgba(42,4,20,.42)),
        linear-gradient(0deg, rgba(35,2,15,.65), transparent 60%);
}

.burgundy-shape {
    position: absolute;
    inset: -30px -60px -30px 0;
    z-index: -4;
    background: linear-gradient(135deg, rgba(138,23,67,.52), rgba(80,7,33,.66));
    clip-path: polygon(83% 0, 100% 0, 100% 100%, 62% 100%);
    animation: shapeDrift 14s ease-in-out infinite alternate;
}

.burgundy-inner-shape {
    position: absolute;
    inset: -30px -60px -30px 0;
    z-index: -3;
    background: rgba(55,4,24,.48);
    clip-path: polygon(94% 0, 100% 0, 100% 100%, 78% 100%);
    animation: shapeDrift 18s ease-in-out infinite alternate-reverse;
}

.hero-spotlight {
    position: absolute;
    top: 0;
    left: 0;
    z-index: -1;
    width: 640px;
    height: 640px;
    margin: -320px 0 0 -320px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(231,169,195,.17), transparent 62%);
    translate: var(--mx) var(--my);
    transition: translate .8s var(--ease);
    pointer-events: none;
}

.hero-grain {
    position: absolute;
    inset: 0;
    z-index: -1;
    opacity: .09;
    mix-blend-mode: overlay;
    pointer-events: none;
    background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 .55 0'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>");
}

.landing-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 32px 6%;
    animation: fadeDown .9s var(--ease) both;
}

.brand, .brand-logos {
    display: flex;
    align-items: center;
    gap: 12px;
}

.brand-logos img { width: 48px; height: 48px; object-fit: contain; }
.brand-logos img:last-child { width: 55px; height: 55px; }

.brand-text h3 {
    margin: 0;
    font-size: 19px;
    font-weight: 900;
    letter-spacing: 2px;
}

.brand-text p {
    margin: 4px 0 0;
    font-size: 12px;
    color: rgba(255,255,255,.75);
}

.header-action {
    padding: 11px 22px;
    border: 1px solid rgba(255,255,255,.3);
    border-radius: 11px;
    color: white;
    background: rgba(255,255,255,.08);
    backdrop-filter: blur(8px);
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: background .3s, border-color .3s, transform .3s var(--ease);
}

.header-action:hover {
    border-color: rgba(255,255,255,.6);
    background: rgba(255,255,255,.18);
    transform: translateY(-2px);
}

.hero-content {
    width: 100%;
    max-width: none;
    margin: auto 0;
    padding: 50px 6% 65px;
}

.hero-copy { max-width: 920px; }

.hero-eyebrow {
    display: flex;
    align-items: center;
    gap: 14px;
    margin: 0 0 22px;
    color: var(--pink-soft);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .22em;
    text-transform: uppercase;
    animation: heroReveal .9s var(--ease) .1s both;
}

.eyebrow-line {
    flex: 0 0 48px;
    height: 1px;
    background: currentColor;
    transform-origin: left;
    animation: lineGrow 1.1s var(--ease) .35s both;
}

/* ---------- HERO HIGHLIGHTER WIPE (RAPI & PRESISI) ---------- */

.hero-title-wrap {
    margin: 0 0 22px;
}

.hero-wipe-title {
    position: relative;
    display: inline-block;
    margin: 0;
    padding: 0.04em 0.08em 0.1em 0.02em;
    isolation: isolate;
    font-size: clamp(58px, 10vw, 142px);
    font-weight: 900;
    line-height: 0.95;
    letter-spacing: -0.045em;
    color: #ffffff;
}

.wipe-highlight {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0.06em;
    height: 0.34em;
    z-index: -1;
    border-radius: 0.08em;
    background: linear-gradient(
        90deg,
        #a72c5b 0%,
        #790d35 68%,
        rgba(121, 13, 53, 0.35) 100%
    );
    box-shadow: 0 8px 24px rgba(32, 2, 13, 0.38);
    clip-path: inset(0 100% 0 0 round 0.08em);
    transition: clip-path 0.8s cubic-bezier(0.22, 1, 0.36, 1) 0.08s;
}

.hero-title-wrap.is-visible .wipe-highlight {
    clip-path: inset(0 0% 0 0 round 0.08em);
}

.wipe-text {
    position: relative;
    display: inline-flex;
    align-items: baseline;
    overflow: hidden;
    text-shadow: 0 8px 26px rgba(20, 0, 8, 0.36);
}

.hero-letter {
    display: inline-block;
    clip-path: inset(0 0 100% 0);
    transform: translateY(0.22em);
    transition:
        clip-path 0.55s cubic-bezier(0.22, 1, 0.36, 1) calc(var(--i) * 45ms + 140ms),
        transform 0.55s cubic-bezier(0.22, 1, 0.36, 1) calc(var(--i) * 45ms + 140ms);
}

.hero-title-wrap.is-visible .hero-letter {
    clip-path: inset(0 0 0% 0);
    transform: translateY(0);
}

.hero-copy h2 {
    margin: 0;
    font-size: clamp(20px, 3vw, 36px);
    font-weight: 700;
    line-height: 1.35;
    color: rgba(255,255,255,.94);
    animation: heroReveal .9s var(--ease) .65s both;
}

.hero-lead {
    max-width: 52ch;
    margin: 22px 0 0;
    color: rgba(255,255,255,.76);
    font-size: 16px;
    line-height: 1.75;
    animation: heroReveal .9s var(--ease) .8s both;
}

.hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    margin-top: 34px;
    animation: heroReveal .9s var(--ease) .95s both;
}

.landing-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 18px 6%;
    border-top: 1px solid rgba(255,255,255,.18);
    color: rgba(255,255,255,.7);
    font-size: 12px;
    animation: heroReveal .9s var(--ease) 1.1s both;
}

.scroll-cue {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 4px 0;
    border: 0;
    color: rgba(255,255,255,.78);
    background: transparent;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .2em;
    text-transform: uppercase;
    transition: color .25s;
}

.scroll-cue:hover { color: white; }
.scroll-cue:focus-visible { outline-color: var(--pink); }

.scroll-cue-track {
    position: relative;
    display: block;
    width: 1px;
    height: 36px;
    overflow: hidden;
    background: rgba(255,255,255,.22);
}

.scroll-cue-track::after {
    content: '';
    position: absolute;
    inset: 0 0 auto;
    height: 50%;
    background: white;
    animation: scrollCue 2.4s var(--ease) infinite;
}

/* ---------- NAVBAR & SIDEBAR MENU (TANPA TOMBOL LOGIN) ---------- */

.floating-navbar {
    position: fixed;
    top: 20px;
    left: 50%;
    z-index: 110;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    width: min(94%, 1080px);
    min-height: 68px;
    padding: 10px 18px 10px 22px;
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 20px;
    background: rgba(65,5,29,.84);
    backdrop-filter: blur(22px);
    -webkit-backdrop-filter: blur(22px);
    box-shadow: 0 15px 50px rgba(30,0,12,.25);
    transform: translateX(-50%);
}

.floating-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0;
    border: 0;
    color: white;
    background: transparent;
    flex-shrink: 0;
}

.floating-brand img { width: 36px; height: 36px; object-fit: contain; transition: transform .5s var(--ease); }
.floating-brand:hover img:first-child { transform: rotate(-8deg) scale(1.08); }
.floating-brand:hover img:nth-child(2) { transform: rotate(8deg) scale(1.08); }

.floating-brand span {
    margin-left: 4px;
    font-size: 19px;
    font-weight: 900;
    letter-spacing: 2px;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 4px;
    margin: 0 0 0 auto;
    padding: 0;
    list-style: none;
}

.floating-navbar.has-auth .nav-links {
    margin-left: 0;
}

.nav-links button {
    position: relative;
    padding: 9px 14px;
    border: 0;
    border-radius: 10px;
    color: rgba(255,255,255,.8);
    background: transparent;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    transition: color .25s, background .25s;
}

.nav-links button::after {
    content: '';
    position: absolute;
    left: 14px;
    right: 14px;
    bottom: 4px;
    height: 2px;
    border-radius: 2px;
    background: var(--pink-soft);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform .4s var(--ease);
}

.nav-links button:hover { color: white; background: rgba(255,255,255,.08); }
.nav-links button.active { color: white; background: rgba(255,255,255,.1); }
.nav-links button.active::after { transform: scaleX(1); }

.nav-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

.floating-login {
    display: inline-flex;
    align-items: center;
    min-height: 42px;
    padding: 9px 20px;
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 11px;
    color: white;
    background: linear-gradient(120deg, #941b4b, #500720);
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: background .3s, box-shadow .3s, transform .3s var(--ease);
}

.floating-login:hover {
    background: linear-gradient(120deg, #a72c5b, #650b2d);
    box-shadow: 0 8px 25px rgba(0,0,0,.2);
    transform: translateY(-2px);
}

.floating-brand:focus-visible,
.floating-login:focus-visible,
.nav-links button:focus-visible,
.menu-toggle:focus-visible,
.mobile-menu button:focus-visible {
    outline-color: var(--pink);
}

.menu-toggle {
    display: none;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 5px;
    width: 42px;
    height: 42px;
    padding: 0;
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 11px;
    background: rgba(255,255,255,.07);
    transition: background .25s, border-color .25s;
}

.menu-toggle:hover {
    background: rgba(255,255,255,.14);
    border-color: rgba(255,255,255,.38);
}

.menu-toggle span {
    display: block;
    width: 18px;
    height: 2px;
    border-radius: 2px;
    background: white;
    transition: transform .4s var(--ease), opacity .25s;
}

.menu-toggle.open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
.menu-toggle.open span:nth-child(2) { opacity: 0; transform: scaleX(0); }
.menu-toggle.open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

.mobile-menu {
    position: absolute;
    top: calc(100% + 10px);
    left: 0;
    right: 0;
    display: none;
    flex-direction: column;
    gap: 4px;
    margin: 0;
    padding: 10px;
    list-style: none;
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 18px;
    background: rgba(48,3,19,.96);
    backdrop-filter: blur(22px);
    box-shadow: 0 22px 60px rgba(25,0,10,.45);
    transform-origin: top center;
}

.mobile-menu li {
    animation: menuItem .45s var(--ease) both;
    animation-delay: calc(var(--i) * 40ms + 50ms);
}

.mobile-menu button {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 13px 16px;
    border: 0;
    border-radius: 11px;
    color: rgba(255,255,255,.86);
    background: transparent;
    text-align: left;
    font-size: 14px;
    font-weight: 600;
    transition: background .25s, color .25s, padding .3s var(--ease);
}

.mobile-menu button:hover,
.mobile-menu button.active {
    color: white;
    background: rgba(255,255,255,.12);
    padding-left: 20px;
}

.mobile-item-arrow {
    color: var(--pink-soft);
    font-size: 18px;
    font-weight: 400;
    line-height: 1;
}

.navbar-enter-active,
.navbar-leave-active {
    transition: opacity .4s ease, transform .5s var(--ease);
}

.navbar-enter-from,
.navbar-leave-to {
    opacity: 0;
    transform: translate(-50%, -25px) scale(.96);
}

.mobile-menu-enter-active,
.mobile-menu-leave-active {
    transition: opacity .25s ease, transform .35s var(--ease);
}

.mobile-menu-enter-from,
.mobile-menu-leave-to {
    opacity: 0;
    transform: translateY(-10px) scale(.97);
}

.section {
    position: relative;
    padding: 115px 6%;
}

.section-container {
    width: 100%;
    max-width: 1200px;
    margin: auto;
}

.section-heading {
    max-width: 680px;
    margin: 0 auto 60px;
    text-align: center;
}

.section-heading h2 {
    margin: 0 0 14px;
    color: var(--text-dark);
    font-size: clamp(32px, 5vw, 52px);
    font-weight: 900;
    letter-spacing: -.04em;
}

.section-heading h2::after {
    content: '';
    display: block;
    width: 0;
    height: 3px;
    margin: 18px auto 0;
    border-radius: 3px;
    background: linear-gradient(90deg, var(--burgundy), var(--pink-soft));
    transition: width .9s var(--ease) .35s;
}

.section-heading.is-visible h2::after { width: 64px; }

.section-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 16px;
    line-height: 1.7;
}

.section-heading.on-burgundy h2 { color: white; }
.section-heading.on-burgundy p { color: rgba(255, 255, 255, 0.8); }
.section-heading.on-burgundy h2::after { background: linear-gradient(90deg, var(--pink-soft), white); }

.reveal {
    opacity: 0;
    translate: 0 32px;
    transition:
        opacity .75s ease var(--d, 0ms),
        translate .75s var(--ease) var(--d, 0ms),
        transform .3s ease,
        border-color .3s,
        background-color .3s,
        box-shadow .3s;
}

.reveal.is-visible {
    opacity: 1;
    translate: 0 0;
}

.empty-state {
    margin: 0;
    padding: 40px 20px;
    border: 1px dashed #e3c3d3;
    border-radius: 16px;
    color: var(--muted);
    text-align: center;
    font-size: 15px;
}

.empty-state.on-dark {
    border-color: rgba(255,255,255,.28);
    color: rgba(255,255,255,.85);
    background: rgba(255,255,255,.04);
}

.tilt {
    --glow-x: 50%;
    --glow-y: 50%;
    --glow: rgba(167,44,91,.1);
    background-image: radial-gradient(circle at var(--glow-x) var(--glow-y), var(--glow), transparent 46%);
    will-change: transform;
}

/* ---------- TENTANG (PUTIH) ---------- */

.about-grid {
    display: grid;
    grid-template-columns: auto 1fr;
    align-items: center;
    gap: 56px;
    max-width: 960px;
    margin: 0 auto;
}

.about-visual {
    display: flex;
    align-items: center;
    justify-content: center;
}

.about-logo-badge {
    --rx: 0deg;
    --ry: 0deg;
    --gx: 50%;
    --gy: 50%;

    position: relative;
    display: grid;
    place-items: center;
    width: 148px;
    height: 148px;
    padding: 18px;
    overflow: hidden;
    border: 1px solid #ecd3df;
    border-radius: 32px;
    background: linear-gradient(145deg, #ffffff, #fdf3f7);
    box-shadow:
        0 20px 44px rgba(75, 6, 30, 0.09),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
    transform-style: preserve-3d;
    transform: perspective(600px) rotateX(var(--rx)) rotateY(var(--ry));
    transition:
        transform 0.25s var(--ease),
        border-color 0.3s,
        box-shadow 0.3s;
    animation: badgeFloat 5s ease-in-out infinite;
}

.about-logo-badge:hover {
    animation-play-state: paused;
    border-color: var(--burgundy-light);
    box-shadow:
        0 24px 50px rgba(75, 6, 30, 0.14),
        0 0 26px rgba(167, 44, 91, 0.15);
}

.about-logo-badge:active {
    transform: perspective(600px) rotateX(var(--rx)) rotateY(var(--ry)) scale(0.94);
}

.about-logo-badge img {
    position: relative;
    z-index: 2;
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: drop-shadow(0 8px 14px rgba(75, 6, 30, 0.15));
    transition: transform 0.7s var(--ease);
}

.about-logo-badge:hover img { transform: scale(1.08); }
.about-logo-badge.is-flipped img { transform: rotateY(360deg) scale(1.08); }

.badge-orbit {
    position: absolute;
    inset: 10px;
    border: 1px dashed rgba(121, 13, 53, 0.22);
    border-radius: 24px;
    pointer-events: none;
    animation: badgeOrbitSpin 16s linear infinite;
}

.badge-sheen {
    position: absolute;
    inset: 0;
    z-index: 3;
    pointer-events: none;
    background: radial-gradient(
        circle at var(--gx) var(--gy),
        rgba(255, 255, 255, 0.75),
        transparent 62%
    );
    opacity: 0;
    transition: opacity 0.3s;
}

.about-logo-badge:hover .badge-sheen { opacity: 1; }

.about-content h3 {
    margin: 0 0 18px;
    color: var(--text-dark);
    font-size: clamp(28px, 3.6vw, 40px);
    line-height: 1.2;
    letter-spacing: -.03em;
}

.about-content p {
    max-width: 60ch;
    margin: 0;
    color: var(--muted);
    font-size: 16px;
    line-height: 1.85;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    margin-top: 70px;
    overflow: hidden;
    border: 1px solid #ecd3df;
    border-radius: 20px;
    background: white;
    box-shadow: 0 14px 36px rgba(75, 6, 30, 0.05);
}

.stat {
    padding: 30px 20px;
    text-align: center;
    border-right: 1px solid #f2e2ea;
    transition: background .3s;
}

.stat:last-child { border-right: 0; }
.stat:hover { background: #fdf5f8; }

.stat strong {
    display: block;
    color: var(--burgundy);
    font-size: clamp(32px, 4vw, 46px);
    font-weight: 900;
    letter-spacing: -.03em;
    font-variant-numeric: tabular-nums;
}

.stat span {
    display: block;
    margin-top: 4px;
    color: var(--muted);
    font-size: 14px;
    font-weight: 600;
}

/* ---------- INFORMASI (BURGUNDY + FOTO LATAR) ---------- */

.information-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

.information-card {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 18px;
    color: var(--text-dark);
    background: white;
    box-shadow: 0 18px 40px rgba(20, 0, 9, 0.28);
}

.information-image {
    display: grid;
    place-items: center;
    height: 210px;
    overflow: hidden;
    background: linear-gradient(135deg, #6d1539, #d18ba8);
}

.information-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .7s var(--ease);
}

.information-image .information-fallback {
    width: 90px;
    height: 90px;
    object-fit: contain;
    opacity: .55;
}

.information-card:hover {
    transform: translateY(-6px);
    border-color: var(--pink-soft);
    box-shadow: 0 24px 50px rgba(20, 0, 9, 0.38);
}

.information-card:hover .information-image img:not(.information-fallback) { transform: scale(1.07); }

.information-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    padding: 22px;
}

.information-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.card-category {
    padding: 4px 11px;
    border-radius: 999px;
    color: var(--burgundy);
    background: #f9e8ef;
    font-size: 12px;
    font-weight: 700;
}

.information-meta time {
    color: var(--muted);
    font-size: 12px;
}

.information-content h3 {
    margin: 14px 0 8px;
    font-size: 18px;
    line-height: 1.45;
}

.information-content p {
    display: -webkit-box;
    margin: 0;
    overflow: hidden;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    -webkit-box-orient: vertical;
}

/* ---------- PENGURUS (PUTIH) ---------- */

.leader-grid {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 18px;
}

.member-card {
    flex: 0 1 calc(25% - 14px);
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 28px 16px 24px;
    border: 1px solid #eed6e2;
    border-radius: 18px;
    text-align: center;
    background-color: #fffafd;
    transform-style: preserve-3d;
}

.member-card:hover {
    border-color: var(--burgundy-light);
    background-color: white;
    box-shadow: 0 20px 44px rgba(75, 6, 30, 0.1);
}

.member-card-featured {
    flex-basis: calc(28% - 14px);
    padding: 40px 18px 34px;
    border-color: var(--burgundy);
    background-color: #fdf2f6;
    box-shadow: 0 24px 52px rgba(75, 6, 30, 0.12);
}

.member-card-featured .member-avatar {
    width: 108px;
    height: 108px;
    font-size: 38px;
    color: white;
    border-color: var(--burgundy);
    box-shadow: 0 0 0 6px rgba(121, 13, 53, 0.12);
}

.member-card-featured .member-position { font-size: 14px; }
.member-card-featured h3 { font-size: 19px; }

.member-avatar {
    display: grid;
    place-items: center;
    width: 88px;
    height: 88px;
    margin-bottom: 16px;
    overflow: hidden;
    border: 1px solid #e2bfd0;
    border-radius: 50%;
    color: white;
    background: linear-gradient(145deg, #a72c5b, #4b061e);
    font-size: 30px;
    font-weight: 900;
    transition: transform .5s var(--ease);
}

.member-avatar img { width: 100%; height: 100%; object-fit: cover; }
.member-card:hover .member-avatar { transform: scale(1.07); }

.member-position {
    color: var(--burgundy);
    font-size: 13px;
    font-weight: 700;
}

.member-card h3 {
    margin: 10px 0 0;
    color: var(--text-dark);
    font-size: 16px;
    font-weight: 700;
}

.member-subheading {
    margin: 70px 0 26px;
    color: var(--text-dark);
    font-size: clamp(24px, 3.5vw, 32px);
    letter-spacing: -.02em;
    text-align: center;
}

.division-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-bottom: 34px;
}

.division-tabs button {
    padding: 10px 20px;
    border: 1px solid #e6c7d6;
    border-radius: 999px;
    color: var(--burgundy);
    background: #fffafd;
    font-size: 14px;
    font-weight: 600;
    transition: color .25s, background .25s, border-color .25s, transform .3s var(--ease);
}

.division-tabs button:hover {
    border-color: var(--burgundy);
    transform: translateY(-2px);
}

.division-tabs button.active {
    border-color: transparent;
    color: white;
    background: var(--burgundy);
}

.division-tabs button:focus-visible { outline-color: var(--pink); }

.division-panel { min-height: 120px; }

.division-description {
    max-width: 62ch;
    margin: 0 auto 30px;
    color: var(--muted);
    text-align: center;
    font-size: 15px;
    line-height: 1.75;
}

.people-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 14px;
}

.person-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px;
    border: 1px solid #eed6e2;
    border-radius: 16px;
    background-color: #fffafd;
    transition: transform .25s ease, border-color .3s, background-color .3s, box-shadow .3s;
}

.person-card:hover {
    border-color: var(--burgundy-light);
    background-color: white;
    box-shadow: 0 12px 28px rgba(75, 6, 30, 0.08);
}

.person-avatar {
    display: grid;
    place-items: center;
    flex: 0 0 48px;
    width: 48px;
    height: 48px;
    border: 1px solid #e2bfd0;
    border-radius: 50%;
    color: white;
    background: linear-gradient(145deg, #a72c5b, #4b061e);
    font-size: 18px;
    font-weight: 800;
}

.person-card strong { display: block; color: var(--text-dark); font-size: 15px; font-weight: 700; }

.person-card span {
    display: block;
    margin-top: 3px;
    color: var(--burgundy);
    font-size: 13px;
    font-weight: 600;
}

.person-card small {
    display: block;
    margin-top: 5px;
    color: var(--muted);
    font-size: 12px;
}

.division-panel-enter-active,
.division-panel-leave-active { transition: opacity .25s ease, translate .3s var(--ease); }

.division-panel-enter-from { opacity: 0; translate: 0 14px; }
.division-panel-leave-to { opacity: 0; translate: 0 -8px; }

.people-enter-active {
    transition: opacity .55s ease var(--d, 0ms), translate .55s var(--ease) var(--d, 0ms);
}

.people-enter-from { opacity: 0; translate: 0 24px; }

/* ---------- AGENDA (BURGUNDY) ---------- */

.event-feature {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 32px;
    padding: 45px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 24px;
    color: white;
    background: rgba(255, 255, 255, 0.07);
    backdrop-filter: blur(12px);
    box-shadow: 0 25px 60px rgba(20, 0, 9, 0.28);
}

.feature-label {
    color: var(--pink-soft);
    font-size: 14px;
    font-weight: 700;
}

.event-feature h3 {
    margin: 10px 0 12px;
    font-size: clamp(25px, 4vw, 38px);
    letter-spacing: -.02em;
}

.event-feature-content { flex: 1 1 340px; }

.event-feature-content p {
    max-width: 60ch;
    margin: 0;
    color: rgba(255,255,255,.82);
    font-size: 15px;
    line-height: 1.7;
}

.event-feature-content .feature-location {
    margin-top: 10px;
    color: var(--pink-soft);
    font-weight: 600;
}

.feature-cta {
    margin-top: 24px;
    color: var(--burgundy-dark);
    background: var(--pink);
    box-shadow: none;
}

.feature-cta:hover:not(:disabled) { box-shadow: 0 14px 30px rgba(0,0,0,.25); }

.countdown {
    display: flex;
    gap: 14px;
}

.countdown div {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 84px;
    padding: 16px 12px;
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 14px;
    background: rgba(255,255,255,.08);
}

.countdown strong {
    font-size: 30px;
    font-variant-numeric: tabular-nums;
}

.countdown span {
    margin-top: 4px;
    color: var(--pink-soft);
    font-size: 12px;
}

.event-list {
    display: grid;
    gap: 14px;
    margin-top: 26px;
}

.event-card {
    display: flex;
    align-items: center;
    gap: 22px;
    padding: 22px 24px;
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 16px;
    color: var(--text-dark);
    background: white;
}

.event-card:hover {
    border-color: var(--pink-soft);
    transform: translateX(6px);
    box-shadow: 0 14px 34px rgba(20, 0, 9, 0.24);
}

.event-badge {
    display: flex;
    flex: 0 0 64px;
    flex-direction: column;
    align-items: center;
    padding: 10px 0;
    border-radius: 14px;
    color: white;
    background: linear-gradient(160deg, #a72c5b, #5b0928);
}

.event-badge strong { font-size: 22px; line-height: 1; }
.event-badge span { margin-top: 4px; font-size: 12px; font-weight: 600; }

.event-body { flex: 1; min-width: 0; }

.event-status {
    display: inline-block;
    padding: 3px 11px;
    border-radius: 999px;
    color: var(--burgundy);
    background: #f9e8ef;
    font-size: 12px;
    font-weight: 700;
    text-transform: capitalize;
}

.event-card h3 { margin: 10px 0 4px; font-size: 18px; }

.event-card p {
    margin: 4px 0 0;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.6;
}

.event-description {
    display: -webkit-box;
    overflow: hidden;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
}

.event-link {
    flex-shrink: 0;
    padding: 10px 20px;
    border: 1px solid #e3bfd0;
    border-radius: 10px;
    color: var(--burgundy);
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: color .25s, background .25s, border-color .25s;
}

.event-link:hover {
    border-color: var(--burgundy);
    color: white;
    background: var(--burgundy);
}

/* ---------- GALERI (PUTIH) ---------- */

.gallery-filters {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-bottom: 35px;
}

.gallery-filters button {
    padding: 10px 20px;
    border: 1px solid #e9cbd9;
    border-radius: 30px;
    color: var(--burgundy);
    background: #fffafd;
    font-size: 14px;
    font-weight: 600;
    transition: color .25s, background .25s, transform .3s var(--ease);
}

.gallery-filters button:hover { transform: translateY(-2px); }

.gallery-filters button.active,
.gallery-filters button:hover {
    color: white;
    background: var(--burgundy);
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-auto-rows: 240px;
    grid-auto-flow: dense;
    gap: 14px;
}

.gallery-item {
    position: relative;
    padding: 0;
    overflow: hidden;
    border: 0;
    border-radius: 16px;
    background: linear-gradient(135deg, #6d1539, #d18ba8);
}

.gallery-item:nth-child(7n + 1) { grid-column: span 2; grid-row: span 2; }
.gallery-item:nth-child(7n + 5) { grid-column: span 2; }

.gallery-item img {
    position: absolute;
    inset: 0;
    z-index: 1;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .7s var(--ease);
}

.gallery-placeholder {
    position: absolute;
    inset: 0;
    display: none;
    place-items: center;
    padding: 12px;
    color: white;
    font-size: 14px;
    font-weight: 700;
}

.gallery-overlay {
    position: absolute;
    inset: 0;
    z-index: 2;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    gap: 3px;
    padding: 18px;
    color: white;
    text-align: left;
    background: linear-gradient(0deg, rgba(57,4,25,.88), rgba(57,4,25,.1) 60%, transparent);
    opacity: 0;
    transition: opacity .35s;
}

.gallery-overlay strong { font-size: 15px; transform: translateY(10px); transition: transform .45s var(--ease); }
.gallery-overlay small { color: rgba(255,255,255,.8); font-size: 12px; transform: translateY(10px); transition: transform .45s var(--ease) .05s; }

.gallery-item:hover img { transform: scale(1.09); }
.gallery-item:hover .gallery-overlay,
.gallery-item:focus-visible .gallery-overlay { opacity: 1; }
.gallery-item:hover .gallery-overlay strong,
.gallery-item:hover .gallery-overlay small,
.gallery-item:focus-visible .gallery-overlay strong,
.gallery-item:focus-visible .gallery-overlay small { transform: none; }

/* ---------- KOTAK SARAN (BURGUNDY) ---------- */

.suggestion-layout {
    display: grid;
    grid-template-columns: minmax(0, 720px);
    justify-content: center;
    gap: 28px;
}

.suggestion-layout.has-answers { grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); }

.suggestion-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 34px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 24px;
    color: var(--text-dark);
    background: white;
    box-shadow: 0 22px 50px rgba(20, 0, 9, 0.25);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.form-field { display: flex; flex-direction: column; gap: 8px; min-width: 0; }

.form-field label,
.field-label {
    color: var(--text-dark);
    font-size: 13px;
    font-weight: 700;
}

.form-field input,
.form-field textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #e9cbd9;
    border-radius: 11px;
    outline: none;
    color: var(--text-dark);
    background: #fffafd;
    font-size: 14px;
    transition: border-color .25s, box-shadow .25s;
}

.form-field textarea { min-height: 130px; resize: vertical; line-height: 1.6; }

.form-field input::placeholder,
.form-field textarea::placeholder { color: #b59aa9; }

.form-field input:focus,
.form-field textarea:focus {
    border-color: var(--burgundy-light);
    background: white;
    box-shadow: 0 0 0 4px rgba(167,44,91,.12);
}

.category-chips { display: flex; flex-wrap: wrap; gap: 8px; }

.category-chips button {
    padding: 9px 18px;
    border: 1px solid #e9cbd9;
    border-radius: 999px;
    color: var(--burgundy);
    background: white;
    font-size: 13px;
    font-weight: 600;
    transition: color .25s, background .25s, border-color .25s, transform .3s var(--ease);
}

.category-chips button:hover { transform: translateY(-2px); border-color: var(--burgundy-light); }

.category-chips button.active {
    border-color: transparent;
    color: white;
    background: var(--burgundy);
}

.field-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.form-error {
    color: #b3173f;
    font-size: 12px;
    line-height: 1.5;
    animation: shake .4s ease;
}

.char-count {
    margin-left: auto;
    color: #a88b9b;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    transition: color .3s;
}

.char-count.ready { color: #6b1b1b; }

.form-submit { align-self: flex-start; min-width: 170px; }

.spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255,255,255,.35);
    border-top-color: white;
    border-radius: 50%;
    animation: spin .7s linear infinite;
}

.answers {
    display: flex;
    flex-direction: column;
    padding: 30px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 24px;
    color: var(--text-dark);
    background: white;
    box-shadow: 0 22px 50px rgba(20, 0, 9, 0.25);
}

.answers h3 { margin: 0 0 20px; font-size: 20px; letter-spacing: -.02em; }

.answer-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.answer-item {
    padding: 18px;
    border: 1px solid #f0dfe7;
    border-radius: 16px;
    background: #fffafd;
    transition: border-color .3s, transform .3s var(--ease);
}

.answer-item:hover { border-color: #dcaec3; transform: translateY(-2px); }

.answer-category {
    padding: 3px 11px;
    border-radius: 999px;
    color: var(--burgundy);
    background: #f9e8ef;
    font-size: 12px;
    font-weight: 700;
}

.answer-message {
    margin: 12px 0 0;
    color: var(--text-dark);
    font-size: 14px;
    line-height: 1.7;
}

.answer-reply {
    margin-top: 12px;
    padding: 12px 14px;
    border-left: 3px solid var(--burgundy);
    border-radius: 0 10px 10px 0;
    background: #f9edf2;
}

.answer-reply strong { color: var(--burgundy); font-size: 12px; }

.answer-reply p {
    margin: 4px 0 0;
    color: #6d4a5d;
    font-size: 14px;
    line-height: 1.65;
}

.answer-item small {
    display: block;
    margin-top: 12px;
    color: var(--muted);
    font-size: 12px;
}

.answers-toggle {
    align-self: flex-start;
    margin-top: 18px;
    padding: 10px 20px;
    border: 1px solid #e3bfd0;
    border-radius: 10px;
    color: var(--burgundy);
    background: white;
    font-size: 13px;
    font-weight: 700;
    transition: color .25s, background .25s;
}

.answers-toggle:hover { color: white; background: var(--burgundy); }

.answer-enter-active,
.answer-leave-active { transition: opacity .4s ease, translate .45s var(--ease); }
.answer-enter-from,
.answer-leave-to { opacity: 0; translate: 0 14px; }

/* ---------- FOOTER (PUTIH PENUTUP) ---------- */

.main-footer {
    position: relative;
    padding: 90px 6% 0;
    overflow: hidden;
    color: var(--text-dark);
    background: linear-gradient(180deg, #ffffff 0%, #fdf4f8 100%);
    border-top: 1px solid #f0dde6;
}

.footer-glow-line {
    position: absolute;
    inset: 0 0 auto;
    height: 2px;
    overflow: hidden;
    background: linear-gradient(90deg, transparent, rgba(121,13,53,.35), transparent);
}

.footer-glow-line::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 30%;
    background: linear-gradient(90deg, transparent, var(--burgundy-light), transparent);
    animation: lineSweep 5s ease-in-out infinite;
}

.footer-container { max-width: 1200px; margin: auto; }

.footer-top {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 44px;
    padding-bottom: 64px;
    text-align: center;
}

.footer-brand {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.footer-logos {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
}

.footer-logos img {
    width: 64px;
    height: 64px;
    object-fit: contain;
    transition: transform .5s var(--ease);
}

.footer-logos img:hover { transform: translateY(-4px) rotate(-4deg) scale(1.06); }

.footer-brand h2 {
    margin: 22px 0 12px;
    color: var(--burgundy);
    font-size: 28px;
    font-weight: 900;
    letter-spacing: .12em;
}

.footer-brand p {
    max-width: 44ch;
    margin: 0;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.75;
}

.footer-social {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
    padding-top: 40px;
    border-top: 1px solid #eed6e2;
}

.footer-social h3 {
    margin: 0 0 20px;
    color: var(--burgundy);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .18em;
    text-transform: uppercase;
}

.social-list {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 12px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.social-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-width: 170px;
    min-height: 48px;
    padding: 12px 24px;
    border: 1px solid #e3bfd0;
    border-radius: 999px;
    color: var(--burgundy);
    background: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    transition: color .25s, background .25s, border-color .25s, transform .35s var(--ease), box-shadow .3s;
}

.social-link:hover {
    border-color: transparent;
    color: white;
    background: var(--burgundy);
    box-shadow: 0 14px 32px rgba(75, 6, 30, 0.2);
    transform: translateY(-3px);
}

.social-link:focus-visible,
.footer-bottom button:focus-visible { outline-color: var(--pink); }

.footer-wordmark {
    margin: 0 0 -.14em;
    overflow: hidden;
    background: linear-gradient(180deg, rgba(121,13,53,.14) 0%, rgba(167,44,91,.04) 65%, transparent 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    font-size: clamp(56px, 16.5vw, 230px);
    font-weight: 900;
    line-height: .85;
    letter-spacing: -.045em;
    text-align: center;
    white-space: nowrap;
    user-select: none;
    pointer-events: none;
    translate: 0 60px;
    transition: opacity 1.2s ease, translate 1.2s var(--ease);
}

.footer-wordmark.is-visible { translate: 0 0; }

.footer-bottom {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 22px 0 26px;
    border-top: 1px solid #eed6e2;
    color: var(--muted);
    font-size: 13px;
}

.footer-bottom button {
    padding: 8px 16px;
    border: 1px solid #e3bfd0;
    border-radius: 999px;
    color: var(--burgundy);
    background: white;
    font-size: 12px;
    font-weight: 700;
    transition: color .25s, background .25s, border-color .25s, transform .3s var(--ease);
}

.footer-bottom button:hover {
    border-color: transparent;
    color: white;
    background: var(--burgundy);
    transform: translateY(-2px);
}

/* ---------- LIGHTBOX ---------- */

.gallery-lightbox {
    position: fixed;
    inset: 0;
    z-index: 140;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 25px;
    padding: 30px;
    color: white;
    background: rgba(20,0,9,.94);
    backdrop-filter: blur(15px);
}

.lightbox-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    max-width: 85%;
    max-height: 90%;
}

.lightbox-content img {
    max-width: 100%;
    max-height: 72vh;
    border-radius: 12px;
    object-fit: contain;
}

.lightbox-caption {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    text-align: center;
}

.lightbox-caption strong { font-size: 15px; }
.lightbox-caption small { color: rgba(255,255,255,.72); font-size: 13px; }
.lightbox-caption span { color: var(--pink-soft); font-size: 12px; font-variant-numeric: tabular-nums; }

.lightbox-close,
.lightbox-arrow {
    display: grid;
    place-items: center;
    width: 45px;
    height: 45px;
    flex-shrink: 0;
    border: 1px solid rgba(255,255,255,.25);
    border-radius: 50%;
    color: white;
    background: rgba(255,255,255,.1);
    font-size: 30px;
    line-height: 1;
    transition: background .25s, transform .3s var(--ease);
}

.lightbox-close { position: absolute; top: 25px; right: 25px; }

.lightbox-close:hover,
.lightbox-arrow:hover { background: var(--burgundy); }

.lightbox-arrow:hover { transform: scale(1.1); }
.lightbox-close:hover { transform: rotate(90deg); }

.lightbox-enter-active,
.lightbox-leave-active { transition: opacity .3s; }
.lightbox-enter-from,
.lightbox-leave-to { opacity: 0; }

.lightbox-image-enter-active,
.lightbox-image-leave-active { transition: opacity .25s ease, transform .35s var(--ease); }
.lightbox-image-enter-from { opacity: 0; transform: scale(.96) translateY(10px); }
.lightbox-image-leave-to { opacity: 0; transform: scale(.98); }

/* ---------- ANIMASI ---------- */

@keyframes lineSweep {
    from { transform: translateX(-100%); }
    to { transform: translateX(450%); }
}

@keyframes heroReveal {
    from { opacity: 0; transform: translateY(25px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes lineGrow {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
}

@keyframes scrollCue {
    0% { transform: translateY(-100%); }
    60%, 100% { transform: translateY(200%); }
}

@keyframes menuItem {
    from { opacity: 0; transform: translateX(-12px); }
    to { opacity: 1; transform: translateX(0); }
}

@keyframes badgeFloat {
    0%, 100% { translate: 0 0; }
    50% { translate: 0 -6px; }
}

@keyframes badgeOrbitSpin {
    to { transform: rotate(360deg); }
}

@keyframes campusZoom {
    from { transform: scale(1.03); }
    to { transform: scale(1.1); }
}

@keyframes shapeDrift {
    from { translate: 0 0; }
    to { translate: 18px 0; }
}

@keyframes spin { to { transform: rotate(360deg); } }

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px); }
    75% { transform: translateX(4px); }
}

/* ---------- RESPONSIVE ---------- */

@media (max-width: 1000px) {
    .nav-links { display: none; }
    .menu-toggle { display: flex; }
    .mobile-menu { display: flex; }
    .suggestion-layout.has-answers { grid-template-columns: minmax(0, 720px); }
    .gallery-grid { grid-template-columns: repeat(3, 1fr); }
}

@media (max-width: 900px) {
    .member-card-featured { order: -1; flex-basis: 100%; }
    .about-grid { gap: 36px; }
    .member-card { flex-basis: calc(50% - 10px); }
    .information-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 650px) {
    .section { padding: 80px 6%; }
    .landing-header { padding: 24px 6%; }

    .brand-logos img { width: 36px; height: 36px; }
    .brand-logos img:last-child { width: 43px; height: 43px; }
    .brand-text h3 { font-size: 16px; }
    .brand-text p { display: none; }
    .header-action { padding: 10px 16px; font-size: 12px; }

    .hero-content { padding: 45px 6% 55px; }
    .hero-eyebrow { gap: 10px; margin-bottom: 18px; font-size: 11px; letter-spacing: .16em; }
    .eyebrow-line { flex-basis: 32px; }
    .hero-wipe-title {
        font-size: clamp(46px, 14vw, 84px);
        letter-spacing: -0.045em;
    }
    .hero-copy h2 { font-size: clamp(18px, 5vw, 26px); }
    .hero-actions .btn { flex: 1 1 100%; }
    .landing-footer { padding: 16px 6%; }

    .floating-navbar {
        top: 10px;
        width: 94%;
        min-height: 58px;
        padding: 7px 10px 7px 14px;
        border-radius: 15px;
    }

    .floating-brand { gap: 6px; }
    .floating-brand img { width: 28px; height: 28px; }
    .floating-brand span { margin-left: 2px; font-size: 14px; letter-spacing: 1.2px; }
    .floating-login { min-height: 38px; padding: 8px 14px; font-size: 12px; }
    .menu-toggle { width: 38px; height: 38px; }

    .about-grid,
    .information-grid,
    .form-row { grid-template-columns: 1fr; }

    .about-grid { text-align: center; gap: 28px; }
    .about-logo-badge {
        width: 116px;
        height: 116px;
        padding: 14px;
        border-radius: 26px;
    }

    .stats { grid-template-columns: repeat(2, 1fr); }
    .stat:nth-child(2) { border-right: 0; }
    .stat:nth-child(-n + 2) { border-bottom: 1px solid #f2e2ea; }

    .gallery-grid { grid-template-columns: 1fr 1fr; grid-auto-rows: 170px; gap: 10px; }
    .gallery-item:nth-child(7n + 5) { grid-column: span 1; }

    .event-feature { padding: 28px 20px; }
    .countdown { width: 100%; gap: 8px; }
    .countdown div { flex: 1; min-width: 0; padding: 12px 4px; }
    .countdown strong { font-size: 22px; }

    .event-card { align-items: flex-start; flex-wrap: wrap; gap: 14px; }
    .event-card:hover { transform: none; }

    .suggestion-layout,
    .suggestion-layout.has-answers { grid-template-columns: minmax(0, 1fr); gap: 20px; }
    .suggestion-form,
    .answers { padding: 24px 18px; border-radius: 20px; }
    .form-row { grid-template-columns: 1fr; gap: 14px; }
    .category-chips { flex-wrap: wrap; gap: 8px; }
    .form-submit { width: 100%; justify-content: center; }

    .main-footer { padding-top: 70px; }
    .footer-top { gap: 36px; padding-bottom: 44px; }
    .footer-logos img { width: 54px; height: 54px; }
    .footer-social { padding-top: 32px; }
    .social-list { width: 100%; flex-direction: column; }
    .social-link { width: 100%; }
    .footer-bottom { align-items: center; flex-direction: column; gap: 14px; text-align: center; }

    .gallery-lightbox { gap: 10px; padding: 15px; }
    .lightbox-arrow { width: 36px; height: 36px; font-size: 24px; }
}

@media (max-width: 420px) {
    .member-card { flex-basis: 100%; }
    .gallery-item { grid-column: span 1 !important; grid-row: span 1 !important; }
    .floating-brand span { font-size: 13px; }
    .countdown strong { font-size: 19px; }
}

@media (hover: none) {
    .hero-spotlight { display: none; }

    .member-card:active,
    .person-card:active {
        transform: scale(.97);
        border-color: var(--burgundy-light);
    }
}

/* ---------- AKSESIBILITAS ---------- */

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        scroll-behavior: auto !important;
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .01ms !important;
        transition-delay: 0ms !important;
    }

    .hero-spotlight { display: none; }

    .reveal {
        opacity: 1;
        translate: 0 0;
    }

    .wipe-highlight {
        clip-path: inset(0 0% 0 0 round 0.08em);
    }

    .hero-letter {
        clip-path: inset(0 0 0% 0);
        transform: none;
    }

    .section-heading h2::after { width: 64px; }
}
</style>