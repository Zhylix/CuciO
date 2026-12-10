import Alpine from 'alpinejs';

window.Alpine = Alpine;
window.loadChart = () => import('chart.js/auto').then((module) => {
    window.Chart = module.default;
    return module.default;
});

window.formatRupiah = function (value) {
    if (value === null || value === undefined || value === '') return '';
    const num = Math.round(Number(value));
    if (Number.isNaN(num)) return '';
    const prefix = num < 0 ? '-Rp ' : 'Rp ';
    return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(num));
};

window.parseRupiah = function (value) {
    if (value === null || value === undefined || value === '') return '';
    const digits = String(value).replace(/\D/g, '');
    return digits ? Number(digits) : '';
};

Alpine.data('rupiahInput', (initialValue = '') => ({
    raw: initialValue !== null && initialValue !== undefined && initialValue !== ''
        ? String(Math.round(Number(initialValue) || 0))
        : '',
    display: '',
    init() {
        this.display = this.raw !== '' ? window.formatRupiah(this.raw) : '';
    },
    onInput(e) {
        const digits = e.target.value.replace(/\D/g, '');
        this.raw = digits;
        this.display = digits ? window.formatRupiah(digits) : '';
    },
}));

Alpine.start();
