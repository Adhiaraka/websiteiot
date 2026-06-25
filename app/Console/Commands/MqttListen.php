<?php

namespace App\Console\Commands;

use App\Models\SensorReading;
use Illuminate\Console\Command;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttListen extends Command
{
    protected $signature = 'iot:mqtt-listen';

    protected $description = 'Subscribe MQTT ESP32 dan simpan hasil sensor ke database.';

    public function handle(): int
    {
        $host = config('iot.mqtt.host');
        $port = config('iot.mqtt.port');
        $clientId = config('iot.mqtt.client_id').'-'.uniqid();
        $timeTopic = config('iot.mqtt.topics.time');
        $velocityTopic = config('iot.mqtt.topics.velocity');
        $pendingVelocity = null;

        $settings = (new ConnectionSettings)
            ->setUsername(config('iot.mqtt.username'))
            ->setPassword(config('iot.mqtt.password'))
            ->setKeepAliveInterval(60);

        $mqtt = new MqttClient($host, $port, $clientId);
        $mqtt->connect($settings, true);

        $this->info("Terhubung MQTT {$host}:{$port}");
        $this->line("Subscribe: {$timeTopic}, {$velocityTopic}");

        $mqtt->subscribe($velocityTopic, function (string $topic, string $message) use (&$pendingVelocity): void {
            $value = $this->numberFromPayload($message);

            if ($value === null) {
                $this->warn("Payload kecepatan tidak valid: {$message}");

                return;
            }

            $pendingVelocity = [
                'value' => $value,
                'payload' => $message,
                'received_at' => now(),
            ];

            $this->line('Kecepatan diterima: '.number_format($value, 4).' m/s');
        }, 0);

        $mqtt->subscribe($timeTopic, function (string $topic, string $message) use (&$pendingVelocity): void {
            $timeSeconds = $this->numberFromPayload($message);

            if ($timeSeconds === null || $timeSeconds <= 0) {
                $this->warn("Payload waktu tidak valid: {$message}");

                return;
            }

            $gravity = (float) config('iot.gravity');
            $deviceVelocity = $pendingVelocity['value'] ?? null;

            SensorReading::create([
                'measured_at' => now(),
                'time_seconds' => round($timeSeconds, 6),
                'velocity_mps' => round($gravity * $timeSeconds, 4),
                'device_velocity_mps' => $deviceVelocity !== null ? round($deviceVelocity, 4) : null,
                'distance_meters' => config('iot.distance_meters'),
                'gravity_mps2' => $gravity,
                'source' => 'mqtt',
                'raw_payload' => [
                    'time_topic' => $topic,
                    'time_payload' => $message,
                    'velocity_topic' => config('iot.mqtt.topics.velocity'),
                    'velocity_payload' => $pendingVelocity['payload'] ?? null,
                ],
            ]);

            $pendingVelocity = null;

            $this->info('Data sensor tersimpan: t='.number_format($timeSeconds, 6).' s, v='.number_format($gravity * $timeSeconds, 4).' m/s');
        }, 0);

        $mqtt->loop(true);

        return self::SUCCESS;
    }

    private function numberFromPayload(string $payload): ?float
    {
        $payload = trim($payload);
        $decoded = json_decode($payload, true);

        if (is_numeric($decoded)) {
            return (float) $decoded;
        }

        if (is_array($decoded)) {
            foreach (['value', 'waktu', 'time', 'kecepatan', 'velocity'] as $key) {
                if (isset($decoded[$key]) && is_numeric($decoded[$key])) {
                    return (float) $decoded[$key];
                }
            }
        }

        return is_numeric($payload) ? (float) $payload : null;
    }
}
