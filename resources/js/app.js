import './bootstrap';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

const root = document.querySelector('[data-dashboard]');

if (root) {
    const initialData = window.__DASHBOARD_DATA__ || {};
    const endpoint = root.dataset.endpoint;
    const formatter = new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'medium',
    });

    const state = {
        timeChart: null,
        velocityChart: null,
    };

    const toNumber = (value) => {
        const number = Number(value);

        return Number.isFinite(number) ? number : null;
    };

    const fixed = (value, digits) => {
        const number = toNumber(value);

        return number === null ? '-' : number.toFixed(digits);
    };

    const formatDate = (value) => {
        if (!value) {
            return '-';
        }

        return formatter.format(new Date(value));
    };

    const setText = (selector, text) => {
        const node = document.querySelector(selector);

        if (node) {
            node.textContent = text;
        }
    };

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const tableRow = (cells) => `<tr>${cells.map((cell) => `<td>${cell}</td>`).join('')}</tr>`;

    const renderSensorTable = (readings) => {
        const tbody = document.querySelector('[data-sensor-table]');

        if (!tbody) {
            return;
        }

        if (!readings.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada data sensor.</td></tr>';

            return;
        }

        tbody.innerHTML = readings.map((reading, index) => tableRow([
            index + 1,
            formatDate(reading.measured_at),
            fixed(reading.time_seconds, 6),
            `${fixed(reading.velocity_mps, 4)} m/s`,
            reading.device_velocity_mps ? `${fixed(reading.device_velocity_mps, 4)} m/s` : '-',
        ])).join('');
    };

    const renderManualTable = (readings) => {
        const tbody = document.querySelector('[data-manual-table]');

        if (!tbody) {
            return;
        }

        if (!readings.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada data manual.</td></tr>';

            return;
        }

        tbody.innerHTML = readings.map((reading, index) => tableRow([
            index + 1,
            formatDate(reading.measured_at),
            fixed(reading.time_seconds, 6),
            `${fixed(reading.velocity_mps, 4)} m/s`,
            reading.note ? escapeHtml(reading.note) : '-',
        ])).join('');
    };

    const buildLabels = (sensorReadings, manualReadings) => {
        const total = Math.max(sensorReadings.length, manualReadings.length, 1);

        return Array.from({ length: total }, (_, index) => `Uji ${index + 1}`);
    };

    const chartDataset = (label, readings, key, color) => ({
        label,
        data: readings.map((reading) => toNumber(reading[key])),
        borderColor: color,
        backgroundColor: `${color}22`,
        borderWidth: 3,
        tension: 0.35,
        pointRadius: 4,
        pointHoverRadius: 6,
    });

    const createOrUpdateChart = (chart, canvasId, labels, datasets, title) => {
        const canvas = document.getElementById(canvasId);

        if (!canvas) {
            return null;
        }

        if (chart) {
            chart.data.labels = labels;
            chart.data.datasets = datasets;
            chart.update();

            return chart;
        }

        return new Chart(canvas, {
            type: 'line',
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            title: (items) => `${title} ${items[0].label}`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 4,
                        },
                    },
                },
            },
        });
    };

    const renderCharts = (sensorReadings, manualReadings) => {
        const labels = buildLabels(sensorReadings, manualReadings);

        state.timeChart = createOrUpdateChart(state.timeChart, 'timeChart', labels, [
            chartDataset('Sensor MQTT', sensorReadings, 'time_seconds', '#0f766e'),
            chartDataset('Manual', manualReadings, 'time_seconds', '#d97706'),
        ], 'Waktu');

        state.velocityChart = createOrUpdateChart(state.velocityChart, 'velocityChart', labels, [
            chartDataset('Sensor MQTT', sensorReadings, 'velocity_mps', '#2563eb'),
            chartDataset('Manual', manualReadings, 'velocity_mps', '#16a34a'),
        ], 'Kecepatan');
    };

    const renderDashboard = (payload) => {
        const sensorReadings = payload.sensorReadings || [];
        const manualReadings = payload.manualReadings || [];
        const latestSensor = sensorReadings.at(-1);
        const latestManual = manualReadings.at(-1);

        setText('[data-latest-sensor-time]', latestSensor ? fixed(latestSensor.time_seconds, 6) : '-');
        setText('[data-latest-sensor-velocity]', latestSensor ? fixed(latestSensor.velocity_mps, 4) : '-');
        setText('[data-latest-manual-time]', latestManual ? fixed(latestManual.time_seconds, 6) : '-');
        setText('[data-sensor-count]', `${payload.summary?.sensor_count || 0} data`);
        setText('[data-manual-count]', `${payload.summary?.manual_count || 0} data`);
        setText('[data-status-text]', latestSensor ? `Update ${formatDate(latestSensor.measured_at)}` : 'Menunggu data');

        renderSensorTable(sensorReadings);
        renderManualTable(manualReadings);
        renderCharts(sensorReadings, manualReadings);
    };

    const refresh = async () => {
        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
            });

            if (response.ok) {
                renderDashboard(await response.json());
            }
        } catch (error) {
            setText('[data-status-text]', 'Koneksi dashboard terputus');
        }
    };

    createIcons({ icons });
    renderDashboard(initialData);
    window.setInterval(refresh, 2000);
}
