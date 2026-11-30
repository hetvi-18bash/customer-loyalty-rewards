<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php database/create-owner.php owner-name your-email@example.com\n");
    exit(1);
}

try {
    $password = bin2hex(random_bytes(12));
    $username = ownerUsername($argv[1]);
    $email = emailAddress($argv[2]);
    createAccount(db(), $username, $email, $password, 'owner', $username);
    echo "Owner username: $username\nGenerated password: $password\n";
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof FormError ? $error->getMessage() : 'Check the database setup.') . "\n");
    exit(1);
}
