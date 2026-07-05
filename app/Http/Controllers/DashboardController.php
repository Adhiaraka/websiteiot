<?php

namespace App\Http\Controllers;

use App\Models\ManualReading;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $payload = $this->dashboardPayload($request);

        return view('dashboard', [
            ...$payload,
            'dashboardJson' => json_encode(
                $payload,
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
            ),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->dashboardPayload($request));
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'time_seconds' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'object_name' => ['nullable', 'string', 'max:80'],
            'object_weight_grams' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'note' => ['nullable', 'string', 'max:80'],
        ]);

        $user = $request->user();
        $gravity = (float) config('iot.gravity');

        ManualReading::create([
            'user_id' => $user->id,
            'class_name' => $user->class_name,
            'measured_at' => now(),
            'object_name' => $validated['object_name'] ?? null,
            'object_weight_grams' => isset($validated['object_weight_grams'])
                ? round((float) $validated['object_weight_grams'], 2)
                : null,
            'time_seconds' => round((float) $validated['time_seconds'], 6),
            'velocity_mps' => round($gravity * (float) $validated['time_seconds'], 4),
            'distance_meters' => config('iot.distance_meters'),
            'gravity_mps2' => $gravity,
            'note' => $validated['note'] ?? null,
        ]);

        return back()->with('status', 'Data manual berhasil ditambahkan.');
    }

    public function activatePractice(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isStudent(), 403);

        Cache::put($this->activePracticeCacheKey(), [
            'user_id' => $user->id,
            'name' => $user->name,
            'class_name' => $user->class_name,
            'started_at' => now()->toISOString(),
        ], now()->addHours(2));

        return back()->with('status', 'Praktik sensor aktif. Data MQTT berikutnya akan masuk ke akun kamu.');
    }

    public function deactivatePractice(Request $request): RedirectResponse
    {
        $activePractice = Cache::get($this->activePracticeCacheKey());

        if ($request->user()->isTeacher() || ($activePractice['user_id'] ?? null) === $request->user()->id) {
            Cache::forget($this->activePracticeCacheKey());
        }

        return back()->with('status', 'Praktik sensor dinonaktifkan.');
    }

    public function updateReading(Request $request, string $type, int $reading): RedirectResponse
    {
        $model = $this->findReading($type, $reading);
        $this->ensureCanManage($request->user(), $model);

        $validated = $request->validate([
            'time_seconds' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'object_name' => ['nullable', 'string', 'max:80'],
            'object_weight_grams' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'note' => [Rule::requiredIf($type === 'manual'), 'nullable', 'string', 'max:80'],
        ]);

        $gravity = (float) ($model->gravity_mps2 ?: config('iot.gravity'));
        $model->fill([
            'object_name' => $validated['object_name'] ?? null,
            'object_weight_grams' => isset($validated['object_weight_grams'])
                ? round((float) $validated['object_weight_grams'], 2)
                : null,
            'time_seconds' => round((float) $validated['time_seconds'], 6),
            'velocity_mps' => round($gravity * (float) $validated['time_seconds'], 4),
        ]);

        if ($type === 'manual') {
            $model->note = $validated['note'] ?? null;
        }

        if ($request->user()->isStudent() && $model->user_id === null) {
            $model->user_id = $request->user()->id;
            $model->class_name = $request->user()->class_name;
        }

        $model->save();

        return back()->with('status', 'Data berhasil diperbarui.');
    }

    public function destroyReading(Request $request, string $type, int $reading): RedirectResponse
    {
        $model = $this->findReading($type, $reading);
        $this->ensureCanManage($request->user(), $model);
        $model->delete();

        return back()->with('status', 'Data berhasil dihapus.');
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', Rule::in(['all', 'sensor', 'manual'])],
            'class_name' => ['nullable', Rule::in(User::studentClasses())],
            'student_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $type = $validated['type'] ?? 'all';

        if ($type === 'all' || $type === 'sensor') {
            $this->deleteVisibleReadings(SensorReading::query(), $request, $validated);
        }

        if ($type === 'all' || $type === 'manual') {
            $this->deleteVisibleReadings(ManualReading::query(), $request, $validated);
        }

        return back()->with('status', 'Data berhasil dihapus.');
    }

    private function dashboardPayload(Request $request): array
    {
        $teacherContext = $this->teacherContext($request);
        $sensorQuery = $this->visibleReadings(SensorReading::query()->with('user'), $request);
        $manualQuery = $this->visibleReadings(ManualReading::query()->with('user'), $request);

        $sensorReadings = (clone $sensorQuery)
            ->latest('measured_at')
            ->limit(50)
            ->get()
            ->sortBy('measured_at')
            ->values();

        $manualReadings = (clone $manualQuery)
            ->latest('measured_at')
            ->limit(50)
            ->get()
            ->sortBy('measured_at')
            ->values();

        $studentsQuery = User::query()
            ->where('role', 'siswa')
            ->when($teacherContext['selected_class'], fn ($query, string $className) => $query->where('class_name', $className))
            ->orderBy('name');

        $students = $studentsQuery
            ->get()
            ->map(fn (User $student): array => [
                'id' => $student->id,
                'name' => $student->name,
                'class_name' => $student->class_name,
                'sensor_count' => SensorReading::where('user_id', $student->id)->count(),
                'manual_count' => ManualReading::where('user_id', $student->id)->count(),
            ])
            ->values();

        $sensorCount = (clone $sensorQuery)->count();
        $manualCount = (clone $manualQuery)->count();

        return [
            'authUser' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'role' => $request->user()->role,
                'class_name' => $request->user()->class_name,
            ],
            'filters' => [
                'class_name' => $teacherContext['selected_class'],
                'student_id' => $teacherContext['selected_student_id'],
            ],
            'classes' => User::studentClasses(),
            'students' => $students,
            'classStats' => $this->classStats(),
            'teacherContext' => $teacherContext,
            'activePractice' => Cache::get($this->activePracticeCacheKey()),
            'summary' => [
                'sensor_count' => $sensorCount,
                'manual_count' => $manualCount,
                'latest_sensor' => $sensorReadings->last(),
                'latest_manual' => $manualReadings->last(),
                'sensor_revision' => (clone $sensorQuery)->max('updated_at'),
                'manual_revision' => (clone $manualQuery)->max('updated_at'),
                'gravity' => config('iot.gravity'),
                'distance_meters' => config('iot.distance_meters'),
            ],
            'sensorReadings' => $sensorReadings,
            'manualReadings' => $manualReadings,
        ];
    }

    private function visibleReadings($query, Request $request)
    {
        $user = $request->user();

        if ($user->isTeacher()) {
            $teacherContext = $this->teacherContext($request);

            if (! $teacherContext['ready']) {
                return $query->whereRaw('1 = 0');
            }

            return $query
                ->where('class_name', $teacherContext['selected_class'])
                ->where('user_id', $teacherContext['selected_student_id']);
        }

        return $query->where('user_id', $user->id);
    }

    private function deleteVisibleReadings($query, Request $request, array $validated): void
    {
        $user = $request->user();

        if ($user->isTeacher()) {
            $className = $validated['class_name'] ?? null;
            $studentId = (int) ($validated['student_id'] ?? 0);

            if (! in_array($className, User::studentClasses(), true) || $studentId < 1) {
                return;
            }

            $studentExistsInClass = User::query()
                ->where('id', $studentId)
                ->where('role', 'siswa')
                ->where('class_name', $className)
                ->exists();

            if ($studentExistsInClass) {
                $query
                    ->where('class_name', $className)
                    ->where('user_id', $studentId)
                    ->delete();
            }

            return;
        }

        $query->where('user_id', $user->id)->delete();
    }

    private function findReading(string $type, int $id): SensorReading|ManualReading
    {
        return match ($type) {
            'sensor' => SensorReading::findOrFail($id),
            'manual' => ManualReading::findOrFail($id),
            default => abort(404),
        };
    }

    private function ensureCanManage(User $user, SensorReading|ManualReading $reading): void
    {
        if ($user->isTeacher() || $reading->user_id === null || $reading->user_id === $user->id) {
            return;
        }

        abort(403);
    }

    private function teacherContext(Request $request): array
    {
        $selectedClass = $request->query('class_name');
        $selectedClass = in_array($selectedClass, User::studentClasses(), true) ? $selectedClass : null;
        $selectedStudentId = $request->filled('student_id') ? $request->integer('student_id') : null;
        $selectedStudent = null;

        if ($selectedClass && $selectedStudentId) {
            $selectedStudent = User::query()
                ->where('id', $selectedStudentId)
                ->where('role', 'siswa')
                ->where('class_name', $selectedClass)
                ->first();
        }

        return [
            'selected_class' => $selectedClass,
            'selected_student_id' => $selectedStudent?->id,
            'selected_student' => $selectedStudent ? [
                'id' => $selectedStudent->id,
                'name' => $selectedStudent->name,
                'class_name' => $selectedStudent->class_name,
            ] : null,
            'ready' => (bool) ($selectedClass && $selectedStudent),
        ];
    }

    private function classStats(): array
    {
        return collect(User::studentClasses())
            ->mapWithKeys(fn (string $className): array => [
                $className => [
                    'student_count' => User::where('role', 'siswa')->where('class_name', $className)->count(),
                    'sensor_count' => SensorReading::where('class_name', $className)->whereNotNull('user_id')->count(),
                    'manual_count' => ManualReading::where('class_name', $className)->count(),
                ],
            ])
            ->all();
    }

    private function activePracticeCacheKey(): string
    {
        return 'iot.active_practice';
    }
}
