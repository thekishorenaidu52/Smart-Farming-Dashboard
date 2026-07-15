<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../JwtHelper.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';

class UserController
{
    public static function getUsers(): void
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT id, name, email, role, status, created_at, updated_at FROM users ORDER BY created_at DESC');
        $users = array_map([ModelHelper::class, 'mapRow'], $stmt->fetchAll());
        Response::json($users);
    }

    public static function createUser(): void
    {
        $body = Request::body();
        $name = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';
        $role = $body['role'] ?? 'operator';
        $status = $body['status'] ?? 'Active';

        if ($name === '' || $email === '' || $password === '') {
            Response::error('Name, email, and password are required', 400);
        }

        $db = Database::getConnection();
        $existing = $db->prepare('SELECT id FROM users WHERE email = :email');
        $existing->execute([':email' => $email]);
        if ($existing->fetch()) {
            Response::error('User already exists', 400);
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare(
            'INSERT INTO users (name, email, password_hash, role, status) VALUES (:name, :email, :password_hash, :role, :status)'
        );
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':role' => $role,
            ':status' => $status
        ]);

        $userId = $db->lastInsertId();
        self::logAction('Create', 'User', $userId, "Created user {$name} ({$role})", AuthMiddleware::user()['email'] ?? 'System');

        Response::json([
            '_id' => (string) $userId,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => $status
        ], 201);
    }

    public static function updateProfile(): void
    {
        $currentUser = AuthMiddleware::user();
        if (!$currentUser) {
            Response::error('Not authorized', 401);
        }

        $body = Request::body();
        $name = trim($body['name'] ?? $currentUser['name']);
        $email = trim($body['email'] ?? $currentUser['email']);
        $sql = 'UPDATE users SET name = :name, email = :email';
        $params = [':name' => $name, ':email' => $email, ':id' => $currentUser['id']];

        if (!empty($body['password'])) {
            $sql .= ', password_hash = :password_hash';
            $params[':password_hash'] = password_hash($body['password'], PASSWORD_BCRYPT);
        }

        $sql .= ' WHERE id = :id';
        Database::getConnection()->prepare($sql)->execute($params);

        $token = JwtHelper::sign(['id' => $currentUser['id']], JWT_SECRET);
        self::logAction('Update', 'User', $currentUser['id'], 'User updated own profile', $email);

        Response::json([
            '_id' => (string) $currentUser['id'],
            'name' => $name,
            'email' => $email,
            'role' => $currentUser['role'],
            'status' => $currentUser['status'],
            'token' => $token
        ]);
    }

    public static function updateUser(string $id): void
    {
        $body = Request::body();
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, name, email, role, status FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('User not found', 404);
        }

        $name = trim($body['name'] ?? $user['name']);
        $email = trim($body['email'] ?? $user['email']);
        $role = $body['role'] ?? $user['role'];
        $status = $body['status'] ?? $user['status'];

        $sql = 'UPDATE users SET name = :name, email = :email, role = :role, status = :status';
        $params = [
            ':name' => $name,
            ':email' => $email,
            ':role' => $role,
            ':status' => $status,
            ':id' => $id
        ];

        if (!empty($body['password'])) {
            $sql .= ', password_hash = :password_hash';
            $params[':password_hash'] = password_hash($body['password'], PASSWORD_BCRYPT);
        }

        $sql .= ' WHERE id = :id';
        $db->prepare($sql)->execute($params);

        self::logAction('Update', 'User', $id, "Updated user {$name}", AuthMiddleware::user()['email'] ?? 'System');

        Response::json([
            '_id' => (string) $id,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => $status
        ]);
    }

    public static function deleteUser(string $id): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, name FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('User not found', 404);
        }

        $db->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $id]);
        self::logAction('Delete', 'User', $id, "Deleted user {$user['name']}", AuthMiddleware::user()['email'] ?? 'System');

        Response::json(['message' => 'User removed']);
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
