<?php

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/JwtHelper.php';

function hashPassword(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT);
}

$db = Database::getConnection();

$users = [
    [
        'name' => 'Admin User',
        'email' => 'admin@smartfarm.com',
        'password' => 'password123',
        'role' => 'admin',
        'status' => 'Active'
    ],
    [
        'name' => 'Admin User',
        'email' => 'hanu@farm.com',
        'password' => 'hanu8888',
        'role' => 'admin',
        'status' => 'Active'
    ]
];

foreach ($users as $user) {
    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email');
    $stmt->execute([':email' => $user['email']]);
    $exists = $stmt->fetch();
    if ($exists) {
        echo "User {$user['email']} already exists.\n";
        continue;
    }

    $insert = $db->prepare(
        'INSERT INTO users (name, email, password_hash, role, status) VALUES (:name, :email, :password_hash, :role, :status)'
    );
    $insert->execute([
        ':name' => $user['name'],
        ':email' => $user['email'],
        ':password_hash' => hashPassword($user['password']),
        ':role' => $user['role'],
        ':status' => $user['status']
    ]);
    echo "Seeded user {$user['email']}\n";
}

echo "Seeding complete.\n";
