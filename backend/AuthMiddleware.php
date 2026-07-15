<?php

require_once __DIR__ . '/JwtHelper.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Request.php';
require_once __DIR__ . '/Response.php';

class AuthMiddleware
{
    private static ?array $user = null;

    public static function protect(): void
    {
        $authorization = Request::getAuthorizationHeader();
        if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
            Response::error('Not authorized, no token', 401);
        }

        $token = trim(str_replace('Bearer', '', $authorization));
        try {
            $payload = JwtHelper::verify($token, JWT_SECRET);
        } catch (RuntimeException $ex) {
            Response::error($ex->getMessage(), 401);
        }

        $userId = $payload['id'] ?? null;
        if (!$userId) {
            Response::error('Not authorized, token failed', 401);
        }

        self::$user = self::findUserById($userId);
        if (!self::$user) {
            Response::error('Not authorized, user not found', 401);
        }
    }

    public static function admin(): void
    {
        if (self::$user === null) {
            self::protect();
        }

        if (!isset(self::$user['role']) || self::$user['role'] !== 'admin') {
            Response::error('Not authorized as an admin', 401);
        }
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    private static function findUserById($id): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, name, email, role, status FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }
}
