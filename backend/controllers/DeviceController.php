<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';
require_once __DIR__ . '/../AuthMiddleware.php';

class DeviceController
{
    public static function getDeviceStatus(): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM devices WHERE device_id = :device_id');
        $stmt->execute([':device_id' => 'ESP32_MAIN']);
        $device = $stmt->fetch();

        if (!$device) {
            $insert = $db->prepare('INSERT INTO devices (device_id, status, is_irrigation_on, auto_mode, location) VALUES (:device_id, :status, :is_irrigation_on, :auto_mode, :location)');
            $insert->execute([
                ':device_id' => 'ESP32_MAIN',
                ':status' => 'active',
                ':is_irrigation_on' => 0,
                ':auto_mode' => 0,
                ':location' => 'Greenhouse A'
            ]);
            $stmt->execute([':device_id' => 'ESP32_MAIN']);
            $device = $stmt->fetch();
        }

        Response::json(ModelHelper::mapRow($device));
    }

    public static function togglePump(): void
    {
        $body = Request::body();
        $action = isset($body['action']) ? strtoupper(trim($body['action'])) : null;
        $autoMode = isset($body['autoMode']) ? (bool) $body['autoMode'] : null;
        $deviceId = trim($body['deviceId'] ?? 'ESP32_MAIN');
        if ($deviceId === '') {
            $deviceId = 'ESP32_MAIN';
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM devices WHERE device_id = :device_id');
        $stmt->execute([':device_id' => $deviceId]);
        $device = $stmt->fetch();

        if (!$device) {
            $insert = $db->prepare('INSERT INTO devices (device_id, status, is_irrigation_on, auto_mode, location) VALUES (:device_id, :status, :is_irrigation_on, :auto_mode, :location)');
            $insert->execute([
                ':device_id' => $deviceId,
                ':status' => 'active',
                ':is_irrigation_on' => 0,
                ':auto_mode' => 0,
                ':location' => 'Greenhouse A'
            ]);
            $stmt->execute([':device_id' => $deviceId]);
            $device = $stmt->fetch();
        }

        $isIrrigationOn = (int) $device['is_irrigation_on'];
        $dbAutoMode = (int) $device['auto_mode'];

        if ($autoMode !== null) {
            $dbAutoMode = $autoMode ? 1 : 0;
        }

        if (!$dbAutoMode && $action !== null) {
            $isIrrigationOn = ($action === 'ON' || $action === 'true' || $action === '1') ? 1 : 0;
        }

        $update = $db->prepare('UPDATE devices SET is_irrigation_on = :is_irrigation_on, auto_mode = :auto_mode WHERE device_id = :device_id');
        $update->execute([
            ':is_irrigation_on' => $isIrrigationOn,
            ':auto_mode' => $dbAutoMode,
            ':device_id' => $deviceId
        ]);

        $stmt->execute([':device_id' => $deviceId]);
        $updatedDevice = $stmt->fetch();

        Response::json(ModelHelper::mapRow($updatedDevice));
    }
}
