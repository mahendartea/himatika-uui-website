/**
 * Format tanggal database (ISO) ke format Indonesia: "21 Nov 2026"
 * @param {string} dateString
 * @param {boolean} withTime - set true kalau mau nampilin jam (misal jadwal rapat)
 */
export function formatTanggal(dateString, withTime = false) {
    if (!dateString) return '-';

    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;

    const options = {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    };

    if (withTime) {
        options.hour = '2-digit';
        options.minute = '2-digit';
    }

    return new Intl.DateTimeFormat('id-ID', options).format(date);
}

/**
 * Format angka ke Rupiah: 150000 -> "Rp 150.000"
 */
export function formatRupiah(amount) {
    const number = Number(amount) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(number);
}

/**
 * Helper untuk input form: ngubah ketikan "150000" jadi tampilan "150.000"
 * sekaligus balikin angka bersih buat disimpen ke form Inertia
 */
export function handleRupiahInput(rawValue) {
    const digitsOnly = String(rawValue).replace(/\D/g, '');
    const numericValue = digitsOnly ? parseInt(digitsOnly, 10) : 0;
    const formattedDisplay = digitsOnly
        ? new Intl.NumberFormat('id-ID').format(numericValue)
        : '';

    return {
        raw: numericValue,
        display: formattedDisplay,
    };
}