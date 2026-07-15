<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';
require_once __DIR__ . '/../AuthMiddleware.php';

class ChemicalController
{
    public static function getChemicals(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT * FROM chemicals ORDER BY expiry_date ASC');
        $chemicals = array_map([ModelHelper::class, 'mapRow'], $stmt->fetchAll());
        Response::json($chemicals);
    }

    public static function createChemical(): void
    {
        $body = Request::body();
        $name = trim($body['name'] ?? '');
        $type = trim($body['type'] ?? '');
        $quantity = isset($body['quantity']) ? (double) $body['quantity'] : null;
        $unit = trim($body['unit'] ?? '');
        $expiryDate = trim($body['expiryDate'] ?? '');
        $supplier = isset($body['supplier']) ? trim($body['supplier']) : null;
        $hazardLevel = trim($body['hazardLevel'] ?? 'Low');
        $description = isset($body['description']) ? trim($body['description']) : null;

        if ($name === '' || $type === '' || $quantity === null || $unit === '' || $expiryDate === '') {
            Response::error('Name, type, quantity, unit, and expiry date are required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO chemicals (name, type, quantity, unit, expiry_date, supplier, hazard_level, description) VALUES (:name, :type, :quantity, :unit, :expiry_date, :supplier, :hazard_level, :description)');
        $stmt->execute([
            ':name' => $name,
            ':type' => $type,
            ':quantity' => $quantity,
            ':unit' => $unit,
            ':expiry_date' => $expiryDate,
            ':supplier' => $supplier,
            ':hazard_level' => $hazardLevel,
            ':description' => $description,
        ]);

        $chemicalId = $db->lastInsertId();
        self::logAction('Create', 'Chemical', $chemicalId, "Created chemical: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM chemicals WHERE id = :id');
        $stmt->execute([':id' => $chemicalId]);
        Response::json(ModelHelper::mapRow($stmt->fetch()), 201);
    }

    public static function updateChemical(string $id): void
    {
        $body = Request::body();
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM chemicals WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $chemical = $stmt->fetch();

        if (!$chemical) {
            Response::error('Chemical not found', 404);
        }

        $name = isset($body['name']) ? trim($body['name']) : $chemical['name'];
        $type = isset($body['type']) ? trim($body['type']) : $chemical['type'];
        $quantity = isset($body['quantity']) ? (double) $body['quantity'] : (double) $chemical['quantity'];
        $unit = isset($body['unit']) ? trim($body['unit']) : $chemical['unit'];
        $expiryDate = isset($body['expiryDate']) ? trim($body['expiryDate']) : $chemical['expiry_date'];
        $supplier = isset($body['supplier']) ? trim($body['supplier']) : $chemical['supplier'];
        $hazardLevel = isset($body['hazardLevel']) ? trim($body['hazardLevel']) : $chemical['hazard_level'];
        $description = isset($body['description']) ? trim($body['description']) : $chemical['description'];

        $update = $db->prepare('UPDATE chemicals SET name = :name, type = :type, quantity = :quantity, unit = :unit, expiry_date = :expiry_date, supplier = :supplier, hazard_level = :hazard_level, description = :description WHERE id = :id');
        $update->execute([
            ':name' => $name,
            ':type' => $type,
            ':quantity' => $quantity,
            ':unit' => $unit,
            ':expiry_date' => $expiryDate,
            ':supplier' => $supplier,
            ':hazard_level' => $hazardLevel,
            ':description' => $description,
            ':id' => $id,
        ]);

        self::logAction('Update', 'Chemical', $id, "Updated chemical: {$name}", AuthMiddleware::user()['email'] ?? 'Unknown');

        $stmt = $db->prepare('SELECT * FROM chemicals WHERE id = :id');
        $stmt->execute([':id' => $id]);
        Response::json(ModelHelper::mapRow($stmt->fetch()));
    }

    public static function deleteChemical(string $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM chemicals WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $chemical = $stmt->fetch();

        if (!$chemical) {
            Response::error('Chemical not found', 404);
        }

        $db->prepare('DELETE FROM chemicals WHERE id = :id')->execute([':id' => $id]);
        self::logAction('Delete', 'Chemical', $id, "Deleted chemical: {$chemical['name']}", AuthMiddleware::user()['email'] ?? 'Unknown');

        Response::json(['message' => 'Chemical deleted', 'id' => $id]);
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
