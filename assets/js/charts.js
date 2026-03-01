// ============================================================
// Taurus – assets/js/charts.js
// Chart.js dashboard charts for admin
// ============================================================

const TaurusCharts = (() => {

    const COLORS = {
        green: ['#16a34a', '#4ade80', '#86efac'],
        accent: ['#16a34a', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6'],
        pie: ['#16a34a', '#3b82f6', '#f59e0b', '#ef4444'],
    };

    function isDark() {
        return document.documentElement.getAttribute('data-theme') === 'dark';
    }
    function textColor() { return isDark() ? '#8b949e' : '#94a3b8'; }
    function gridColor() { return isDark() ? '#30363d' : '#e2e8f0'; }

    const globalDefaults = () => ({
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { labels: { color: textColor(), font: { family: 'Inter', size: 12 } } },
        },
        scales: {},
    });

    // ---- Breed Pie Chart ----
    function breedPie(canvasId, labels, data) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;
        return new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data, backgroundColor: COLORS.pie, borderWidth: 2,
                    borderColor: isDark() ? '#1c2333' : '#fff', hoverOffset: 8
                }],
            },
            options: {
                ...globalDefaults(),
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { color: textColor(), padding: 16, usePointStyle: true } },
                    tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed} (${Math.round(ctx.parsed / ctx.dataset.data.reduce((a, b) => a + b, 0) * 100)}%)` } },
                },
            },
        });
    }

    // ---- Monthly Registration Bar Chart ----
    function monthlyBar(canvasId, labels, data) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Registrations',
                    data,
                    backgroundColor: 'rgba(22,163,74,0.7)',
                    borderColor: '#16a34a',
                    borderWidth: 1,
                    borderRadius: 6,
                }],
            },
            options: {
                ...globalDefaults(),
                scales: {
                    x: { ticks: { color: textColor() }, grid: { color: gridColor() } },
                    y: { ticks: { color: textColor() }, grid: { color: gridColor() }, beginAtZero: true },
                },
                plugins: { legend: { display: false } },
            },
        });
    }

    // ---- Duplicate Trend Line ----
    function duplicateLine(canvasId, labels, data) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;
        return new Chart(ctx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Duplicate Flags',
                    data,
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239,68,68,0.1)',
                    borderWidth: 2,
                    pointRadius: 4,
                    fill: true,
                    tension: 0.4,
                }],
            },
            options: {
                ...globalDefaults(),
                scales: {
                    x: { ticks: { color: textColor() }, grid: { color: gridColor() } },
                    y: { ticks: { color: textColor() }, grid: { color: gridColor() }, beginAtZero: true },
                },
            },
        });
    }

    // ---- District Horizontal Bar ----
    function districtBar(canvasId, labels, data) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return;
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Animals',
                    data,
                    backgroundColor: COLORS.green,
                    borderRadius: 6,
                }],
            },
            options: {
                ...globalDefaults(),
                indexAxis: 'y',
                scales: {
                    x: { ticks: { color: textColor() }, grid: { color: gridColor() } },
                    y: { ticks: { color: textColor() }, grid: { display: false } },
                },
                plugins: { legend: { display: false } },
            },
        });
    }

    return { breedPie, monthlyBar, duplicateLine, districtBar };
})();
