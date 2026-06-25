<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main
        class="iot-shell"
        data-dashboard
        data-endpoint="{{ route('readings.data') }}"
    >
        <script>
            window.__DASHBOARD_DATA__ = {{ Illuminate\Support\Js::from([
                'summary' => $summary,
                'sensorReadings' => $sensorReadings,
                'manualReadings' => $manualReadings,
            ]) }};
        </script>

        <header class="topbar">
            <div>
                <p class="eyebrow">Laboratorium IoT</p>
                <h1>Gerak Jatuh Bebas</h1>
            </div>
            <div class="mqtt-pill">
                <i data-lucide="radio-tower"></i>
                <span data-status-text>Menunggu data</span>
            </div>
        </header>

        @if (session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="notice notice-error">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="metric-grid" aria-label="Ringkasan">
            <article class="metric">
                <span>Waktu Sensor</span>
                <strong data-latest-sensor-time>-</strong>
                <small>detik</small>
            </article>
            <article class="metric">
                <span>Kecepatan Sensor</span>
                <strong data-latest-sensor-velocity>-</strong>
                <small>m/s</small>
            </article>
            <article class="metric">
                <span>Waktu Manual</span>
                <strong data-latest-manual-time>-</strong>
                <small>detik</small>
            </article>
            <article class="metric">
                <span>Rumus</span>
                <strong>v = g.t</strong>
                <small>g = {{ number_format((float) config('iot.gravity'), 1) }} m/s2</small>
            </article>
        </section>

        <section class="manual-panel">
            <div>
                <p class="section-kicker">Input pembanding</p>
                <h2>Data Manual</h2>
            </div>
            <form method="POST" action="{{ route('manual-readings.store') }}" class="manual-form">
                @csrf
                <label>
                    <span>Waktu (detik)</span>
                    <input type="number" name="time_seconds" step="0.000001" min="0.000001" placeholder="0.000000" required>
                </label>
                <label>
                    <span>Keterangan</span>
                    <input type="text" name="note" maxlength="80" placeholder="Percobaan 1">
                </label>
                <button type="submit">
                    <i data-lucide="plus"></i>
                    Tambah
                </button>
            </form>
        </section>

        <section class="chart-grid" aria-label="Grafik perbandingan">
            <article class="chart-panel">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Grafik 1</p>
                        <h2>Perbandingan Waktu</h2>
                    </div>
                    <i data-lucide="timer"></i>
                </div>
                <div class="chart-box">
                    <canvas id="timeChart"></canvas>
                </div>
            </article>
            <article class="chart-panel">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Grafik 2</p>
                        <h2>Perbandingan Kecepatan</h2>
                    </div>
                    <i data-lucide="activity"></i>
                </div>
                <div class="chart-box">
                    <canvas id="velocityChart"></canvas>
                </div>
            </article>
        </section>

        <section class="table-grid" aria-label="Tabel data">
            <article class="table-panel">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Table 1</p>
                        <h2>Sensor MQTT</h2>
                    </div>
                    <span data-sensor-count>0 data</span>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Waktu Masuk</th>
                                <th>t (s)</th>
                                <th>v Web</th>
                                <th>v ESP32</th>
                            </tr>
                        </thead>
                        <tbody data-sensor-table>
                            <tr>
                                <td colspan="5" class="empty">Belum ada data sensor.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="table-panel">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Table 2</p>
                        <h2>Input Manual</h2>
                    </div>
                    <span data-manual-count>0 data</span>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Waktu Input</th>
                                <th>t (s)</th>
                                <th>v Hitung</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody data-manual-table>
                            <tr>
                                <td colspan="5" class="empty">Belum ada data manual.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    </main>
</body>
</html>
