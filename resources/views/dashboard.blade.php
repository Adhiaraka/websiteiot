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
        data-endpoint="{{ route('readings.data', request()->only(['class_name', 'student_id'])) }}"
        data-update-template="{{ url('/readings/__TYPE__/__ID__') }}"
        data-csrf="{{ csrf_token() }}"
    >
        <script type="application/json" id="dashboard-data">
            {!! $dashboardJson !!}
        </script>

        <header class="topbar">
            <div>
                <p class="eyebrow">Laboratorium IoT</p>
                <h1>Gerak Jatuh Bebas</h1>
                <div class="user-line">
                    <span>{{ auth()->user()->name }}</span>
                    <span>{{ auth()->user()->role === 'guru' ? 'Guru' : 'Siswa' }}</span>
                    @if (auth()->user()->class_name)
                        <span>{{ auth()->user()->class_name }}</span>
                    @endif
                </div>
            </div>
            <div class="topbar-actions">
                <div class="mqtt-pill">
                    <i data-lucide="radio-tower"></i>
                    <span data-status-text>Menunggu data</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="icon-text-button">
                        <i data-lucide="log-out"></i>
                        Logout
                    </button>
                </form>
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

        @php
            $isTeacher = auth()->user()->isTeacher();
            $teacherReady = $teacherContext['ready'] ?? false;
            $selectedClass = $teacherContext['selected_class'] ?? null;
            $selectedStudent = $teacherContext['selected_student'] ?? null;
        @endphp

        @if ($isTeacher)
            <section class="teacher-panel" aria-label="Ruang guru">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Ruang guru</p>
                        <h2>Pilih Kelas Praktik</h2>
                    </div>
                    @if ($selectedClass)
                        <a href="{{ route('dashboard') }}" class="ghost-link">
                            <i data-lucide="rotate-ccw"></i>
                            Semua kelas
                        </a>
                    @endif
                </div>

                <div class="class-grid">
                    @foreach ($classes as $class)
                        @php $stats = $classStats[$class] ?? ['student_count' => 0, 'sensor_count' => 0, 'manual_count' => 0]; @endphp
                        <a
                            href="{{ route('dashboard', ['class_name' => $class]) }}"
                            class="class-card {{ $selectedClass === $class ? 'active' : '' }}"
                        >
                            <span>{{ $class }}</span>
                            <strong>{{ $stats['student_count'] }} siswa</strong>
                            <small>{{ $stats['sensor_count'] }} sensor · {{ $stats['manual_count'] }} manual</small>
                        </a>
                    @endforeach
                </div>
            </section>

            @if ($selectedClass)
                <section class="student-panel" aria-label="Daftar siswa">
                    <div class="section-heading">
                        <div>
                            <p class="section-kicker">{{ $selectedClass }}</p>
                            <h2>Pilih Siswa</h2>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('dashboard') }}" class="student-filter-form">
                        <input type="hidden" name="class_name" value="{{ $selectedClass }}">
                        <label>
                            <span>Siswa di kelas {{ $selectedClass }}</span>
                            <select name="student_id">
                                <option value="">Pilih siswa</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student['id'] }}" @selected((string) $filters['student_id'] === (string) $student['id'])>
                                        {{ $student['name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="primary-button">
                            <i data-lucide="search"></i>
                            Lihat Data
                        </button>
                    </form>

                    <div class="student-grid">
                        @forelse ($students as $student)
                            <a
                                href="{{ route('dashboard', ['class_name' => $selectedClass, 'student_id' => $student['id']]) }}"
                                class="student-card {{ (string) $filters['student_id'] === (string) $student['id'] ? 'active' : '' }}"
                            >
                                <span>{{ $student['name'] }}</span>
                                <strong>{{ $student['sensor_count'] + $student['manual_count'] }} data</strong>
                                <small>{{ $student['sensor_count'] }} sensor · {{ $student['manual_count'] }} manual</small>
                            </a>
                        @empty
                            <div class="empty-state">
                                <i data-lucide="users"></i>
                                <strong>Belum ada siswa di kelas ini.</strong>
                                <span>Siswa akan muncul setelah registrasi dengan kelas {{ $selectedClass }}.</span>
                            </div>
                        @endforelse
                    </div>
                </section>
            @endif

            @if ($teacherReady)
                <section class="teacher-focus" aria-label="Siswa terpilih">
                    <div>
                        <p class="section-kicker">Data siswa</p>
                        <h2>{{ $selectedStudent['name'] }} · {{ $selectedStudent['class_name'] }}</h2>
                    </div>
                </section>
            @elseif ($selectedClass)
                <div class="empty-state empty-state-wide">
                    <i data-lucide="mouse-pointer-click"></i>
                    <strong>Pilih satu siswa untuk membuka hasil praktik.</strong>
                    <span>Grafik dan tabel akan muncul khusus untuk siswa yang dipilih.</span>
                </div>
            @else
                <div class="empty-state empty-state-wide">
                    <i data-lucide="door-open"></i>
                    <strong>Masuk ke salah satu kelas terlebih dahulu.</strong>
                    <span>Setelah memilih kelas, guru dapat memilih siswa dan melihat data praktiknya secara terpisah.</span>
                </div>
            @endif
        @endif

        @if (! $isTeacher || $teacherReady)
        <section class="metric-grid" aria-label="Ringkasan">
            <article class="metric">
                <span>Data Sensor</span>
                <strong data-sensor-count>0 data</strong>
                <small>MQTT ESP32</small>
            </article>
            <article class="metric">
                <span>Data Manual</span>
                <strong data-manual-count>0 data</strong>
                <small>Input praktik</small>
            </article>
            <article class="metric">
                <span>Waktu Masuk Sensor (terbaru)</span>
                <strong data-latest-sensor-time>-</strong>
                <small>detik (t)</small>
            </article>
            <article class="metric">
                <span>Kecepatan Sensor (terbaru)</span>
                <strong data-latest-sensor-velocity>-</strong>
                <small>m/s terbaru</small>
            </article>
            <article class="metric">
                <span>Rumus</span>
                <strong>v = g.t</strong>
                <small>g = {{ number_format((float) config('iot.gravity'), 1) }} m/s2</small>
            </article>
        </section>

        @if (auth()->user()->isStudent())
            @php
                $activePracticeForMe = ($activePractice['user_id'] ?? null) === auth()->id();
                $activePracticeForOther = $activePractice && ! $activePracticeForMe;
            @endphp
            <section class="practice-panel">
                <div>
                    <p class="section-kicker">Sensor MQTT</p>
                    <h2>{{ $activePracticeForMe ? 'Praktik Sensor Aktif' : 'Aktifkan Praktik Sensor' }}</h2>
                    <p>
                        @if ($activePracticeForMe)
                            Data dari IoT Kita berikutnya akan tersimpan ke akun kamu.
                        @elseif ($activePracticeForOther)
                            Sensor sedang dipakai oleh {{ $activePractice['name'] }} dari {{ $activePractice['class_name'] }}.
                        @else
                            Tekan mulai sebelum menghitung dengan sensor agar data MQTT masuk ke akun kamu.
                        @endif
                    </p>
                </div>
                @if ($activePracticeForMe)
                    <form method="POST" action="{{ route('practice.deactivate') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="danger-button">
                            <i data-lucide="square"></i>
                            Akhiri Sensor
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('practice.activate') }}">
                        @csrf
                        <button type="submit" class="primary-button" @disabled($activePracticeForOther)>
                            <i data-lucide="play"></i>
                            Mulai Praktik Sensor
                        </button>
                    </form>
                @endif
            </section>

            <section class="manual-panel">
                <div>
                    <p class="section-kicker">Input pembanding</p>
                    <h2>Data Manual</h2>
                </div>
                <form method="POST" action="{{ route('manual-readings.store') }}" class="manual-form">
                    @csrf
                    <label>
                        <span>Nama benda</span>
                        <input type="text" name="object_name" maxlength="80" placeholder="Bola besi">
                    </label>
                    <label>
                        <span>Berat benda (gram)</span>
                        <input type="number" name="object_weight_grams" step="0.01" min="0" placeholder="120.00">
                    </label>
                    <label>
                        <span>Waktu (detik)</span>
                        <input type="number" name="time_seconds" step="0.000001" min="0.000001" placeholder="0.000000" required>
                    </label>
                    <label>
                        <span>Keterangan</span>
                        <input type="text" name="note" maxlength="80" placeholder="Percobaan 1">
                    </label>
                    <button type="submit" class="primary-button">
                        <i data-lucide="plus"></i>
                        Tambah
                    </button>
                </form>
            </section>
        @endif

        <section class="chart-grid" aria-label="Grafik praktik">
            <article class="chart-panel">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Grafik Sensor MQTT</p>
                        <h2>Waktu & Kecepatan Sensor</h2>
                    </div>
                    <i data-lucide="bar-chart-3"></i>
                </div>
                <div class="chart-box">
                    <canvas id="sensorChart"></canvas>
                </div>
            </article>

            <article class="chart-panel">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Grafik Input Manual</p>
                        <h2>Waktu & Kecepatan Manual</h2>
                    </div>
                    <i data-lucide="bar-chart-3"></i>
                </div>
                <div class="chart-box">
                    <canvas id="manualChart"></canvas>
                </div>
            </article>
        </section>

        <section class="data-toolbar" aria-label="Aksi data">
            <div>
                <p class="section-kicker">Tabel data</p>
                <h2>Kelola Data Praktik</h2>
            </div>
            <div class="danger-actions">
                <form method="POST" action="{{ route('readings.destroy-all') }}" data-confirm="Hapus semua data yang sedang terlihat?">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="type" value="sensor">
                    <input type="hidden" name="class_name" value="{{ $filters['class_name'] }}">
                    <input type="hidden" name="student_id" value="{{ $filters['student_id'] }}">
                    <button type="submit" class="danger-button">
                        <i data-lucide="trash-2"></i>
                        Hapus Sensor
                    </button>
                </form>
                <form method="POST" action="{{ route('readings.destroy-all') }}" data-confirm="Hapus semua data manual yang sedang terlihat?">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="type" value="manual">
                    <input type="hidden" name="class_name" value="{{ $filters['class_name'] }}">
                    <input type="hidden" name="student_id" value="{{ $filters['student_id'] }}">
                    <button type="submit" class="danger-button">
                        <i data-lucide="trash"></i>
                        Hapus Manual
                    </button>
                </form>
                <form method="POST" action="{{ route('readings.destroy-all') }}" data-confirm="Hapus semua data sensor dan manual yang sedang terlihat?">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="type" value="all">
                    <input type="hidden" name="class_name" value="{{ $filters['class_name'] }}">
                    <input type="hidden" name="student_id" value="{{ $filters['student_id'] }}">
                    <button type="submit" class="danger-button solid">
                        <i data-lucide="archive-x"></i>
                        Hapus Semua
                    </button>
                </form>
            </div>
        </section>

        <section class="table-grid" aria-label="Tabel data">
            <article class="table-panel">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Table 1</p>
                        <h2>Sensor MQTT</h2>
                    </div>
                    <div class="row-actions">
                        <span data-sensor-count-inline>0 data</span>
                        <button type="button" class="icon-button" data-print-table="sensor">
                            <i data-lucide="printer"></i>
                        </button>
                    </div>

                </div>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Waktu Masuk</th>
                                <th>Siswa</th>
                                <th>Kelas</th>
                                <th>Nama Benda</th>
                                <th>Berat</th>
                                <th>t (s)</th>
                                <th>v Web</th>
                                <th>v ESP32</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-sensor-table>
                            <tr>
                                <td colspan="10" class="empty">Belum ada data sensor.</td>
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
                    <div class="row-actions">
                        <span data-manual-count-inline>0 data</span>
                        <button type="button" class="icon-button" data-print-table="manual">
                            <i data-lucide="printer"></i>
                        </button>
                    </div>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Waktu Input</th>
                                <th>Siswa</th>
                                <th>Kelas</th>
                                <th>Nama Benda</th>
                                <th>Berat</th>
                                <th>t (s)</th>
                                <th>v Hitung</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-manual-table>
                            <tr>
                                <td colspan="10" class="empty">Belum ada data manual.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
        @endif

        <div class="modal-backdrop" data-edit-modal hidden>
            <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="edit-title">
                <div class="section-heading">
                    <div>
                        <p class="section-kicker">Edit data</p>
                        <h2 id="edit-title" data-edit-title>Data praktik</h2>
                    </div>
                    <button type="button" class="icon-button" data-close-modal aria-label="Tutup">
                        <i data-lucide="x"></i>
                    </button>
                </div>
                <form method="POST" class="stack-form" data-edit-form>
                    @csrf
                    @method('PATCH')
                    <label>
                        <span>Nama benda</span>
                        <input type="text" name="object_name" maxlength="80" data-edit-object>
                    </label>
                    <label>
                        <span>Berat benda (gram)</span>
                        <input type="number" name="object_weight_grams" step="0.01" min="0" data-edit-weight>
                    </label>
                    <label>
                        <span>Waktu (detik)</span>
                        <input type="number" name="time_seconds" step="0.000001" min="0.000001" required data-edit-time>
                    </label>
                    <label data-edit-note-wrap>
                        <span>Keterangan</span>
                        <input type="text" name="note" maxlength="80" data-edit-note>
                    </label>
                    <button type="submit" class="primary-button">
                        <i data-lucide="save"></i>
                        Simpan Perubahan
                    </button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
