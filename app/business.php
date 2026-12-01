<?php

declare(strict_types=1);

function paise(string $amount): ?int
{
    $amount = trim($amount);
    if ($amount === '') {
        return null;
    }
    if (preg_match('/\A[0-9]{1,7}(?:\.[0-9]{1,2})?\z/', $amount) !== 1) {
        throw new FormError('Enter a rupee amount up to 9999999.99 with at most two decimal places.');
    }
    [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
    return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
}

function rupees(int $value): string
{
    $absolute = abs($value);
    return ($value < 0 ? '−' : '') . '₹' . number_format(intdiv($absolute, 100)) . '.' . str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
}

function adjustWallet(PDO $db, int $accountId, int $ownerId, int $delta, string $reason): void
{
    if ($delta === 0 || abs($delta) > 10000) {
        throw new FormError('Enter a points correction between −10,000 and 10,000, excluding zero.');
    }
    $reason = textField($reason, 'Reason', 160);
    transaction($db, function () use ($db, $accountId, $ownerId, $delta, $reason) {
        lockCustomer($db, $accountId);
        if (pointsBalance($db, $accountId) + $delta < 0) {
            throw new FormError('This correction would make the wallet negative.');
        }
        $insert = $db->prepare('INSERT INTO wallet_adjustments (account_id, owner_id, delta, reason) VALUES (?, ?, ?, ?)');
        $insert->execute([$accountId, $ownerId, $delta, $reason]);
    });
}

function issuePasswordReset(PDO $db, int $accountId): string
{
    return transaction($db, function () use ($db, $accountId) {
        lockCustomer($db, $accountId);
        $token = strtoupper(bin2hex(random_bytes(10)));
        $save = $db->prepare(
            'INSERT INTO password_resets (account_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)
             ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), used_at = NULL'
        );
        $save->execute([$accountId, hash('sha256', $token)]);
        return implode('-', str_split($token, 5));
    });
}

function resetCustomerPassword(PDO $db, string $email, string $input, #[\SensitiveParameter] string $password): int
{
    $email = emailAddress($email);
    $token = normalizeBoxCode($input);
    $invalid = 'The reset code is invalid or expired.';
    if (preg_match('/\A[A-F0-9]{20}\z/', $token) !== 1) {
        throw new FormError($invalid);
    }
    return transaction($db, function () use ($db, $email, $token, $invalid, $password) {
        $findAccount = $db->prepare("SELECT id FROM accounts WHERE email = ? AND role = 'customer' FOR UPDATE");
        $findAccount->execute([$email]);
        $accountId = $findAccount->fetchColumn();
        if ($accountId === false) {
            throw new FormError($invalid);
        }
        $findReset = $db->prepare(
            'SELECT account_id FROM password_resets WHERE account_id = ? AND token_hash = ?
             AND expires_at > NOW() AND used_at IS NULL FOR UPDATE'
        );
        $findReset->execute([$accountId, hash('sha256', $token)]);
        if ($findReset->fetchColumn() === false) {
            throw new FormError($invalid);
        }
        $save = $db->prepare('UPDATE accounts SET password_hash = ? WHERE id = ?');
        $save->execute([newPasswordHash($password), $accountId]);
        $used = $db->prepare('UPDATE password_resets SET used_at = NOW() WHERE account_id = ?');
        $used->execute([$accountId]);
        return (int) $accountId;
    });
}

function rewardBudget(PDO $db, string $month): array
{
    $nextMonth = (new DateTimeImmutable($month))->modify('+1 month')->format('Y-m-d');
    $query = $db->prepare(
        'SELECT (SELECT amount_paise FROM reward_budgets WHERE month_start = ?) AS budget,
                COALESCE(SUM(CASE WHEN fulfilled_at IS NOT NULL THEN unit_cost_paise END), 0) AS fulfilled,
                COALESCE(SUM(CASE WHEN fulfilled_at IS NULL THEN unit_cost_paise END), 0) AS pending,
                COALESCE(SUM(unit_cost_paise IS NULL), 0) AS unknown
         FROM redemptions WHERE created_at >= ? AND created_at < ?'
    );
    $query->execute([$month, $month, $nextMonth]);
    return $query->fetch();
}
