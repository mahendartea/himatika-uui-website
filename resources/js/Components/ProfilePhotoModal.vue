<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    open: Boolean,
    user: { type: Object, required: true },
});
const emit = defineEmits(['close']);

const form = useForm({ photo: null });
const input = ref(null);
const preview = ref(null);
const sizeError = ref('');

const initial = computed(() => (props.user?.name || '?').charAt(0).toUpperCase());
const shown = computed(() => preview.value || props.user?.photo_url || null);

const reset = () => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = null;
    sizeError.value = '';
    form.reset();
    form.clearErrors();
    if (input.value) input.value.value = '';
};

const pick = (e) => {
    const file = e.target.files?.[0];
    sizeError.value = '';
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        sizeError.value = 'Ukuran foto maksimal 2 MB.';
        e.target.value = '';
        return;
    }
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = URL.createObjectURL(file);

    const ext = file.name.split('.').pop()?.toLowerCase() || 'jpg';
    form.photo = new File([file], `profil_${Date.now()}.${ext}`, {
        type: file.type,
    });
};

const close = () => {
    reset();
    emit('close');
};

const save = () => {
    form.post(route('profile.photo.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: close,
    });
};

const removePhoto = () => {
    router.post(
        route('profile.photo.destroy'),
        { _method: 'delete' },
        {
            preserveScroll: true,
            onSuccess: close,
        }
    );
};

const onKey = (e) => e.key === 'Escape' && props.open && close();
watch(() => props.open, (v) => {
    if (v) window.addEventListener('keydown', onKey);
    else window.removeEventListener('keydown', onKey);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    if (preview.value) URL.revokeObjectURL(preview.value);
});
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[70] flex items-end justify-center sm:items-center">
            <div class="absolute inset-0 bg-black/50" @click="close"></div>

            <div class="relative w-full max-w-sm rounded-t-2xl bg-white p-6 shadow-2xl sm:rounded-2xl">
                <h2 class="text-lg font-bold text-slate-900">Foto profil</h2>
                <p class="mt-1 text-sm text-slate-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>

                <div class="mt-5 flex justify-center">
                    <button
                        type="button"
                        @click="input.click()"
                        class="group relative h-32 w-32 overflow-hidden rounded-full bg-gradient-to-br from-[#7a1b42] to-[#9b2a55] ring-4 ring-rose-100"
                        aria-label="Pilih foto"
                    >
                        <img v-if="shown" :src="shown" alt="Foto profil" class="h-full w-full object-cover" />
                        <span v-else class="flex h-full w-full items-center justify-center text-4xl font-bold text-white">{{ initial }}</span>
                        <span class="absolute inset-0 flex items-center justify-center bg-black/45 text-xs font-semibold text-white opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                            Ganti foto
                        </span>
                    </button>
                    <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="pick" />
                </div>

                <p v-if="sizeError || form.errors.photo" class="mt-3 text-center text-xs text-rose-600">
                    {{ sizeError || form.errors.photo }}
                </p>

                <div class="mt-6 flex flex-col gap-2">
                    <button
                        type="button"
                        @click="save"
                        :disabled="!form.photo || form.processing"
                        class="rounded-lg bg-[#7a1b42] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#5c1030] disabled:opacity-40"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan foto' }}
                    </button>
                    <button
                        v-if="user.photo_url && !form.photo"
                        type="button"
                        @click="removePhoto"
                        class="rounded-lg px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50"
                    >
                        Hapus foto
                    </button>
                    <button type="button" @click="close" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>