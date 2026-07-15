<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';
require_once __DIR__ . '/../AuthMiddleware.php';

class RuleController
{
    public static function getRules(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT id, name, condition_field, operator, condition_value, action, duration, mode, status, created_at, updated_at FROM rules ORDER BY created_at DESC');
        $rules = array_map([ModelHelper::class, 'mapRow'], $stmt->fetchAll());
        Response::json($rules);
    }

    public static function createRule(): void
    {
        $body = Request::body();
        $name = trim($body['name'] ?? '');
        $conditionField = trim($body['conditionField'] ?? '');
        $operator = trim($body['operator'] ?? '');
        $conditionValue = $body['conditionValue'] ?? null;
        $action = trim($body['action'] ?? '');
        $duration = $body['duration'] ?? null;
        $mode = $body['mode'] ?? 'Manual';
        $status = $body['status'] ?? 'Active';

        if ($name === '' || $conditionField === '' || $operator === '' || $conditionValue === null || $action === '') {
            Response::error('Name, condition field, operator, condition value, and action are required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO rules (name, condition_field, operator, condition_value, action, duration, mode, status) VALUES (:name, :condition_field, :operator, :condition_value, :action, :duration, :mode, :status)'
        );
        $stmt->execute([
            ':name' => $name,
            ':condition_field' => $conditionField,
            ':operator' => $operator,
            ':condition_value' => $conditionValue,
            ':action' => $action,
            ':duration' => $duration,
            ':mode' => $mode,
            ':status' => $status,
        ]);

        $ruleId = $db->lastInsertId();
        self::logAction('Create', 'Rule', $ruleId, "Created rule: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM rules WHERE id = :id');
        $stmt->execute([':id' => $ruleId]);
        Response::json(ModelHelper::mapRow($stmt->fetch()), 201);
    }

    public static function updateRule(string $id): void
    {
        $body = Request::body();
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM rules WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $rule = $stmt->fetch();

        if (!$rule) {
            Response::error('Rule not found', 404);
        }

        $name = trim($body['name'] ?? $rule['name']);
        $conditionField = trim($body['conditionField'] ?? $rule['condition_field']);
        $operator = trim($body['operator'] ?? $rule['operator']);
        $conditionValue = $body['conditionValue'] ?? $rule['condition_value'];
        $action = trim($body['action'] ?? $rule['action']);
        $duration = $body['duration'] ?? $rule['duration'];
        $mode = $body['mode'] ?? $rule['mode'];
        $status = $body['status'] ?? $rule['status'];

        $update = $db->prepare(
            'UPDATE rules SET name = :name, condition_field = :condition_field, operator = :operator, condition_value = :condition_value, action = :action, duration = :duration, mode = :mode, status = :status WHERE id = :id'
        );
        $update->execute([
            ':name' => $name,
            ':condition_field' => $conditionField,
            ':operator' => $operator,
            ':condition_value' => $conditionValue,
            ':action' => $action,
            ':duration' => $duration,
            ':mode' => $mode,
            ':status' => $status,
            ':id' => $id,
        ]);

        self::logAction('Update', 'Rule', $id, "Updated rule: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM rules WHERE id = :id');
        $stmt->execute([':id' => $id]);
        Response::json(ModelHelper::mapRow($stmt->fetch()));
    }

    public static function deleteRule(string $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM rules WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $rule = $stmt->fetch();

        if (!$rule) {
            Response::error('Rule not found', 404);
        }

        $db->prepare('DELETE FROM rules WHERE id = :id')->execute([':id' => $id]);
        self::logAction('Delete', 'Rule', $id, "Deleted rule: {$rule['name']}", AuthMiddleware::user()['email'] ?? 'Unknown');

        Response::json(['message' => 'Rule deleted', 'id' => $id]);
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
