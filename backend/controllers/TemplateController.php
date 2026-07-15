<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';
require_once __DIR__ . '/../AuthMiddleware.php';

class TemplateController
{
    public static function getTemplates(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT * FROM templates ORDER BY created_at DESC');
        $templates = array_map([ModelHelper::class, 'mapRow'], $stmt->fetchAll());
        Response::json($templates);
    }

    public static function createTemplate(): void
    {
        $body = Request::body();
        $name = trim($body['name'] ?? '');
        $description = trim($body['description'] ?? '');

        if ($name === '') {
            Response::error('Template name is required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO templates (name, description) VALUES (:name, :description)');
        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
        ]);

        $templateId = $db->lastInsertId();
        self::logAction('Create', 'Template', $templateId, "Created template: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM templates WHERE id = :id');
        $stmt->execute([':id' => $templateId]);
        Response::json(ModelHelper::mapRow($stmt->fetch()), 201);
    }

    public static function updateTemplate(string $id): void
    {
        $body = Request::body();
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM templates WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $template = $stmt->fetch();

        if (!$template) {
            Response::error('Template not found', 404);
        }

        $name = trim($body['name'] ?? $template['name']);
        $description = trim($body['description'] ?? $template['description']);

        $update = $db->prepare('UPDATE templates SET name = :name, description = :description WHERE id = :id');
        $update->execute([
            ':name' => $name,
            ':description' => $description,
            ':id' => $id,
        ]);

        self::logAction('Update', 'Template', $id, "Updated template: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM templates WHERE id = :id');
        $stmt->execute([':id' => $id]);
        Response::json(ModelHelper::mapRow($stmt->fetch()));
    }

    public static function deleteTemplate(string $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM templates WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $template = $stmt->fetch();

        if (!$template) {
            Response::error('Template not found', 404);
        }

        $db->prepare('DELETE FROM templates WHERE id = :id')->execute([':id' => $id]);
        self::logAction('Delete', 'Template', $id, "Deleted template: {$template['name']}", AuthMiddleware::user()['email'] ?? 'Unknown');

        Response::json(['message' => 'Template deleted', 'id' => $id]);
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
