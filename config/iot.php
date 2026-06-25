<?php

return [
    'gravity' => (float) env('IOT_GRAVITY', 9.8),
    'distance_meters' => (float) env('IOT_DISTANCE_METERS', 0.5),

    'mqtt' => [
        'host' => env('MQTT_HOST', 'mqtt.iotkita.com'),
        'port' => (int) env('MQTT_PORT', 1883),
        'username' => env('MQTT_USERNAME', 'iot_kita'),
        'password' => env('MQTT_PASSWORD', 'iot_kita_shared_mqtt'),
        'client_id' => env('MQTT_CLIENT_ID', 'laravel-webiot'),
        'topics' => [
            'time' => env('MQTT_TOPIC_TIME', 'sensor/bc'),
            'velocity' => env('MQTT_TOPIC_VELOCITY', 'kecepatan/jatuh2'),
        ],
    ],
];
