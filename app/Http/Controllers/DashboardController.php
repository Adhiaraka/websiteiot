<?php

namespace App\Http\Controllers;

use App\Models\ManualReading;
use App\Models\SensorReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', $this->dashboardPayload());
    }

    public function data(): JsonResponse
    {
        return response()->json($this->dashboardPayload());
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'time_seconds' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'note' => ['nullable', 'string', 'max:80'],
        ]);

        $gravity = (float) config('iot.gravity');

        ManualReading::create([
            'measured_at' => now(),
            'time_seconds' => round((float) $validated['time_seconds'], 6),
            'velocity_mps' => round($gravity * (float) $validated['time_seconds'], 4),
            'distance_meters' => config('iot.distance_meters'),
            'gravity_mps2' => $gravity,
            'note' => $validated['note'] ?? null,
        ]);

        return back()->with('status', 'Data manual berhasil ditambahkan.');
    }

    private function dashboardPayload(): array
    {
        $sensorReadings = SensorReading::latest('measured_at')
            ->limit(20)
            ->get()
            ->sortBy('measured_at')
            ->values();

        $manualReadings = ManualReading::latest('measured_at')
            ->limit(20)
            ->get()
            ->sortBy('measured_at')
            ->values();

        return [
            'summary' => [
                'sensor_count' => SensorReading::count(),
                'manual_count' => ManualReading::count(),
                'latest_sensor' => $sensorReadings->last(),
                'latest_manual' => $manualReadings->last(),
                'gravity' => config('iot.gravity'),
                'distance_meters' => config('iot.distance_meters'),
            ],
            'sensorReadings' => $sensorReadings,
            'manualReadings' => $manualReadings,
        ];
    }
}
