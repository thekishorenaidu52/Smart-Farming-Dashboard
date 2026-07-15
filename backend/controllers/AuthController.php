<?php

require_once __DIR__ . '/../Request.php';
require_once __DIR__ . '/../Response.php';
require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/../JwtHelper.php';
require_once __DIR__ . '/../helpers/ModelHelper.php';

class AuthController
{
    public static function register(): void
    {
        $body = Request::body();
        $name = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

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
            ':role' => 'operator',
            ':status' => 'Active'
        ]);

        $userId = $db->lastInsertId();
        $token = JwtHelper::sign(['id' => $userId], JWT_SECRET);

        Response::json([
            '_id' => (string) $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'operator',
            'token' => $token
        ], 201);
    }

    public static function login(): void
    {
        $body = Request::body();
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if ($email === '' || $password === '') {
            Response::error('Email and password are required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('Invalid email or password', 401);
        }

        if ($user['status'] === 'Disabled') {
            Response::error('Account is disabled. Please contact admin.', 401);
        }

        if (!password_verify($password, $user['password_hash'])) {
            Response::error('Invalid email or password', 401);
        }

        $token = JwtHelper::sign(['id' => $user['id']], JWT_SECRET);
        Response::json([
            '_id' => (string) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'],
            'token' => $token
        ]);
    }

    public static function forgotPassword(): void
    {
        $body = Request::body();
        $email = trim($body['email'] ?? '');
        if ($email === '') {
            Response::error('Email is required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('User not found', 404);
        }

        $resetToken = bin2hex(random_bytes(16));
        $expiresAt = date('Y-m-d H:i:s', time() + 10 * 60);

        $update = $db->prepare(
            'UPDATE users SET reset_password_token = :token, reset_password_expire = :expire WHERE id = :id'
        );
        $update->execute([
            ':token' => $resetToken,
            ':expire' => $expiresAt,
            ':id' => $user['id']
        ]);

        $resetUrl = BASE_URL . '/reset-password/' . $resetToken;
        error_log('=================================================');
        error_log('PASSWORD RESET REQUEST FOR: ' . $email);
        error_log('Reset Token: ' . $resetToken);
        error_log('Reset URL: ' . $resetUrl);
        error_log('=================================================');

        Response::json(['success' => true, 'message' => 'Email sent (check server logs)']);
    }

    public static function resetPassword(): void
    {
        $body = Request::body();
        $token = trim($body['token'] ?? '');
        $password = $body['password'] ?? '';

        if ($token === '' || $password === '') {
            Response::error('Token and password are required', 400);
        }

        $db = Database::getConnection();
        $stmt = $db->prepare(
            'SELECT id FROM users WHERE reset_password_token = :token AND reset_password_expire > NOW()'
        );
        $stmt->execute([':token' => $token]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('Invalid or expired token', 400);
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $update = $db->prepare(
            'UPDATE users SET password_hash = :password_hash, reset_password_token = NULL, reset_password_expire = NULL WHERE id = :id'
        );
        $update->execute([
            ':password_hash' => $passwordHash,
            ':id' => $user['id']
        ]);

        Response::json(['success' => true, 'message' => 'Password updated successfully']);
    }
}
