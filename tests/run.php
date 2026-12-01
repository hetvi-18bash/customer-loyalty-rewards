<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/rewards.php';
require __DIR__ . '/../app/business.php';

function check(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException("Failed: $label");
    }
    echo "PASS $label\n";
}

function expectRejection(callable $operation, string $fragment, string $label): void
{
    try {
        $operation();
    } catch (FormError $error) {
        check(str_contains($error->getMessage(), $fragment), $label);
        return;
    }
    check(false, $label);
}

$db = db();
$database = $db->query('SELECT DATABASE()')->fetchColumn();
if (!preg_match('/\Acustomer_loyalty_rewards_test(?:_[a-f0-9]{8})?\z/', $database)) {
    throw new RuntimeException('Use a dedicated customer_loyalty_rewards_test database.');
}
$tables = ['point_ledger', 'redemptions', 'rewards', 'box_codes', 'code_batches', 'products', 'wallet_adjustments', 'password_resets', 'reward_budgets', 'accounts'];
foreach ($tables as $table) {
    if ((int) $db->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== 0) {
        throw new RuntimeException('The test database must start empty.');
    }
}

try {
    $password = bin2hex(random_bytes(10));
    $first = createAccount($db, 'First customer', 'first@example.test', $password);
    $second = createAccount($db, 'Second customer', 'second@example.test', $password);
    $account = $db->query("SELECT role, password_hash FROM accounts WHERE email = 'first@example.test'")->fetch();
    check($account['role'] === 'customer' && password_verify($password, $account['password_hash'])
        && $password !== $account['password_hash'], 'Registration stores a password hash and creates a customer');
    $ownerId = createAccount($db, 'Test owner', 'owner@example.test', $password, 'owner', 'TestOwner');
    $owner = $db->query("SELECT id, role FROM accounts WHERE owner_username = 'testowner'")->fetch();
    check($owner['id'] === $ownerId && $owner['role'] === 'owner', 'Factory owner can be identified by a case-insensitive username');
    expectRejection(
        fn () => createAccount($db, 'Other owner', 'other-owner@example.test', $password, 'owner', 'TESTOWNER'),
        'username',
        'Owner usernames are unique regardless of capitalization'
    );

    $db->exec("INSERT INTO products (name, points) VALUES ('Demo product', 100)");
    $product = (int) $db->lastInsertId();
    $batch = issueBatch($db, $product, 4, 'LOT-42');
    [$code, $voided, $other, $backup] = $batch['codes'];
    check(count(array_unique($batch['codes'])) === 4 && preg_match('/\A[A-F0-9]{5}(?:-[A-F0-9]{5}){3}\z/', $code) === 1,
        'Issuance creates unique printable codes');
    check($db->query('SELECT lot_number FROM code_batches')->fetchColumn() === 'LOT-42', 'Batch keeps the factory lot number');
    $record = $db->query('SELECT code_hash, encrypted_code FROM box_codes ORDER BY id LIMIT 1')->fetch();
    $key = boxCodeKey();
    check($record['code_hash'] === hash('sha256', normalizeBoxCode($code))
        && strlen($record['encrypted_code']) === 80 && !str_contains($record['encrypted_code'], normalizeBoxCode($code)),
        'Database stores a hash and encrypted copy of the full code');
    check(fullBoxCode($record['encrypted_code'], $record['code_hash'], $key) === $code,
        'The owner can retrieve the complete formatted code');
    check(fullBoxCode($record['encrypted_code'], hash('sha256', normalizeBoxCode($other)), $key) === null,
        'An encrypted code cannot be displayed against the wrong box');
    check(claimBox($db, $first, strtolower($code)) === 100 && pointsBalance($db, $first) === 100,
        'Valid code credits the points wallet');
    expectRejection(fn () => claimBox($db, $second, $code), 'already been used', 'A second customer cannot reuse the code');
    check(pointsBalance($db, $second) === 0, 'Rejected reuse creates no points');

    $legacy = $db->prepare('UPDATE box_codes SET encrypted_code = NULL WHERE code_hash = ?');
    $legacy->execute([$record['code_hash']]);
    expectRejection(
        fn () => restoreBoxCodes($db, $code . "\n" . str_repeat('0', 20)),
        'No codes were restored',
        'Restoration rejects a batch containing an unrecognized code'
    );
    check($db->query('SELECT encrypted_code FROM box_codes ORDER BY id LIMIT 1')->fetchColumn() === null,
        'A failed restoration leaves the code unchanged');
    check(restoreBoxCodes($db, $code) === 1 && restoreBoxCodes($db, $code) === 0,
        'An original can restore a legacy code once');
    check((int) $db->query('SELECT claimed_by FROM box_codes ORDER BY id LIMIT 1')->fetchColumn() === $first,
        'Restoration preserves who claimed the code');

    $void = $db->prepare('UPDATE box_codes SET revoked_at = NOW() WHERE code_hash = ?');
    $void->execute([hash('sha256', str_replace('-', '', $voided))]);
    expectRejection(fn () => claimBox($db, $first, $voided), 'invalid', 'A voided code cannot be claimed');

    for ($i = 1; $i < CLAIM_LIMIT; $i++) {
        try {
            claimBox($db, $second, 'not-a-code');
        } catch (FormError) {
            // Invalid claims must still use an attempt.
        }
    }
    expectRejection(fn () => claimBox($db, $second, $other), 'Claim limit', 'Failed claims count toward the persistent claim limit');
    $reset = $db->prepare('UPDATE accounts SET claim_window = NOW() - INTERVAL 16 MINUTE WHERE id = ?');
    $reset->execute([$second]);
    check(claimBox($db, $second, $other) === 100, 'The claim limit resets after its window');

    $db->exec("INSERT INTO rewards (name, cost, stock, unit_cost_paise) VALUES ('Demo reward', 70, 1, 12000)");
    $reward = (int) $db->lastInsertId();
    expectRejection(fn () => redeemReward($db, $first, $reward, 60), 'cost changed', 'A stale screen cannot approve a higher price');
    check((int) $db->query('SELECT stock FROM rewards')->fetchColumn() === 1
        && pointsBalance($db, $first) === 100, 'A failed redemption changes neither stock nor points');
    redeemReward($db, $first, $reward, 70);
    check((int) $db->query('SELECT stock FROM rewards')->fetchColumn() === 0
        && pointsBalance($db, $first) === 30
        && (int) $db->query('SELECT COUNT(*) FROM redemptions WHERE fulfilled_at IS NULL')->fetchColumn() === 1,
        'Redemption deducts points, reserves stock, and creates one pending request');
    expectRejection(fn () => redeemReward($db, $second, $reward, 70), 'unavailable', 'The last item cannot be redeemed twice');
    check(preg_match('/\A[A-F0-9]{12}\z/', $db->query('SELECT pickup_ref FROM redemptions')->fetchColumn()) === 1,
        'Redemption receives a pickup reference');
    $db->exec('UPDATE rewards SET unit_cost_paise = 20000');
    $month = $db->query("SELECT DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')")->fetchColumn();
    $insertBudget = $db->prepare('INSERT INTO reward_budgets (month_start, amount_paise) VALUES (?, 100000)');
    $insertBudget->execute([$month]);
    $budget = rewardBudget($db, $month);
    check((int) $budget['budget'] === 100000 && (int) $budget['pending'] === 12000 && (int) $budget['unknown'] === 0,
        'Pending redemption retains the factory cost saved at reservation');
    $db->exec('UPDATE redemptions SET fulfilled_at = NOW()');
    $budget = rewardBudget($db, $month);
    check((int) $budget['fulfilled'] === 12000 && (int) $budget['pending'] === 0,
        'Fulfillment moves the cost from pending to fulfilled');

    $db->exec('UPDATE rewards SET stock = 1');
    expectRejection(fn () => redeemReward($db, $first, $reward, 70), 'enough points', 'The wallet cannot go negative');
    $db->exec('UPDATE rewards SET active = FALSE');
    expectRejection(fn () => redeemReward($db, $second, $reward, 70), 'unavailable', 'Hidden rewards cannot be redeemed');
    check(claimBox($db, $first, $backup) === 100, 'An unused code is still claimable after unrelated failures');
    adjustWallet($db, $first, $ownerId, 20, 'Manual check');
    check(pointsBalance($db, $first) === 150 && (int) $db->query('SELECT owner_id FROM wallet_adjustments')->fetchColumn() === $ownerId,
        'A wallet correction changes the balance and records the owner');
    expectRejection(fn () => adjustWallet($db, $first, $ownerId, -151, 'Incorrect removal'), 'negative',
        'A correction cannot make the wallet negative');
    $verification = issuePasswordReset($db, $first);
    $newPassword = bin2hex(random_bytes(12));
    resetCustomerPassword($db, 'first@example.test', $verification, $newPassword);
    check(password_verify($newPassword, $db->query("SELECT password_hash FROM accounts WHERE email = 'first@example.test'")->fetchColumn()),
        'The owner-issued reset replaces the password');
    expectRejection(fn () => resetCustomerPassword($db, 'first@example.test', $verification, $password), 'invalid',
        'The same reset code cannot be used twice');
} finally {
    foreach ($tables as $table) {
        $db->exec("DELETE FROM $table");
    }
}
