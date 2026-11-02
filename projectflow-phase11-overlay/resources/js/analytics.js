import Chart from 'chart.js/auto';

const palette = [
    '#4f46e5',
    '#0d9488',
    '#f59e0b',
    '#f97316',
    '#dc2626',
    '#64748b',
    '#7c3aed',
    '#0891b2',
];

function decodeChartData(value) {
    const binary = window.atob(value);
    const bytes = Uint8Array.from(binary, (character) => character.charCodeAt(0));
    return JSON.parse(new TextDecoder().decode(bytes));
}

function renderAnalyticsCharts() {
    document.querySelectorAll('canvas[data-analytics-chart]').forEach((canvas) => {
        if (canvas.dataset.initialized === 'true') {
            return;
        }

        try {
            const config = decodeChartData(canvas.dataset.analyticsChart);
            const isDoughnut = config.type === 'doughnut';
            const dataset = {
                label: config.title,
                data: config.values,
                backgroundColor: config.values.map((_, index) => palette[index % palette.length]),
                borderColor: '#ffffff',
                borderWidth: isDoughnut ? 2 : 0,
                borderRadius: isDoughnut ? 0 : 5,
            };

            new Chart(canvas.getContext('2d'), {
                type: config.type || 'bar',
                data: {
                    labels: config.labels || [],
                    datasets: [dataset],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: config.indexAxis || 'x',
                    plugins: {
                        legend: { display: isDoughnut, position: 'bottom' },
                        tooltip: { enabled: true },
                    },
                    scales: isDoughnut ? {} : {
                        x: { beginAtZero: true, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 } },
                    },
                },
            });

            canvas.dataset.initialized = 'true';
        } catch (error) {
            console.error('Unable to render analytics chart.', error);
        }
    });
}

document.addEventListener('DOMContentLoaded', renderAnalyticsCharts);
