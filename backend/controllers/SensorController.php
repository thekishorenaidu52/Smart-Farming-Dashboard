<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';
require_once __DIR__ . '/../AuthMiddleware.php';

class SensorController
{
    public static function getSensors(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query(
            'SELECT s.*, f.id AS field_id, f.name AS field_name FROM sensors s LEFT JOIN fields f ON s.assigned_field_id = f.id ORDER BY s.created_at DESC'
        );
        $sensors = [];

        foreach ($stmt->fetchAll() as $row) {
            $sensor = ModelHelper::mapRow($row);
            if (!empty($row['field_id'])) {
                $sensor['assignedField'] = [
                    '_id' => (string) $row['field_id'],
                    'name' => $row['field_name']
                ];
            } else {
                $sensor['assignedField'] = null;
            }
            $sensors[] = $sensor;
        }

        Response::json($sensors);
    }

    public static function createSensor(): void
    {
        $body = Request::body();
        $sensorId = trim($body['sensorId'] ?? '');
        $type = trim($body['type'] ?? '');
        $assignedField = $body['assignedField'] ?? null;
        $minThreshold = $body['minThreshold'] ?? null;
        $maxThreshold = $body['maxThreshold'] ?? null;
        $status = $body['status'] ?? 'Enabled';

        if ($sensorId === '' || $type === '') {
            Response::error('Sensor ID and type are required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id FROM sensors WHERE sensor_id = :sensor_id');
        $stmt->execute([':sensor_id' => $sensorId]);
        if ($stmt->fetch()) {
            Response::error('Sensor ID already exists', 400);
        }

        $assignedFieldId = self::normalizeIdValue($assignedField);

        $insert = $db->prepare(
            'INSERT INTO sensors (sensor_id, type, assigned_field_id, min_threshold, max_threshold, status) VALUES (:sensor_id, :type, :assigned_field_id, :min_threshold, :max_threshold, :status)'
        );
        $insert->execute([
            ':sensor_id' => $sensorId,
            ':type' => $type,
            ':assigned_field_id' => $assignedFieldId,
            ':min_threshold' => $minThreshold,
            ':max_threshold' => $maxThreshold,
            ':status' => $status
        ]);

        $sensorIdDb = $db->lastInsertId();
        self::logAction('Create', 'Sensor', $sensorIdDb, "Created sensor: {$sensorId}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM sensors WHERE id = :id');
        $stmt->execute([':id' => $sensorIdDb]);
        $sensor = ModelHelper::mapRow($stmt->fetch());
        $sensor['assignedField'] = null;

        Response::json($sensor, 201);
    }

    public static function updateSensor(string $id): void
    {
        $body = Request::body();
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM sensors WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $sensor = $stmt->fetch();

        if (!$sensor) {
            Response::error('Sensor not found', 404);
        }

        $sensorId = trim($body['sensorId'] ?? $sensor['sensor_id']);
        $type = trim($body['type'] ?? $sensor['type']);
        $assignedField = $body['assignedField'] ?? $sensor['assigned_field_id'];
        $minThreshold = $body['minThreshold'] ?? $sensor['min_threshold'];
        $maxThreshold = $body['maxThreshold'] ?? $sensor['max_threshold'];
        $status = $body['status'] ?? $sensor['status'];
        $assignedFieldId = self::normalizeIdValue($assignedField);

        $update = $db->prepare(
            'UPDATE sensors SET sensor_id = :sensor_id, type = :type, assigned_field_id = :assigned_field_id, min_threshold = :min_threshold, max_threshold = :max_threshold, status = :status WHERE id = :id'
        );
        $update->execute([
            ':sensor_id' => $sensorId,
            ':type' => $type,
            ':assigned_field_id' => $assignedFieldId,
            ':min_threshold' => $minThreshold,
            ':max_threshold' => $maxThreshold,
            ':status' => $status,
            ':id' => $id
        ]);

        self::logAction('Update', 'Sensor', $id, "Updated sensor: {$sensorId}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare(
            'SELECT s.*, f.id AS field_id, f.name AS field_name FROM sensors s LEFT JOIN fields f ON s.assigned_field_id = f.id WHERE s.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        $result = ModelHelper::mapRow($row);
        $result['assignedField'] = $row['field_id'] ? ['_id' => (string) $row['field_id'], 'name' => $row['field_name']] : null;

        Response::json($result);
    }

    public static function deleteSensor(string $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT sensor_id FROM sensors WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $sensor = $stmt->fetch();

        if (!$sensor) {
            Response::error('Sensor not found', 404);
        }

        $db->prepare('DELETE FROM sensors WHERE id = :id')->execute([':id' => $id]);
        self::logAction('Delete', 'Sensor', $id, "Deleted sensor: {$sensor['sensor_id']}", AuthMiddleware::user()['email'] ?? 'Unknown');

        Response::json(['message' => 'Sensor deleted', 'id' => $id]);
    }

    private static function normalizeIdValue($value): ?int
    {
        if ($value === null || $value === '' || $value === 'null') {
            return null;
        }
        return is_numeric($value) ? (int) $value : null;
    }

    private static function logAction(string $actionType, string $entity, $entityId, string $description, string $user): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO logs (action_type, entity, entity_id, description, user) VALUES (:action_type, :entity, :entity_id, :description, :user)'
        );
        $stmt->execute([
            ':action_type' => $actionType,
            ':entity' => $entity,
            ':entity_id' => (string) $entityId,
            ':description' => $description,
            ':user' => $user,
        ]);
    }
}
