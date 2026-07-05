import './bootstrap';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

const formatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'medium',
});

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

const readingOwner = (reading) => reading.user?.name || '-';
const readingClass = (reading) => reading.class_name || reading.user?.class_name || '-';
const objectName = (reading) => reading.object_name ? escapeHtml(reading.object_name) : '<span class="muted-cell">Belum diisi</span>';
const hasValue = (value) => value !== null && value !== undefined && value !== '';
const objectWeight = (reading) => hasValue(reading.object_weight_grams) ? `${fixed(reading.object_weight_grams, 2)} g` : '<span class="muted-cell">Belum diisi</span>';

const rowActions = (type, reading) => `
    <div class="row-actions">
        <button
            type="button"
            class="icon-button"
            data-edit-reading
            data-type="${type}"
            data-id="${reading.id}"
            data-time="${escapeHtml(reading.time_seconds)}"
            data-object="${escapeHtml(reading.object_name || '')}"
            data-weight="${escapeHtml(reading.object_weight_grams || '')}"
            data-note="${escapeHtml(reading.note || '')}"
            aria-label="Edit data"
            title="Edit data"
        >
            <i data-lucide="pencil"></i>
        </button>
        <button
            type="button"
            class="icon-button danger"
            data-delete-reading
            data-type="${type}"
            data-id="${reading.id}"
            aria-label="Hapus data"
            title="Hapus data"
        >
            <i data-lucide="trash-2"></i>
        </button>
    </div>
`;

const buildLabels = (readings) => {
    const total = Math.max(readings.length, 1);

    return Array.from({ length: total }, (_, index) => `Uji ${index + 1}`);
};

const barDataset = (label, readings, key, color, yAxisID) => ({
    label,
    data: readings.map((reading) => toNumber(reading[key])),
    backgroundColor: color,
    borderColor: color,
    borderRadius: 6,
    borderSkipped: false,
    barPercentage: 0.8,
    categoryPercentage: 0.72,
    yAxisID,
});

