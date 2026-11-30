<?php

declare(strict_types=1);

const CLAIM_LIMIT = 8;

function issueBatch(PDO $db, int $productId, int $quantity): array
{
    if ($quantity < 1 || $quantity > 25) {
        throw new FormError('Choose between 1 and 25 codes.');
    }
    return transaction($db, function () use ($db, $productId, $quantity) {
        $lookup = $db->prepare('SELECT points FROM products WHERE id = ?');
        $lookup->execute([$productId]);
        $points = $lookup->fetchColumn();
        if ($points === false) {
            throw new FormError('Select an existing product.');
        }
        $batch = $db->prepare('INSERT INTO code_batches (product_id, quantity) VALUES (?, ?)');
        $batch->execute([$productId, $quantity]);
        $batchId = (int) $db->lastInsertId();
        $insert = $db->prepare('INSERT INTO box_codes (batch_id, code_hash, suffix, points) VALUES (?, ?, ?, ?)');
        $codes = [];
        for ($i = 0; $i < $quantity; $i++) {
            $code = strtoupper(bin2hex(random_bytes(10)));
            $insert->execute([$batchId, hash('sha256', $code), substr($code, -4), $points]);
            $codes[] = implode('-', str_split($code, 5));
        }
        return ['id' => $batchId, 'codes' => $codes];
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
    $code = strlen($input) <= 50 ? strtoupper(preg_replace('/[\s-]+/', '', $input)) : '';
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
    $lookup = $db->prepare('SELECT COALESCE(SUM(delta), 0) FROM point_ledger WHERE account_id = ?');
    $lookup->execute([$accountId]);
    return (int) $lookup->fetchColumn();
}

function redeemReward(PDO $db, int $accountId, int $rewardId, int $expectedCost): void
{
    transaction($db, function () use ($db, $accountId, $rewardId, $expectedCost) {
        lockCustomer($db, $accountId);
        $lookup = $db->prepare('SELECT id, cost, stock, active FROM rewards WHERE id = ? FOR UPDATE');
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
        $create = $db->prepare('INSERT INTO redemptions (account_id, reward_id, cost) VALUES (?, ?, ?)');
        $create->execute([$accountId, $rewardId, $cost]);
        $redemptionId = (int) $db->lastInsertId();
        $entry = $db->prepare('INSERT INTO point_ledger (account_id, delta, redemption_id) VALUES (?, ?, ?)');
        $entry->execute([$accountId, -$cost, $redemptionId]);
    });
}
