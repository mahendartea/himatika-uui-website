<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const visible = ref(false);
const message = ref('');
const type = ref('success');
let timer = null;

const triggerToast = (msg, toastType) => {
    if (!msg) return;
    message.value = msg;
    type.value = toastType;
    visible.value = true;

    clearTimeout(timer);
    timer = setTimeout(() => {
        visible.value = false;
    }, 4000);
};

watch(
    () => page.props.flash?.success,
    (val) => {
        if (val) triggerToast(val, 'success');
    },
    { immediate: true }
);

watch(
    () => page.props.flash?.error,
    (val) => {
        if (val) triggerToast(val, 'error');
    },
    { immediate: true }
);
</script>

<template>
    <Transition
        enter-active-class="transition ease-out duration-300"
        enter-from-class="transform opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4"
        enter-to-class="transform opacity-100 translate-y-0 sm:translate-x-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="transform opacity-100"
        leave-to-class="transform opacity-0"
    >
        <div
            v-if="visible"
            class="fixed top-5 right-5 z-50 flex items-center gap-3 max-w-sm w-full px-4 py-3.5 rounded-xl shadow-xl border backdrop-blur-md"
            :class="
                type === 'success'
                    ? 'bg-emerald-950/95 border-emerald-500/40 text-emerald-100'
                    : 'bg-rose-950/95 border-rose-500/40 text-rose-100'
            "
        >
            <div
                class="flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center font-bold text-sm"
                :class="
                    type === 'success'
                        ? 'bg-emerald-500/20 text-emerald-400'
                        : 'bg-rose-500/20 text-rose-400'
                "
            >
                {{ type === 'success' ? '✓' : '!' }}
            </div>

            <div class="flex-1 text-xs sm:text-sm font-medium leading-snug">
                {{ message }}
            </div>

            <button
                @click="visible = false"
                class="text-slate-400 hover:text-white text-xs font-bold px-1.5 py-0.5 rounded"
            >
                ✕
            </button>
        </div>
    </Transition>
</template>