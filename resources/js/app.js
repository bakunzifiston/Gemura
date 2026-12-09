import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import Chart from 'chart.js/auto';

Alpine.plugin(focus);
window.Alpine = Alpine;
window.Chart = Chart;

// Charts: <canvas data-chart='{"type":"line","data":{...},"options":{...}}'>
// House style is applied here once, so every chart (dashboards, reports, record pages) looks the same.
const INK = '#475569';
const GRID = '#e2e8f0';
Chart.defaults.font.family = getComputedStyle(document.documentElement).getPropertyValue('--font-sans') || 'system-ui, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.color = INK;

function mergeDeep(base, extra) {
    const out = { ...base };
    Object.keys(extra || {}).forEach((key) => {
        out[key] = extra[key] && typeof extra[key] === 'object' && !Array.isArray(extra[key]) ? mergeDeep(base[key] || {}, extra[key]) : extra[key];
    });
    return out;
}

function chartOptions(type) {
    const common = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } },
            tooltip: { backgroundColor: '#052f6b', padding: 10, cornerRadius: 8, titleFont: { weight: '600' }, boxPadding: 4 },
        },
    };

    if (type === 'doughnut' || type === 'pie') {
        return mergeDeep(common, { cutout: '65%', interaction: { mode: 'nearest', intersect: true } });
    }

    return mergeDeep(common, {
        scales: {
            x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
            y: { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { maxTicksLimit: 5 } },
        },
        elements: { line: { tension: 0.3, borderWidth: 2, fill: true }, point: { radius: 0, hoverRadius: 4 }, bar: { borderRadius: 6, maxBarThickness: 36 } },
        plugins: { legend: { display: undefined } },
    });
}

function initCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        if (canvas.dataset.ready) return;
        canvas.dataset.ready = '1';
        const config = JSON.parse(canvas.dataset.chart);
        config.options = mergeDeep(chartOptions(config.type), config.options || {});
        // A single data set needs no legend; the card title already names it.
        if ((config.data.datasets || []).length === 1 && config.type !== 'doughnut' && config.type !== 'pie') {
            config.options.plugins.legend = { display: false };
        }
        new Chart(canvas, config);
    });
}

// Dependent selects: options carry data-parent; the select lists only those of the chosen parent.
function initDependentSelects() {
    document.querySelectorAll('select[data-depends-on]').forEach((select) => {
        const parent = document.getElementById(select.dataset.dependsOn);
        if (!parent) return;
        const apply = () => {
            Array.from(select.options).forEach((option) => {
                if (!option.dataset.parent) return;
                const visible = !parent.value || option.dataset.parent === parent.value;
                option.hidden = !visible;
                option.disabled = !visible;
                if (!visible && option.selected) select.value = '';
            });
        };
        parent.addEventListener('change', apply);
        apply();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCharts();
    initDependentSelects();
});

// Journal form: the rows are rendered by the server (it works without JavaScript); this adds live
// totals (integer cents, so 0.1 + 0.2 never drifts) and reveals extra rows.
Alpine.data('journal', (shown) => ({
    shown,
    debits: 0,
    credits: 0,
    init() { this.recalc(); },
    sum(side) {
        return Array.from(this.$root.querySelectorAll(`input[data-side="${side}"]`))
            .reduce((total, input) => total + (Math.round(parseFloat(input.value || '0') * 100) || 0), 0);
    },
    recalc() { this.debits = this.sum('debit'); this.credits = this.sum('credit'); },
    get balanced() { return this.debits === this.credits && this.debits > 0; },
    fmt(cents) { return (cents / 100).toFixed(2); },
}));

// Sale form: the unit price and the total price follow each other (the server stays the authority).
Alpine.data('saleTotals', () => ({
    sync(event) {
        const quantity = document.getElementById('field-quantity');
        const unit = document.getElementById('field-unit_price');
        const total = document.getElementById('field-total_price');
        const q = parseFloat(quantity.value);
        const round = (n) => (Math.round((n + Number.EPSILON) * 100) / 100).toFixed(2);

        if (event.target === total) {
            if (q > 0 && total.value !== '') { unit.value = round(parseFloat(total.value) / q); }
        } else if (event.target === quantity || event.target === unit) {
            const u = parseFloat(unit.value);
            total.value = q > 0 && !Number.isNaN(u) ? round(q * u) : '';
        }
    },
}));

Alpine.data('locationCascade', (url, initial) => ({
    levels: ['provinceId', 'districtId', 'sectorId', 'cellId', 'villageId'],
    options: { provinceId: [], districtId: [], sectorId: [], cellId: [], villageId: [] },
    selected: { provinceId: '', districtId: '', sectorId: '', cellId: '', villageId: '', ...initial },
    async init() {
        await this.load(0, null);
        for (let i = 1; i < this.levels.length; i++) {
            const parent = this.selected[this.levels[i - 1]];
            if (!parent) break;
            await this.load(i, parent);
        }
    },
    async load(index, parent) {
        const response = await fetch(url + (parent ? '?parent=' + encodeURIComponent(parent) : ''), { headers: { Accept: 'application/json' } });
        this.options[this.levels[index]] = response.ok ? await response.json() : [];
    },
    async changed(index) {
        for (let j = index + 1; j < this.levels.length; j++) {
            this.selected[this.levels[j]] = '';
            this.options[this.levels[j]] = [];
        }
        const value = this.selected[this.levels[index]];
        if (value && index < this.levels.length - 1) await this.load(index + 1, value);
    },
}));

Alpine.start();
