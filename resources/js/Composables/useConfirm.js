import { reactive } from 'vue';

export const confirmState = reactive({
    open: false,
    title: 'Konfirmasi Tindakan',
    message: 'Apakah Anda yakin ingin melanjutkan?',
    confirmText: 'Ya, Hapus',
    cancelText: 'Batal',
    variant: 'danger', // 'danger' | 'primary'
    resolve: null,
});

export function useConfirm() {
    const confirmDialog = (options = {}) => {
        const opts = typeof options === 'string' ? { message: options } : options;

        confirmState.title = opts.title || 'Konfirmasi Hapus Data';
        confirmState.message = opts.message || 'Data yang dihapus tidak dapat dikembalikan.';
        confirmState.confirmText = opts.confirmText || 'Ya, Lanjutkan';
        confirmState.cancelText = opts.cancelText || 'Batal';
        confirmState.variant = opts.variant || 'danger';
        confirmState.open = true;

        return new Promise((resolve) => {
            confirmState.resolve = resolve;
        });
    };

    const handleConfirm = () => {
        confirmState.open = false;
        confirmState.resolve?.(true);
    };

    const handleCancel = () => {
        confirmState.open = false;
        confirmState.resolve?.(false);
    };

    return { confirmDialog, handleConfirm, handleCancel };
}