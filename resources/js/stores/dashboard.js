import {
    Chart,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Legend,
    LinearScale,
    PieController,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Legend,
    LinearScale,
    PieController,
    Tooltip
);

const PALETTE = [
    '#4f46e5', '#059669', '#0ea5e9', '#f59e0b', '#8b5cf6',
    '#e11d48', '#64748b', '#14b8a6', '#d97706', '#6366f1',
];

const compact = new Intl.NumberFormat('en-NG', { notation: 'compact', maximumFractionDigits: 1 });
const exactMoney = new Intl.NumberFormat('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const exactQty = new Intl.NumberFormat('en-NG', { minimumFractionDigits: 0, maximumFractionDigits: 3 });

const formatters = {
    currency: {
        tooltip: (v) => `₦${exactMoney.format(v)}`,
        axis: (v) => `₦${compact.format(v)}`,
    },
    quantity: {
        tooltip: (v) => exactQty.format(v),
        axis: (v) => exactQty.format(v),
    },
};

function readJson(raw, fallback) {
    try {
        return JSON.parse(raw || '');
    } catch (error) {
        console.error('Unable to read store dashboard chart data.', error);
        return fallback;
    }
}

// Original revenue / collections bar charts (unchanged behaviour).
function drawLegacy(canvas, kind) {
    const points = readJson(canvas.dataset.chartData, []);

    if (!Array.isArray(points) || points.length === 0) {
        return;
    }

    const isRevenue = kind === 'revenue';

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: points.map((p) => p.label),
            datasets: [{
                label: isRevenue ? 'Sales revenue' : 'Payments collected',
                data: points.map((p) => Number(p.value)),
                backgroundColor: isRevenue ? '#334155' : '#4f46e5',
                hoverBackgroundColor: isRevenue ? '#1e293b' : '#4338ca',
                borderRadius: 6,
                borderSkipped: false,
                maxBarThickness: 44,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => formatters.currency.tooltip(ctx.parsed.y),
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { display: false, color: 'rgba(148, 163, 184, 0.18)' },
                    ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 },
                },
                y: {
                    beginAtZero: true,
                    grid: { display: false },
                    ticks: { maxRotation: 0, maxTicksLimit: 8, callback: (v) => formatters.currency.axis(v) },
                },
            },
        },
    });
}

/*
 * Generic chart. Config shape (data-chart-config):
 * {
 *   type: 'bar' | 'pie' | 'doughnut',
 *   horizontal: bool, stacked: bool,
 *   format: 'currency' | 'quantity',
 *   labels: [string],
 *   datasets: [{ label: string, data: [number], color?: string, colors?: [string] }]
 * }
 */
function drawGeneric(canvas) {
    const cfg = readJson(canvas.dataset.chartConfig, null);

    if (
        !cfg
        || !Array.isArray(cfg.labels) || cfg.labels.length === 0
        || !Array.isArray(cfg.datasets) || cfg.datasets.length === 0
    ) {
        return;
    }

    const fmt = formatters[cfg.format] || formatters.currency;
    const isArc = cfg.type === 'pie' || cfg.type === 'doughnut';
    const datasets = cfg.datasets.map((d) => ({ ...d, data: (d.data || []).map(Number) }));

    if (isArc) {
        const total = datasets[0].data.reduce((sum, v) => sum + v, 0);

        if (total <= 0) {
            return;
        }

        new Chart(canvas, {
            type: cfg.type,
            data: {
                labels: cfg.labels,
                datasets: [{
                    data: datasets[0].data,
                    backgroundColor: datasets[0].colors
                        || cfg.labels.map((_, i) => PALETTE[i % PALETTE.length]),
                    borderColor: '#ffffff',
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: cfg.type === 'doughnut' ? '58%' : 0,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const pct = ((ctx.parsed / total) * 100).toFixed(1);

                                return `${ctx.label}: ${fmt.tooltip(ctx.parsed)} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });

        return;
    }

    const horizontal = Boolean(cfg.horizontal);
    const stacked = Boolean(cfg.stacked);
    const valueAxis = horizontal ? 'x' : 'y';
    const categoryAxis = horizontal ? 'y' : 'x';

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: cfg.labels,
            datasets: datasets.map((d, i) => ({
                label: d.label,
                data: d.data,
                backgroundColor: d.color || PALETTE[i % PALETTE.length],
                borderRadius: 4,
                borderSkipped: false,
                maxBarThickness: horizontal ? 22 : 40,
            })),
        },
        options: {
            indexAxis: horizontal ? 'y' : 'x',
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: datasets.length > 1,
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 12 },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${fmt.tooltip(ctx.parsed[valueAxis])}`,
                    },
                },
            },
            scales: {
                [categoryAxis]: {
                    stacked,
                    grid: { display: false },
                    ticks: { maxRotation: 0, autoSkip: !horizontal, maxTicksLimit: horizontal ? 20 : 8 },
                },
                [valueAxis]: {
                    stacked,
                    beginAtZero: true,
                    grid: { color: 'rgba(148, 163, 184, 0.18)' },
                    ticks: { maxTicksLimit: 6, callback: (v) => fmt.axis(v) },
                },
            },
        },
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-store-chart]').forEach((canvas) => {
        const kind = canvas.dataset.storeChart;

        if (kind === 'generic') {
            drawGeneric(canvas);
        } else if (kind === 'revenue' || kind === 'collections') {
            drawLegacy(canvas, kind);
        }
    });
});
