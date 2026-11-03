const initializeReportCharts = async () => {
    const dataElement = document.querySelector('[data-report-chart-data]');

    if (!dataElement) {
        return;
    }

    let chartData;

    try {
        chartData = JSON.parse(dataElement.textContent || '{}');
    } catch (error) {
        console.error('Unable to parse report chart data.', error);
        return;
    }

    try {
        const { default: Chart } = await import('chart.js/auto');

        document.querySelectorAll('canvas[data-report-chart]').forEach((canvas) => {
            const key = canvas.dataset.reportChart;
            const config = chartData[key];

            if (!config || !Array.isArray(config.labels) || !Array.isArray(config.datasets)) {
                console.error(`Missing or invalid chart configuration: ${key}`);
                return;
            }

            const isDoughnut = config.type === 'doughnut';
            const hasMultipleDatasets = config.datasets.length > 1;

            new Chart(canvas, {
                type: config.type || 'bar',
                data: {
                    labels: config.labels,
                    datasets: config.datasets,
                },
                options: {
                    indexAxis: config.indexAxis || 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'nearest',
                    },
                    plugins: {
                        legend: {
                            display: isDoughnut || hasMultipleDatasets,
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 9,
                                padding: 18,
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label(context) {
                                    const rawValue = isDoughnut
                                        ? context.parsed
                                        : (context.parsed.x ?? context.parsed.y);
                                    const value = Number(rawValue ?? 0);
                                    const label = context.dataset.label || 'Value';

                                    if (config.unit === 'percent') {
                                        return ` ${label}: ${value.toFixed(2)}%`;
                                    }

                                    if (config.unit === 'hours') {
                                        return ` ${label}: ${value.toFixed(2)} hours`;
                                    }

                                    return ` ${label}: ${value} tasks`;
                                },
                            },
                        },
                    },
                    ...(isDoughnut ? {} : {
                        scales: {
                            x: {
                                beginAtZero: true,
                                ...(Number.isFinite(config.max) ? { max: config.max } : {}),
                                ticks: {
                                    color: '#6B7280',
                                    precision: config.unit === 'percent' ? 1 : 0,
                                },
                                title: {
                                    display: Boolean(config.axisLabel),
                                    text: config.axisLabel || '',
                                    color: '#6B7280',
                                },
                                grid: {
                                    color: '#E5E7EB',
                                },
                            },
                            y: {
                                ticks: {
                                    color: '#374151',
                                    autoSkip: false,
                                },
                                grid: {
                                    display: false,
                                },
                            },
                        },
                    }),
                },
            });
        });
    } catch (error) {
        console.error('Unable to initialize report charts.', error);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeReportCharts, { once: true });
} else {
    initializeReportCharts();
}
