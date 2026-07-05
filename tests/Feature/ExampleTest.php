<?php

namespace Tests\Feature;

use App\Models\ManualReading;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_open_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'siswa',
            'class_name' => 'X MIPA A',
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('id="dashboard-data"', false);
        $response->assertSee('id="sensorChart"', false);
        $response->assertSee('id="manualChart"', false);
        $response->assertDontSee('id="practiceChart"', false);
    }

    public function test_teacher_selects_class_before_student_data_is_shown(): void
    {
        $teacher = User::factory()->create(['role' => 'guru', 'class_name' => null]);

        $response = $this->actingAs($teacher)->get('/');

        $response->assertOk();
        $response->assertSee('Pilih Kelas Praktik');
        $response->assertDontSee('id="sensorChart"', false);
        $response->assertDontSee('id="manualChart"', false);
    }

    public function test_teacher_student_filter_is_scoped_to_selected_class(): void
    {
        $teacher = User::factory()->create(['role' => 'guru', 'class_name' => null]);
        $studentA = User::factory()->create([
            'name' => 'Siswa Kelas A',
            'role' => 'siswa',
            'class_name' => 'X MIPA A',
        ]);
        $studentB = User::factory()->create([
            'name' => 'Siswa Kelas B',
            'role' => 'siswa',
            'class_name' => 'X MIPA B',
        ]);

        SensorReading::create([
            'user_id' => $studentA->id,
            'class_name' => $studentA->class_name,
            'measured_at' => now(),
            'time_seconds' => 1.5,
            'velocity_mps' => 14.7,
            'distance_meters' => 0.5,
            'gravity_mps2' => 9.8,
        ]);

        ManualReading::create([
            'user_id' => $studentB->id,
            'class_name' => $studentB->class_name,
            'measured_at' => now(),
            'time_seconds' => 7.5,
            'velocity_mps' => 73.5,
            'distance_meters' => 0.5,
            'gravity_mps2' => 9.8,
            'note' => 'Data siswa B',
        ]);

        $classResponse = $this->actingAs($teacher)->get('/?class_name=X%20MIPA%20A');
        $classResponse->assertOk();
        $classResponse->assertSee('Siswa Kelas A');
        $classResponse->assertDontSee('Siswa Kelas B');
        $classResponse->assertDontSee('id="sensorChart"', false);

        $studentResponse = $this->actingAs($teacher)->get('/?class_name=X%20MIPA%20A&student_id='.$studentA->id);
        $studentResponse->assertOk();
        $studentResponse->assertSee('id="sensorChart"', false);
        $studentResponse->assertSee('Siswa Kelas A');
        $studentResponse->assertDontSee('Data siswa B');
    }

    public function test_student_can_activate_sensor_practice(): void
    {
        $student = User::factory()->create([
            'role' => 'siswa',
            'class_name' => 'X MIPA A',
        ]);

        $this->actingAs($student)->post('/practice/activate')->assertRedirect();

        $activePractice = Cache::get('iot.active_practice');

        $this->assertSame($student->id, $activePractice['user_id']);
        $this->assertSame('X MIPA A', $activePractice['class_name']);

        $this->actingAs($student)->delete('/practice/activate')->assertRedirect();

        $this->assertNull(Cache::get('iot.active_practice'));
    }
}
