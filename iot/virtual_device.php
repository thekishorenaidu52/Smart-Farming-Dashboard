<?php
/**
 * Virtual IoT Device Simulator for Smart Farming Dashboard (PHP CLI Version)
 * 
 * This script mimics the behavior of an ESP32 sensor node.
 * It generates realistic random sensor data and sends it to the backend.
 * It also polls the backend for control commands (e.g., turning the pump on/off).
 * 
 * Usage: php iot/virtual_device.php
 */

// Configuration
$config = [
    'SERVER_HOST' => '127.0.0.1',
    'SERVER_PORT' => 5000,
    'DEVICE_ID' => 'ESP32_MAIN', // Must match backend
    'POLL_INTERVAL' => 5,        // 5 Seconds
];

// State
$pumpState = false;

// Console colors (ANSI escape codes)
$colors = [
    'reset' => "\e[0m",
    'bright' => "\e[1m",
    'green' => "\e[32m",
    'red' => "\e[31m",
    'yellow' => "\e[33m",
    'cyan' => "\e[36m",
    'blue' => "\e[34m"
];

echo "{$colors['bright']}{$colors['cyan']}=== Smart Farm Virtual IoT Device Started ==={$colors['reset']}\n";
echo "Target Server: http://{$config['SERVER_HOST']}:{$config['SERVER_PORT']}\n";
echo "Device ID: {$config['DEVICE_ID']}\n\n";

// Loop cycle
while (true) {
    runCycle($config, $colors, $pumpState);
    sleep($config['POLL_INTERVAL']);
}

function runCycle(array $config, array $colors, &$pumpState): void
{
    echo "{$colors['reset']}----------------------------------------\n";
    $timestamp = date('H:i:s');

    // 1. Generate Sensor Data
    $temperature = number_format(lcg_value() * (28 - 22) + 22, 1);      // 22-28 Celsius
    $humidity = number_format(lcg_value() * (60 - 40) + 40, 1);         // 40-60 %
    $soilMoisture = rand(20, 80);                                       // 20-80 %
    $light = rand(200, 800);                                            // Lux
    $waterLevel = rand(50, 100);                                        // Tank level %

    $payload = json_encode([
        'temperature' => (float)$temperature,
        'humidity' => (float)$humidity,
        'soilMoisture' => $soilMoisture,
        'light' => $light,
        'waterLevel' => $waterLevel
    ]);

    // 2. Send Data (POST)
    $urlPost = "http://{$config['SERVER_HOST']}:{$config['SERVER_PORT']}/api/sensors";
    $postResponse = httpPost($urlPost, $payload);
    
    if ($postResponse['statusCode'] === 201 || $postResponse['statusCode'] === 200) {
        echo "[{$timestamp}] {$colors['green']}✔ Data Sent{$colors['reset']}: Temp {$temperature}°C, Moist {$soilMoisture}%, Light {$light}lx\n";
        
        if ($soilMoisture < 30) {
            echo "   {$colors['red']}⚠ ALERT: Soil Moisture Low!{$colors['reset']}\n";
        }
        if ($temperature > 30) {
            echo "   {$colors['red']}⚠ ALERT: High Temperature!{$colors['reset']}\n";
        }
    } else {
        echo "[{$timestamp}] {$colors['red']}✘ Data Send Failed{$colors['reset']}: Status {$postResponse['statusCode']}\n";
    }

    // 3. Check Control Status (GET)
    $urlGet = "http://{$config['SERVER_HOST']}:{$config['SERVER_PORT']}/api/device/status";
    $getResponse = httpGet($urlGet);

    if ($getResponse['statusCode'] === 200 && $getResponse['body'] !== '') {
        $status = json_decode($getResponse['body'], true);
        if ($status) {
            $isPumpOn = $status['isIrrigationOn'] ?? false;
            $autoMode = $status['autoMode'] ?? false;

            // State Change Logic
            if ($isPumpOn !== $pumpState) {
                $pumpState = $isPumpOn;
                if ($pumpState) {
                    echo "[{$timestamp}] {$colors['bright']}{$colors['blue']}💦 COMMAND RECEIVED: Pump Turned ON{$colors['reset']}\n";
                } else {
                    echo "[{$timestamp}] {$colors['yellow']}🛑 COMMAND RECEIVED: Pump Turned OFF{$colors['reset']}\n";
                }
            }

            if ($autoMode) {
                echo "   {$colors['cyan']}🤖 Auto Mode Active{$colors['reset']}\n";
            }
        }
    }
}

function httpPost(string $url, string $jsonPayload): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($jsonPayload)
    ]);
    
    $body = curl_exec($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['statusCode' => $statusCode, 'body' => $body];
}

function httpGet(string $url): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    
    $body = curl_exec($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['statusCode' => $statusCode, 'body' => $body];
}
