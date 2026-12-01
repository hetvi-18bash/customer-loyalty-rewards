<?php

declare(strict_types=1);

const CLAIM_LIMIT = 8;

function boxCodeKey(): string
{
    $key = loyaltyConfig()['BOX_CODE_KEY'] ?? '';
    if (!extension_loaded('sodium') || preg_match('/\A[0-9a-fA-F]{64}\z/', $key) !== 1) {
        throw new FormError('Enable Sodium in PHP and set BOX_CODE_KEY to a 64-character hexadecimal key.');
    }
    return hex2bin($key);
}

function encryptBoxCode(string $code, #[\SensitiveParameter] string $key): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($code, $nonce, $key));
}

function fullBoxCode(string $encrypted, string $hash, #[\SensitiveParameter] string $key): ?string
{
    $data = base64_decode($encrypted, true);
    if ($data === false || strlen($data) !== SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES + 20) {
        return null;
    }
    $code = sodium_crypto_secretbox_open(
        substr($data, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
        substr($data, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
        $key
    );
    if ($code === false || !hash_equals($hash, hash('sha256', $code))) {
        return null;
    }
    return implode('-', str_split($code, 5));
}

function normalizeBoxCode(string $input): string
{
    return strlen($input) <= 50 ? strtoupper(preg_replace('/[\s-]+/', '', $input)) : '';
}

function issueBatch(PDO $db, int $productId, int $quantity, ?string $lotNumber = null): array
{
    if ($quantity < 1 || $quantity > 25) {
        throw new FormError('Choose between 1 and 25 codes.');
    }
    $key = boxCodeKey();
    return transaction($db, function () use ($db, $productId, $quantity, $key, $lotNumber) {
        $lookup = $db->prepare('SELECT points FROM products WHERE id = ?');
        $lookup->execute([$productId]);
        $points = $lookup->fetchColumn();
        if ($points === false) {
            throw new FormError('Select an existing product.');
        }
        $batch = $db->prepare('INSERT INTO code_batches (product_id, quantity, lot_number) VALUES (?, ?, ?)');
        $batch->execute([$productId, $quantity, $lotNumber]);
        $batchId = (int) $db->lastInsertId();
        $insert = $db->prepare('INSERT INTO box_codes (batch_id, code_hash, suffix, points, encrypted_code) VALUES (?, ?, ?, ?, ?)');
        $codes = [];
        for ($i = 0; $i < $quantity; $i++) {
            $code = strtoupper(bin2hex(random_bytes(10)));
            $insert->execute([$batchId, hash('sha256', $code), substr($code, -4), $points, encryptBoxCode($code, $key)]);
            $codes[] = implode('-', str_split($code, 5));
        }
        return ['id' => $batchId, 'codes' => $codes];
    });
}

function restoreBoxCodes(PDO $db, string $input): int
{
    $lines = strlen($input) <= 4000 ? preg_split('/\R/', trim($input), -1, PREG_SPLIT_NO_EMPTY) : [];
    if ($lines === [] || count($lines) > 50) {
        throw new FormError('Enter 1 to 50 original box codes, one per line.');
    }
    $codes = [];
    foreach ($lines as $line) {
        $code = normalizeBoxCode($line);
        if (preg_match('/\A[A-F0-9]{20}\z/', $code) !== 1) {
            throw new FormError('Each line must contain one complete box code.');
        }
        $codes[hash('sha256', $code)] = $code;
    }
    ksort($codes);
    $key = boxCodeKey();
    return transaction($db, function () use ($db, $codes, $key) {
        $lookup = $db->prepare('SELECT id, encrypted_code FROM box_codes WHERE code_hash = ? FOR UPDATE');
        $save = $db->prepare('UPDATE box_codes SET encrypted_code = ? WHERE id = ?');
        $restored = 0;
        foreach ($codes as $hash => $code) {
            $lookup->execute([$hash]);
            $row = $lookup->fetch();
            if ($row === false) {
                throw new FormError('One or more codes did not match an issued box code. No codes were restored.');
            }
            if ($row['encrypted_code'] === null) {
                $save->execute([encryptBoxCode($code, $key), $row['id']]);
                $restored++;
            }
        }
        return $restored;
    });
}

function lockCustomer(PDO $db, int $accountId): array
{
    $lookup = $db->prepare(
        "SELECT IF(claim_window >= NOW() - INTERVAL 15 MINUTE, claim_attempts, 0) AS attempts
         FROM accounts WHERE id = ? AND role = 'customer' FOR UPDATE"
    );
    $lookup->execute([$accountId]);
    $customer = $lookup->fetch();
    if ($customer === false) {
        throw new FormError('Sign in as a customer to continue.');
    }
    return $customer;
}

function claimBox(PDO $db, int $accountId, string $input): int
{
    $code = normalizeBoxCode($input);
    $result = transaction($db, function () use ($db, $accountId, $code) {
        $attempts = (int) lockCustomer($db, $accountId)['attempts'];
        if ($attempts >= CLAIM_LIMIT) {
            return 'Claim limit reached. Try again after the 15-minute window.';
        }
        $counter = $db->prepare(
            'UPDATE accounts SET claim_window = IF(? = 0, NOW(), claim_window), claim_attempts = ? WHERE id = ?'
        );
        $counter->execute([$attempts, $attempts + 1, $accountId]);
        $invalid = 'This code is invalid or has already been used.';
        if (preg_match('/\A[A-F0-9]{20}\z/', $code) !== 1) {
            return $invalid;
        }
        $lookup = $db->prepare(
            'SELECT id, points FROM box_codes
             WHERE code_hash = ? AND claimed_at IS NULL AND revoked_at IS NULL FOR UPDATE'
        );
        $lookup->execute([hash('sha256', $code)]);
        $record = $lookup->fetch();
        if ($record === false) {
            return $invalid;
        }
        $claim = $db->prepare('UPDATE box_codes SET claimed_by = ?, claimed_at = NOW() WHERE id = ?');
        $claim->execute([$accountId, $record['id']]);
        $entry = $db->prepare('INSERT INTO point_ledger (account_id, delta, code_id) VALUES (?, ?, ?)');
        $entry->execute([$accountId, $record['points'], $record['id']]);
        return (int) $record['points'];
    });
    if (is_string($result)) {
        throw new FormError($result);
    }
    return $result;
}

function pointsBalance(PDO $db, int $accountId): int
{
    $lookup = $db->prepare(
        'SELECT (SELECT COALESCE(SUM(delta), 0) FROM point_ledger WHERE account_id = ?)
              + (SELECT COALESCE(SUM(delta), 0) FROM wallet_adjustments WHERE account_id = ?)'
    );
    $lookup->execute([$accountId, $accountId]);
    return (int) $lookup->fetchColumn();
}

function redeemReward(PDO $db, int $accountId, int $rewardId, int $expectedCost): void
{
    transaction($db, function () use ($db, $accountId, $rewardId, $expectedCost) {
        lockCustomer($db, $accountId);
        $lookup = $db->prepare('SELECT id, cost, stock, active, unit_cost_paise FROM rewards WHERE id = ? FOR UPDATE');
        $lookup->execute([$rewardId]);
        $reward = $lookup->fetch();
        if ($reward === false || !(bool) $reward['active'] || (int) $reward['stock'] < 1) {
            throw new FormError('This reward is unavailable.');
        }
        $cost = (int) $reward['cost'];
        if ($cost !== $expectedCost) {
            throw new FormError('The point cost changed. Review the new price before redeeming.');
        }
        if (pointsBalance($db, $accountId) < $cost) {
            throw new FormError('You do not have enough points for this reward.');
        }
        $reserve = $db->prepare('UPDATE rewards SET stock = stock - 1 WHERE id = ?');
        $reserve->execute([$rewardId]);
        $create = $db->prepare(
            'INSERT INTO redemptions (account_id, reward_id, cost, unit_cost_paise, pickup_ref) VALUES (?, ?, ?, ?, ?)'
        );
        $create->execute([$accountId, $rewardId, $cost, $reward['unit_cost_paise'], strtoupper(bin2hex(random_bytes(6)))]);
        $redemptionId = (int) $db->lastInsertId();
        $entry = $db->prepare('INSERT INTO point_ledger (account_id, delta, redemption_id) VALUES (?, ?, ?)');
        $entry->execute([$accountId, -$cost, $redemptionId]);
    });
}
