<?php

namespace App\Console\Commands;

use App\Models\SensorReading;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Throwable;

class MqttListen extends Command
{
    protected $signature = 'iot:mqtt-listen {--timeout=0 : Berhenti otomatis setelah N detik, 0 berarti jalan terus}';

    protected $description = 'Subscribe MQTT ESP32 dan simpan hasil sensor ke database.';

    public function handle(): int
    {
        $host = config('iot.mqtt.host');
        $port = (int) config('iot.mqtt.port');
        $clientId = config('iot.mqtt.client_id').'-'.uniqid();
        $timeTopic = config('iot.mqtt.topics.time');
        $velocityTopic = config('iot.mqtt.topics.velocity');
        $timeout = max(0, (int) $this->option('timeout'));
        $deadline = $timeout > 0 ? microtime(true) + $timeout : null;
        $pendingVelocity = null;

        $settings = (new ConnectionSettings)
            ->setUsername(config('iot.mqtt.username'))
            ->setPassword(config('iot.mqtt.password'))
            ->setKeepAliveInterval(60);

        $mqtt = new MqttClient($host, $port, $clientId);

        try {
            $mqtt->connect($settings, true);
        } catch (Throwable $exception) {
            $this->error("Gagal terhubung MQTT {$host}:{$port}");
            $this->line($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Terhubung MQTT {$host}:{$port}");
        $this->line("Subscribe waktu: {$timeTopic}");
        $this->line("Subscribe kecepatan: {$velocityTopic}");
        $this->line('Menunggu payload ESP32...');

        $mqtt->subscribe($velocityTopic, function (string $topic, string $message) use (&$pendingVelocity): void {
            $value = $this->numberFromPayload($message, $this->velocityKeys(true));

            if ($value === null) {
                $this->warn("Payload kecepatan tidak valid dari {$topic}: {$message}");

                return;
            }

            $pendingVelocity = [
                'value' => $value,
                'payload' => $message,
                'topic' => $topic,
                'received_at' => now(),
            ];

            $this->line('Kecepatan diterima: '.number_format($value, 4).' m/s');
        }, 0);

        $mqtt->subscribe($timeTopic, function (string $topic, string $message) use (&$pendingVelocity): void {
            $timeSeconds = $this->numberFromPayload($message, $this->timeKeys());

            if ($timeSeconds === null || $timeSeconds <= 0) {
                $this->warn("Payload waktu tidak valid dari {$topic}: {$message}");

                return;
            }

            $deviceVelocity = $this->numberFromPayload($message, $this->velocityKeys())
                ?? ($pendingVelocity['value'] ?? null);

            $this->storeReading($topic, $message, $timeSeconds, $deviceVelocity, $pendingVelocity);
            $pendingVelocity = null;
        }, 0);

        try {
            if ($deadline === null) {
                $mqtt->loop(true);
            } else {
                while (microtime(true) < $deadline) {
                    $mqtt->loopOnce(microtime(true), true);
                }
            }
        } catch (Throwable $exception) {
            $this->error('Listener MQTT berhenti karena error.');
            $this->line($exception->getMessage());

            return self::FAILURE;
        } finally {
            try {
                $mqtt->disconnect();
            } catch (Throwable) {
                //
            }
        }

        return self::SUCCESS;
    }

    private function storeReading(
        string $timeTopic,
        string $timePayload,
        float $timeSeconds,
        ?float $deviceVelocity,
        ?array $pendingVelocity
    ): void {
        $gravity = (float) config('iot.gravity');
        $activePractice = Cache::get('iot.active_practice');

        SensorReading::create([
            'user_id' => $activePractice['user_id'] ?? null,
            'class_name' => $activePractice['class_name'] ?? null,
            'measured_at' => now(),
            'time_seconds' => round($timeSeconds, 6),
            'velocity_mps' => round($gravity * $timeSeconds, 4),
            'device_velocity_mps' => $deviceVelocity !== null ? round($deviceVelocity, 4) : null,
            'distance_meters' => config('iot.distance_meters'),
            'gravity_mps2' => $gravity,
            'source' => 'mqtt',
            'raw_payload' => [
                'time_topic' => $timeTopic,
                'time_payload' => $timePayload,
                'velocity_topic' => $pendingVelocity['topic'] ?? config('iot.mqtt.topics.velocity'),
                'velocity_payload' => $pendingVelocity['payload'] ?? null,
            ],
        ]);

        $this->info(
            'Data sensor tersimpan: t='
            .number_format($timeSeconds, 6)
            .' s, v web='
            .number_format($gravity * $timeSeconds, 4)
            .' m/s, v esp32='
            .($deviceVelocity !== null ? number_format($deviceVelocity, 4).' m/s' : '-')
            .', siswa='
            .($activePractice['name'] ?? 'belum aktif')
        );
    }

    private function numberFromPayload(string $payload, array $keys): ?float
    {
        $payload = trim($payload);
        $decoded = json_decode($payload, true);

        if (is_numeric($decoded)) {
            return (float) $decoded;
        }

        if (is_array($decoded)) {
            $value = $this->numberFromArray($decoded, $keys);

            if ($value !== null) {
                return $value;
            }
        }

        if (is_numeric($payload)) {
            return (float) $payload;
        }

        if (preg_match('/-?\d+(?:[.,]\d+)?/', $payload, $matches) === 1) {
            return (float) str_replace(',', '.', $matches[0]);
        }

        return null;
    }

    private function numberFromArray(array $payload, array $keys): ?float
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload) && is_numeric($payload[$key])) {
                return (float) $payload[$key];
            }
        }

        foreach ($payload as $value) {
            if (is_array($value)) {
                $nested = $this->numberFromArray($value, $keys);

                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }

    private function timeKeys(): array
    {
        return ['time_seconds', 'waktu_detik', 'waktu', 'time', 'seconds', 'detik', 't', 'value', 'data'];
    }

    private function velocityKeys(bool $includeGenericKeys = false): array
    {
        $keys = ['device_velocity_mps', 'velocity_mps', 'kecepatan', 'velocity', 'speed', 'v'];

        return $includeGenericKeys ? [...$keys, 'value', 'data'] : $keys;
    }
}
