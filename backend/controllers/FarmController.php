<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';

class FarmController
{
    public static function getFarms(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT id, name, location, description, status, user_id, created_at, updated_at FROM farms ORDER BY created_at DESC');
        $farms = array_map([ModelHelper::class, 'mapRow'], $stmt->fetchAll());
        Response::json($farms);
    }

    public static function createFarm(): void
    {
        $body = Request::body();
        $name = trim($body['name'] ?? '');
        $location = trim($body['location'] ?? '');
        $description = trim($body['description'] ?? '');
        $status = $body['status'] ?? 'Active';
        $user = AuthMiddleware::user();

        if ($name === '' || $location === '') {
            Response::error('Name and location are required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO farms (name, location, description, status, user_id) VALUES (:name, :location, :description, :status, :user_id)'
        );
        $stmt->execute([
            ':name' => $name,
            ':location' => $location,
            ':description' => $description,
            ':status' => $status,
            ':user_id' => $user['id'],
        ]);

        $farmId = $db->lastInsertId();
        self::logAction('Create', 'Farm', $farmId, "Created farm {$name}", $user['email']);

        $farm = $db->prepare('SELECT * FROM farms WHERE id = :id');
        $farm->execute([':id' => $farmId]);
        $result = ModelHelper::mapRow($farm->fetch());

        Response::json($result, 201);
    }

    public static function updateFarm(string $id): void
    {
        $body = Request::body();
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM farms WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $farm = $stmt->fetch();

        if (!$farm) {
            Response::error('Farm not found', 404);
        }

        $name = trim($body['name'] ?? $farm['name']);
        $location = trim($body['location'] ?? $farm['location']);
        $description = trim($body['description'] ?? $farm['description']);
        $status = $body['status'] ?? $farm['status'];

        $update = $db->prepare(
            'UPDATE farms SET name = :name, location = :location, description = :description, status = :status WHERE id = :id'
        );
        $update->execute([
            ':name' => $name,
            ':location' => $location,
            ':description' => $description,
            ':status' => $status,
            ':id' => $id,
        ]);

        self::logAction('Update', 'Farm', $id, "Updated farm {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM farms WHERE id = :id');
        $stmt->execute([':id' => $id]);
        Response::json(ModelHelper::mapRow($stmt->fetch()));
    }

    public static function deleteFarm(string $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM farms WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $farm = $stmt->fetch();

        if (!$farm) {
            Response::error('Farm not found', 404);
        }

        $db->prepare('DELETE FROM farms WHERE id = :id')->execute([':id' => $id]);
        self::logAction('Delete', 'Farm', $id, "Deleted farm {$farm['name']}", AuthMiddleware::user()['email'] ?? 'Unknown');

        Response::json(['message' => 'Farm removed']);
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
