#!/usr/bin/env php
<?php
/**
 * scripts/hash_passwords.php
 * One-time migration: hash all plaintext passwords in the users table.
 * Run from project root: php scripts/hash_passwords.php
 *
 * Safe to run multiple times — skips already-hashed passwords.
 */

require_once __DIR__ . '/../config.php';

$pdo = db();
$rows = $pdo->query("SELECT id, password FROM users")->fetchAll();
$hashed = 0;
$skipped = 0;

foreach ($rows as $row) {
    // Already hashed? bcrypt hashes start with $2y$
    if (str_starts_with($row['password'], '$2y$') || str_starts_with($row['password'], '$2b$')) {
        $skipped++;
        continue;
    }
    $newHash = password_hash($row['password'], PASSWORD_BCRYPT, ['cost' => 12]);
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $row['id']]);
    $hashed++;
    echo "  Hashed user id={$row['id']}\n";
}

echo "\nDone. Hashed: $hashed | Already hashed (skipped): $skipped\n";
