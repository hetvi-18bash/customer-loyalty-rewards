<?php

declare(strict_types=1);

function startWeb(): void
{
    if (($_SERVER['PATH_INFO'] ?? '') !== '') {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Page not found.');
    }
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    session_start([
        'use_strict_mode' => 1,
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_samesite' => 'Strict',
        'name' => 'box_rewards',
        'cache_limiter' => '',
    ]);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function escape(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function query(string $key): string
{
    return is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
}

function numberField(string $key, string $label, int $min, int $max): int
{
    $value = filter_var(post($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) {
        throw new FormError("$label must be a whole number from $min to $max.");
    }
    return $value;
}

function csrfField(): void
{
    echo '<input type="hidden" name="csrf" value="' . escape($_SESSION['csrf']) . '">';
}

function verifyPost(): void
{
    if (!hash_equals($_SESSION['csrf'], post('csrf'))) {
        throw new FormError('This form has expired. Please try again.');
    }
}

function redirect(string $route): never
{
    session_write_close();
    header("Location: $route", true, 303);
    exit;
}

function currentAccount(PDO $db): ?array
{
    if (!isset($_SESSION['account_id'])) {
        return null;
    }
    $lookup = $db->prepare('SELECT id, name, role, password_hash FROM accounts WHERE id = ?');
    $lookup->execute([$_SESSION['account_id']]);
    $account = $lookup->fetch();
    if ($account === false) {
        return null;
    }
    $version = $_SESSION['auth_version'] ?? $_SESSION['owner_auth'] ?? '';
    if (!hash_equals(hash('sha256', $account['password_hash']), $version)) {
        unset($_SESSION['account_id'], $_SESSION['owner_auth'], $_SESSION['auth_version']);
        return null;
    }
    unset($account['password_hash']);
    return $account;
}

function authenticate(PDO $db, string $requiredRole): void
{
    $action = post('action');
    if ($requiredRole === 'customer' && $action === 'register') {
        $accountId = createAccount($db, post('name'), post('email'), post('password'));
    } elseif ($requiredRole === 'customer' && $action === 'reset') {
        $accountId = resetCustomerPassword($db, post('email'), post('reset_code'), post('password'));
    } elseif ($action === 'login') {
        if ($requiredRole === 'owner') {
            $identifier = ownerUsername(post('username'));
            $lookup = $db->prepare("SELECT id, password_hash FROM accounts WHERE owner_username = ? AND role = 'owner'");
        } else {
            $identifier = emailAddress(post('email'));
            $lookup = $db->prepare("SELECT id, password_hash FROM accounts WHERE email = ? AND role = 'customer'");
        }
        $lookup->execute([$identifier]);
        $account = $lookup->fetch();
        $password = post('password');
        if (strlen($password) > 72 || str_contains($password, "\0")
            || $account === false || !password_verify($password, $account['password_hash'])) {
            throw new FormError($requiredRole === 'owner'
                ? 'The username or password did not match.'
                : 'The email or password did not match.');
        }
        $accountId = (int) $account['id'];
    } else {
        throw new FormError('Select a valid action.');
    }
    $lookup = $db->prepare('SELECT password_hash FROM accounts WHERE id = ?');
    $lookup->execute([$accountId]);
    $hash = $lookup->fetchColumn();
    if ($hash === false) {
        throw new FormError('Please sign in again.');
    }
    if ($action === 'login' && !hash_equals($hash, $account['password_hash'])) {
        throw new FormError('Please sign in again.');
    }
    $pending = $_SESSION['pending_box_code'] ?? null;
    session_regenerate_id(true);
    $_SESSION = ['account_id' => $accountId, 'auth_version' => hash('sha256', $hash)];
    if ($pending !== null && $requiredRole === 'customer') {
        $_SESSION['pending_box_code'] = $pending;
    }
}

function factoryAccount(PDO $db): array
{
    $account = currentAccount($db);
    if ($account === null) {
        redirect('owner.php');
    }
    if ($account['role'] !== 'owner') {
        http_response_code(403);
        exit('Factory access only.');
    }
    return $account;
}

function logout(string $route): never
{
    session_regenerate_id(true);
    $_SESSION = [];
    redirect($route);
}

function finishAction(string $route, string $message): never
{
    $_SESSION['notice'] = $message;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    redirect($route);
}

function readNotice(): ?string
{
    $message = $_SESSION['notice'] ?? null;
    unset($_SESSION['notice']);
    return $message;
}

function showFeedback(?string $error, ?string $notice = null): void
{
    if ($error !== null) {
        echo '<p class="message error" role="alert">' . escape($error) . '</p>';
    } elseif ($notice !== null) {
        echo '<p class="message success" role="status">' . escape($notice) . '</p>';
    }
}

function logFailure(Throwable $error): void
{
    http_response_code(503);
    error_log('Box Rewards: ' . $error->getMessage());
}
