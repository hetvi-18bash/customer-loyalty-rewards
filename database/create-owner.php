<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

if ($argc !== 2) {
    fwrite(STDERR, "Usage: php database/create-owner.php your-email@example.com\n");
    exit(1);
}

try {
    $password = bin2hex(random_bytes(12));
    $email = emailAddress($argv[1]);
    createAccount(db(), 'Factory owner', $email, $password, 'owner');
    echo "Owner email: $email\nTemporary demo password: $password\n";
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof FormError ? $error->getMessage() : 'Check the database setup.') . "\n");
    exit(1);
}
