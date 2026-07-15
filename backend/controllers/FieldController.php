<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';

class FieldController
{
    public static function getFields(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT id, name, location, size, crop_type, farm_id, status, created_at, updated_at FROM fields ORDER BY created_at DESC');
        $fields = array_map([ModelHelper::class, 'mapRow'], $stmt->fetchAll());
        Response::json($fields);
    }

    public static function createField(): void
    {
        $body = Request::body();
        $name = trim($body['name'] ?? '');
        $location = trim($body['location'] ?? '');
        $size = $body['size'] ?? null;
        $cropType = trim($body['cropType'] ?? '');
        $farmId = $body['farm'] ?? null;
        $status = $body['status'] ?? 'Active';

        if ($name === '' || $location === '' || $size === null || $cropType === '') {
            Response::error('Name, location, size, and crop type are required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO fields (name, location, size, crop_type, farm_id, status) VALUES (:name, :location, :size, :crop_type, :farm_id, :status)'
        );
        $stmt->execute([
            ':name' => $name,
            ':location' => $location,
            ':size' => $size,
            ':crop_type' => $cropType,
            ':farm_id' => $farmId,
            ':status' => $status,
        ]);

        $fieldId = $db->lastInsertId();
        self::logAction('Create', 'Field', $fieldId, "Created field: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM fields WHERE id = :id');
        $stmt->execute([':id' => $fieldId]);
        Response::json(ModelHelper::mapRow($stmt->fetch()), 201);
    }

    public static function updateField(string $id): void
    {
        $body = Request::body();
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM fields WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $field = $stmt->fetch();

        if (!$field) {
            Response::error('Field not found', 404);
        }

        $name = trim($body['name'] ?? $field['name']);
        $location = trim($body['location'] ?? $field['location']);
        $size = $body['size'] ?? $field['size'];
        $cropType = trim($body['cropType'] ?? $field['crop_type']);
        $farmId = $body['farm'] ?? $field['farm_id'];
        $status = $body['status'] ?? $field['status'];

        $update = $db->prepare(
            'UPDATE fields SET name = :name, location = :location, size = :size, crop_type = :crop_type, farm_id = :farm_id, status = :status WHERE id = :id'
        );
        $update->execute([
            ':name' => $name,
            ':location' => $location,
            ':size' => $size,
            ':crop_type' => $cropType,
            ':farm_id' => $farmId,
            ':status' => $status,
            ':id' => $id,
        ]);

        self::logAction('Update', 'Field', $id, "Updated field: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM fields WHERE id = :id');
        $stmt->execute([':id' => $id]);
        Response::json(ModelHelper::mapRow($stmt->fetch()));
    }

    public static function deleteField(string $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM fields WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $field = $stmt->fetch();

        if (!$field) {
            Response::error('Field not found', 404);
        }

        $db->prepare('DELETE FROM fields WHERE id = :id')->execute([':id' => $id]);
        self::logAction('Delete', 'Field', $id, "Deleted field: {$field['name']}", AuthMiddleware::user()['email'] ?? 'Unknown');

        Response::json(['message' => 'Field deleted', 'id' => $id]);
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
