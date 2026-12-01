<?php

declare(strict_types=1);

final class FormError extends RuntimeException
{
}

function loyaltyConfig(): array
{
    $path = getenv('LOYALTY_CONFIG') ?: dirname(__DIR__) . '/.env';
    $config = is_readable($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : false;
    if ($config === false || empty($config['DB_NAME']) || empty($config['DB_USER'])) {
        throw new RuntimeException('Complete the database settings in .env.');
    }
    return $config;
}

function db(): PDO
{
    $config = loyaltyConfig();
    $host = $config['DB_HOST'] ?? '127.0.0.1';
    $port = $config['DB_PORT'] ?? '3306';
    return new PDO(
        "mysql:host=$host;port=$port;dbname={$config['DB_NAME']};charset=utf8mb4",
        $config['DB_USER'],
        $config['DB_PASSWORD'] ?? '',
        [PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}

function transaction(PDO $db, callable $operation): mixed
{
    $db->beginTransaction();
    try {
        $result = $operation();
        $db->commit();
        return $result;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function textField(string $value, string $label, int $limit): string
{
    $value = trim($value);
    if (preg_match('/\A[^\p{C}]{1,' . $limit . '}\z/u', $value) !== 1) {
        throw new FormError("$label must be 1 to $limit characters.");
    }
    return $value;
}

function emailAddress(string $email): string
{
    $email = strtolower(trim($email));
    if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new FormError('Enter a valid email address.');
    }
    return $email;
}

function ownerUsername(string $username): string
{
    $username = trim($username);
    if (preg_match('/\A[A-Za-z][A-Za-z0-9_-]{2,39}\z/', $username) !== 1) {
        throw new FormError('Enter a username of 3 to 40 letters, numbers, hyphens or underscores, starting with a letter.');
    }
    return $username;
}

function newPasswordHash(#[\SensitiveParameter] string $password): string
{
    if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new FormError('Choose a password of 10 to 72 bytes.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function createAccount(
    PDO $db,
    string $name,
    string $email,
    string $password,
    string $role = 'customer',
    ?string $username = null
): int
{
    $name = textField($name, 'Name', 80);
    $email = emailAddress($email);
    $username = $role === 'owner' ? ownerUsername($username ?? '') : null;
    $insert = $db->prepare('INSERT INTO accounts (name, email, owner_username, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    try {
        $insert->execute([$name, $email, $username, newPasswordHash($password), $role]);
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new FormError($role === 'owner' ? 'An account already uses that email or username.' : 'An account already uses that email address.');
        }
        throw $error;
    }
    return (int) $db->lastInsertId();
}
