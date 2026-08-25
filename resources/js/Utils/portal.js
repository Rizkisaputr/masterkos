export const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
}).format(Number(value || 0));

export const formatDate = (value) => {
    if (!value) return '-';
    const date = new Date(String(value).length === 10 ? `${value}T00:00:00` : value);
    return Number.isNaN(date.getTime()) ? '-' : new Intl.DateTimeFormat('id-ID', {
        day: 'numeric', month: 'long', year: 'numeric',
    }).format(date);
};

export const dueLabel = (value) => {
    if (!value) return 'Jadwal belum diatur';
    const due = new Date(`${String(value).slice(0, 10)}T00:00:00`);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const days = Math.round((due - today) / 86400000);
    if (days === 0) return 'Hari ini';
    if (days > 0) return `${days} hari lagi`;
    return `Terlambat ${Math.abs(days)} hari`;
};

export const cycleLabel = (cycle, interval) => ({
    monthly: 'Bulanan', quarterly: '3 Bulanan', semiannual: '6 Bulanan', annual: 'Tahunan',
    weekly: 'Mingguan', daily: 'Harian',
}[cycle] || (interval ? `Setiap ${interval} bulan` : cycle || '-'));
