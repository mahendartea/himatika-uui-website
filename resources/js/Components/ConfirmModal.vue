<script setup>
import { onMounted, onUnmounted } from 'vue';
import { confirmState, useConfirm } from '@/Composables/useConfirm';

const { handleConfirm, handleCancel } = useConfirm();

const onKeydown = (e) => {
    if (!confirmState.open) return;
    if (e.key === 'Escape') handleCancel();
    if (e.key === 'Enter') handleConfirm();
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="confirmState.open"
                class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#1f050f]/60 p-4 backdrop-blur-xs"
                @click.self="handleCancel"
            >
                <div class="w-full max-w-md overflow-hidden rounded-[24px] border border-[#efdae4] bg-white shadow-2xl">
                    <div class="flex items-start gap-4 p-6">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl"
                            :class="
                                confirmState.variant === 'danger'
                                    ? 'bg-rose-100 text-rose-700'
                                    : 'bg-[#f9e8ef] text-[#790d35]'
                            "
                        >
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"
                                />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-extrabold text-[#321321]">
                                {{ confirmState.title }}
                            </h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#6b4f5e]">
                                {{ confirmState.message }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-[#f3e3eb] bg-[#fdf7fa] px-6 py-4">
                        <button
                            type="button"
                            @click="handleCancel"
                            class="rounded-xl border border-[#e5cbd8] bg-white px-4 py-2 text-xs font-bold text-[#6b4f5e] transition hover:bg-[#f9eef3]"
                        >
                            {{ confirmState.cancelText }}
                        </button>
                        <button
                            type="button"
                            @click="handleConfirm"
                            class="rounded-xl px-4 py-2 text-xs font-extrabold text-white shadow-sm transition"
                            :class="
                                confirmState.variant === 'danger'
                                    ? 'bg-rose-600 hover:bg-rose-700'
                                    : 'bg-[#790d35] hover:bg-[#5b0928]'
                            "
                        >
                            {{ confirmState.confirmText }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>