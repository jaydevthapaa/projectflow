
import './bootstrap';
import './report-charts';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Render the dashboard task status chart.
 * Chart.js is loaded only when the dashboard chart exists.
 */
const initializeTaskStatusChart = async () => {
    const canvas = document.querySelector('[data-task-status-chart]');

    if (!(canvas instanceof HTMLCanvasElement)) {
        return;
    }

    const container = canvas.closest('[data-task-status-chart-container]');
    const dataElement = container?.querySelector('[data-task-status-data]');

    if (!dataElement) {
        console.error('Task status chart data was not found.');
        return;
    }

    let statuses;

    try {
        statuses = JSON.parse(dataElement.textContent || '[]');
    } catch (error) {
        console.error('Unable to parse task status chart data.', error);
        return;
    }

    if (!Array.isArray(statuses)) {
        console.error('Invalid task status chart data.');
        return;
    }

    const labels = statuses.map(status => String(status.label ?? 'Unknown'));

    const counts = statuses.map(status => {
        const count = Number(status.count ?? 0);

        return Number.isFinite(count) ? Math.max(0, count) : 0;
    });

    const total = counts.reduce((sum, count) => sum + count, 0);

    const statusColors = {
        backlog: '#9CA3AF',
        assigned: '#6366F1',
        in_progress: '#0EA5E9',
        under_review: '#F59E0B',
        completed: '#10B981',
        changes_required: '#F43F5E',
    };

    const backgroundColors = statuses.map(
        status => statusColors[status.value] ?? '#64748B'
    );

    try {
        const { default: Chart } = await import('chart.js/auto');

        new Chart(canvas, {
            type: 'bar',

            data: {
                labels,

                datasets: [{
                    label: 'Tasks',
                    data: counts,
                    backgroundColor: backgroundColors,
                    borderRadius: 6,
                    borderSkipped: false,
                    maxBarThickness: 32,
                }],
            },

            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false,
                    },

                    tooltip: {
                        callbacks: {
                            label(context) {
                                const count = Number(context.parsed.x ?? 0);

                                const percentage = total > 0
                                    ? ((count / total) * 100).toFixed(1)
                                    : '0.0';

                                return ` ${count} tasks (${percentage}%)`;
                            },
                        },
                    },
                },

                scales: {
                    x: {
                        beginAtZero: true,
                        max: Math.max(1, ...counts) + 1,

                        ticks: {
                            precision: 0,
                            maxTicksLimit: 8,
                            color: '#6B7280',
                        },

                        title: {
                            display: true,
                            text: 'Number of tasks',
                            color: '#6B7280',
                        },

                        grid: {
                            color: '#E5E7EB',
                        },
                    },

                    y: {
                        ticks: {
                            color: '#374151',
                        },

                        grid: {
                            display: false,
                        },
                    },
                },
            },
        });
    } catch (error) {
        console.error('Unable to initialize the task status chart.', error);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeTaskStatusChart, {
        once: true,
    });
} else {
    initializeTaskStatusChart();
}
