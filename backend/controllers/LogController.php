<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';

class LogController
{
    public static function getLogs(): void
    {
        $actionType = Request::query('actionType');
        $entity = Request::query('entity');
        $user = Request::query('user');
        $search = Request::query('search');

        $query = 'SELECT id, action_type, entity, entity_id, description, user, timestamp FROM logs WHERE 1=1';
        $params = [];

        if ($actionType) {
            $query .= ' AND action_type = :action_type';
            $params[':action_type'] = $actionType;
        }
        if ($entity) {
            $query .= ' AND entity = :entity';
            $params[':entity'] = $entity;
        }
        if ($user) {
            $query .= ' AND user LIKE :user';
            $params[':user'] = '%' . $user . '%';
        }
        if ($search) {
            $query .= ' AND description LIKE :search';
            $params[':search'] = '%' . $search . '%';
        }

        $query .= ' ORDER BY timestamp DESC LIMIT 1000';
        $stmt = Database::getConnection()->prepare($query);
        $stmt->execute($params);

        $logs = array_map([ModelHelper::class, 'mapRow'], $stmt->fetchAll());
        Response::json($logs);
    }

    public static function createLog(): void
    {
        $body = Request::body();
        $actionType = $body['actionType'] ?? 'System';
        $entity = $body['entity'] ?? '';
        $entityId = $body['entityId'] ?? null;
        $description = $body['description'] ?? '';
        $user = $body['user'] ?? 'System';

        $stmt = Database::getConnection()->prepare(
            'INSERT INTO logs (action_type, entity, entity_id, description, user) VALUES (:actionType, :entity, :entityId, :description, :user)'
        );
        $stmt->execute([
            ':actionType' => $actionType,
            ':entity' => $entity,
            ':entityId' => $entityId,
            ':description' => $description,
            ':user' => $user,
        ]);

        $logId = Database::getConnection()->lastInsertId();
        $stmt = Database::getConnection()->prepare('SELECT * FROM logs WHERE id = :id');
        $stmt->execute([':id' => $logId]);

        Response::json(ModelHelper::mapRow($stmt->fetch()), 201);
    }

    public static function deleteLog(string $id): void
    {
        $stmt = Database::getConnection()->prepare('SELECT id FROM logs WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) {
            Response::error('Log not found', 404);
        }

        Database::getConnection()->prepare('DELETE FROM logs WHERE id = :id')->execute([':id' => $id]);
        Response::json(['message' => 'Log deleted', 'id' => $id]);
    }
}