const createOrUpdateChart = (chart, canvasId, labels, datasets) => {
    const canvas = document.getElementById(canvasId);

    if (!canvas) {
        return null;
    }

    if (chart) {
        chart.data.labels = labels;
        chart.data.datasets = datasets;
        chart.update('none');

        return chart;
    }

    return new Chart(canvas, {
        type: 'bar',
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
                        label: (context) => {
                            const unit = context.dataset.yAxisID === 'yTime' ? 's' : 'm/s';
                            return `${context.dataset.label}: ${fixed(context.parsed.y, 4)} ${unit}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                },
                yTime: {
                    beginAtZero: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Waktu (s)',
                    },
                },
                yVelocity: {
                    beginAtZero: true,
                    position: 'right',
                    grid: { drawOnChartArea: false },
                    title: {
                        display: true,
                        text: 'Kecepatan (m/s)',
                    },
                },
            },
        },
    });
};

const dashboardSignature = (payload) => JSON.stringify([
    payload.summary?.sensor_count || 0,
    payload.summary?.manual_count || 0,
    payload.summary?.sensor_revision || null,
    payload.summary?.manual_revision || null,
]);

const root = document.querySelector('[data-dashboard]');

if (root) {
    const dataScript = document.getElementById('dashboard-data');
    const initialData = dataScript ? JSON.parse(dataScript.textContent || '{}') : {};
    const endpoint = root.dataset.endpoint;
    const updateTemplate = root.dataset.updateTemplate;
    const csrfToken = root.dataset.csrf;

    const state = {
        sensorChart: null,
        manualChart: null,
        signature: null,
    };

    const renderSensorTable = (readings) => {
        const tbody = document.querySelector('[data-sensor-table]');

        if (!tbody) {
            return;
        }

        if (!readings.length) {
            tbody.innerHTML = '<tr><td colspan="10" class="empty">Belum ada data sensor.</td></tr>';

            return;
        }

        tbody.innerHTML = readings.map((reading, index) => tableRow([
            index + 1,
            formatDate(reading.measured_at),
            escapeHtml(readingOwner(reading)),
            escapeHtml(readingClass(reading)),
            objectName(reading),
            objectWeight(reading),
            fixed(reading.time_seconds, 6),
            `${fixed(reading.velocity_mps, 4)} m/s`,
            hasValue(reading.device_velocity_mps) ? `${fixed(reading.device_velocity_mps, 4)} m/s` : '-',
            rowActions('sensor', reading),
        ])).join('');
    };

    const renderManualTable = (readings) => {
        const tbody = document.querySelector('[data-manual-table]');

        if (!tbody) {
            return;
        }

        if (!readings.length) {
            tbody.innerHTML = '<tr><td colspan="10" class="empty">Belum ada data manual.</td></tr>';

            return;
        }

        tbody.innerHTML = readings.map((reading, index) => tableRow([
            index + 1,
            formatDate(reading.measured_at),
            escapeHtml(readingOwner(reading)),
            escapeHtml(readingClass(reading)),
            objectName(reading),
            objectWeight(reading),
            fixed(reading.time_seconds, 6),
            `${fixed(reading.velocity_mps, 4)} m/s`,
            reading.note ? escapeHtml(reading.note) : '-',
            rowActions('manual', reading),
        ])).join('');
    };

    const renderCharts = (sensorReadings, manualReadings) => {
        const sensorLabels = buildLabels(sensorReadings);
        const manualLabels = buildLabels(manualReadings);

        state.sensorChart = createOrUpdateChart(state.sensorChart, 'sensorChart', sensorLabels, [
            barDataset('Waktu Sensor', sensorReadings, 'time_seconds', '#0f766e', 'yTime'),
            barDataset('Kecepatan Sensor', sensorReadings, 'velocity_mps', '#2563eb', 'yVelocity'),
        ]);

        state.manualChart = createOrUpdateChart(state.manualChart, 'manualChart', manualLabels, [
            barDataset('Waktu Manual', manualReadings, 'time_seconds', '#f59e0b', 'yTime'),
            barDataset('Kecepatan Manual', manualReadings, 'velocity_mps', '#dc2626', 'yVelocity'),
        ]);
    };

    const renderDashboard = (payload) => {
        const sensorReadings = payload.sensorReadings || [];
        const manualReadings = payload.manualReadings || [];
        const latestSensor = sensorReadings.at(-1);

        setText('[data-latest-sensor-time]', latestSensor ? fixed(latestSensor.time_seconds, 6) : '-');
        setText('[data-latest-sensor-velocity]', latestSensor ? fixed(latestSensor.velocity_mps, 4) : '-');
        setText('[data-sensor-count]', `${payload.summary?.sensor_count || 0} data`);
        setText('[data-sensor-count-inline]', `${payload.summary?.sensor_count || 0} data`);
        setText('[data-manual-count]', `${payload.summary?.manual_count || 0} data`);
        setText('[data-manual-count-inline]', `${payload.summary?.manual_count || 0} data`);
        setText('[data-status-text]', latestSensor ? `Update ${formatDate(latestSensor.measured_at)}` : 'Menunggu data');

        renderSensorTable(sensorReadings);
        renderManualTable(manualReadings);
        renderCharts(sensorReadings, manualReadings);
        createIcons({ icons });
        state.signature = dashboardSignature(payload);
    };

    const refresh = async () => {
        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            const nextSignature = dashboardSignature(payload);

            if (nextSignature !== state.signature) {
                renderDashboard(payload);
            }
        } catch (error) {
            setText('[data-status-text]', 'Koneksi dashboard terputus');
        }
    };

    const readingUrl = (type, id) => updateTemplate
        .replace('__TYPE__', encodeURIComponent(type))
        .replace('__ID__', encodeURIComponent(id));

    const modal = document.querySelector('[data-edit-modal]');
    const editForm = document.querySelector('[data-edit-form]');
    const noteWrap = document.querySelector('[data-edit-note-wrap]');
    const noteInput = document.querySelector('[data-edit-note]');

    root.addEventListener('click', async (event) => {
        const editButton = event.target.closest('[data-edit-reading]');
        const deleteButton = event.target.closest('[data-delete-reading]');
        const closeButton = event.target.closest('[data-close-modal]');
        const printButton = event.target.closest('[data-print-table]');

        if (editButton && modal && editForm) {
            const type = editButton.dataset.type;

            editForm.action = readingUrl(type, editButton.dataset.id);
            document.querySelector('[data-edit-title]').textContent = type === 'sensor' ? 'Sensor MQTT' : 'Input Manual';
            document.querySelector('[data-edit-object]').value = editButton.dataset.object || '';
            document.querySelector('[data-edit-weight]').value = editButton.dataset.weight || '';
            document.querySelector('[data-edit-time]').value = editButton.dataset.time || '';

            if (noteInput && noteWrap) {
                noteInput.value = editButton.dataset.note || '';
                noteInput.disabled = type !== 'manual';
                noteWrap.hidden = type !== 'manual';
            }

            modal.hidden = false;
            document.querySelector('[data-edit-object]').focus();
        }

        if (deleteButton) {
            const confirmed = window.confirm('Hapus data ini?');

            if (!confirmed) {
                return;
            }

            const response = await fetch(readingUrl(deleteButton.dataset.type, deleteButton.dataset.id), {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            if (response.ok || response.redirected) {
                await refresh();
            } else {
                window.location.reload();
            }
        }

        if (closeButton && modal) {
            modal.hidden = true;
        }

        if (printButton) {
            const type = printButton.dataset.printTable;
            const panel = printButton.closest('.table-panel');
            const table = panel?.querySelector('table');
            const title = type === 'sensor' ? 'Sensor MQTT' : 'Input Manual';

            if (!table) {
                return;
            }

            const printWindow = window.open('', '_blank', 'width=1000,height=720');

            if (!printWindow) {
                return;
            }

            printWindow.document.write(`
                <!DOCTYPE html>
                <html lang="id">
                <head>
                    <meta charset="utf-8">
                    <title>${title}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 24px; color: #152033; }
                        h1 { margin: 0 0 16px; font-size: 22px; }
                        table { width: 100%; border-collapse: collapse; font-size: 12px; }
                        th, td { border: 1px solid #dce4ee; padding: 8px; text-align: left; }
                        th { background: #f8fafc; text-transform: uppercase; }
                        .row-actions { display: none; }
                    </style>
                </head>
                <body>
                    <h1>${title}</h1>
                    ${table.outerHTML}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }
    });

    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                modal.hidden = true;
            }
        });
    }

    renderDashboard(initialData);

    let scheduled = false;
    const scheduleRefresh = () => {
        if (scheduled) return;
        scheduled = true;

        // refresh ringan, tidak memaksa render jika data belum berubah
        window.requestAnimationFrame(async () => {
            try {
                await refresh();
            } finally {
                scheduled = false;
            }
        });
    };

    // polling tetap jalan, tapi render hanya terjadi saat ada data baru
    window.setInterval(scheduleRefresh, 5000);
}

document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

const registerForm = document.querySelector('[data-register-form]');

if (registerForm) {
    const classField = registerForm.querySelector('[data-class-field]');
    const roleInputs = registerForm.querySelectorAll('input[name="role"]');

    const syncClassField = () => {
        const selectedRole = registerForm.querySelector('input[name="role"]:checked')?.value;

        if (classField) {
            classField.hidden = selectedRole !== 'siswa';
        }
    };

    roleInputs.forEach((input) => input.addEventListener('change', syncClassField));
    syncClassField();
}

createIcons({ icons });
