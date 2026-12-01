<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/rewards.php';
require __DIR__ . '/../app/business.php';
require __DIR__ . '/../app/web.php';
require __DIR__ . '/../app/layout.php';

startWeb();
$account = null;
$errorMessage = null;
$register = ($_GET['mode'] ?? null) === 'register';
$reset = ($_GET['mode'] ?? null) === 'reset';
$available = false;

try {
    $db = db();
    $account = currentAccount($db);
    if (($account['role'] ?? null) === 'owner') {
        redirect('owner.php');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['box'])) {
        $scanned = normalizeBoxCode(query('box'));
        if (preg_match('/\A[A-F0-9]{20}\z/', $scanned) === 1) {
            $_SESSION['pending_box_code'] = implode('-', str_split($scanned, 5));
        } else {
            unset($_SESSION['pending_box_code']);
            $_SESSION['notice'] = 'Enter the code printed inside the box.';
        }
        redirect('./');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = post('action');
        $register = $action === 'register';
        $reset = $action === 'reset';
        verifyPost();
        if ($account === null) {
            authenticate($db, 'customer');
            redirect('./');
        }
        if ($action === 'logout') {
            logout('./');
        }
        if ($action === 'claim') {
            $points = claimBox($db, (int) $account['id'], post('box_code'));
            unset($_SESSION['pending_box_code']);
            finishAction('./', "$points points added to your wallet.");
        }
        if ($action === 'redeem') {
            redeemReward(
                $db,
                (int) $account['id'],
                numberField('reward', 'Reward', 1, 4294967295),
                numberField('expected_cost', 'Shown point cost', 1, 10000)
            );
            finishAction('./', 'Reward reserved. The factory will mark it fulfilled after collection.');
        }
        throw new FormError('Select a valid customer action.');
    }
} catch (FormError $error) {
    http_response_code(422);
    $errorMessage = $error->getMessage();
} catch (Throwable $error) {
    logFailure($error);
    $errorMessage = 'The request could not be completed. Ask the operator to check the local setup.';
}

if ($account === null) {
    authPage(false, $register, $errorMessage, $reset);
    exit;
}

try {
    $balance = pointsBalance($db, (int) $account['id']);
    $rewards = $db->query('SELECT id, name, cost, stock FROM rewards WHERE active = TRUE ORDER BY cost, id')->fetchAll();
    $history = $db->prepare(
        "SELECT * FROM (
         SELECT l.id, l.delta, l.created_at, code.suffix, reward.name, r.fulfilled_at, r.ready_at, r.pickup_ref
         FROM point_ledger l LEFT JOIN box_codes code ON code.id = l.code_id
         LEFT JOIN redemptions r ON r.id = l.redemption_id LEFT JOIN rewards reward ON reward.id = r.reward_id
         WHERE l.account_id = ?
         UNION ALL
         SELECT id, delta, created_at, NULL, 'Points correction', NULL, NULL, NULL
         FROM wallet_adjustments WHERE account_id = ?
         ) AS activity ORDER BY created_at DESC, id DESC LIMIT 20"
    );
    $history->execute([$account['id'], $account['id']]);
    $entries = $history->fetchAll();
    $readyQuery = $db->prepare('SELECT w.name, r.pickup_ref FROM redemptions r JOIN rewards w ON w.id = r.reward_id
                                WHERE r.account_id = ? AND r.ready_at IS NOT NULL AND r.fulfilled_at IS NULL ORDER BY r.ready_at');
    $readyQuery->execute([$account['id']]);
    $readyRewards = $readyQuery->fetchAll();
    $available = true;
} catch (Throwable $error) {
    logFailure($error);
    $errorMessage = 'Your rewards could not load. Please try again.';
}

pageStart('Customer rewards', false, true);
?>
<header class="page-heading">
    <h1>Your rewards</h1>
    <p class="muted">Welcome, <?= escape($account['name']) ?>.</p>
</header>
<?php showFeedback($errorMessage, readNotice()); ?>
<?php if ($available): ?>
    <?php foreach ($readyRewards as $ready): ?>
        <p class="message success"><strong>Ready for pickup</strong> · <?= escape($ready['name']) ?> · <span class="code-text"><?= escape($ready['pickup_ref']) ?></span></p>
    <?php endforeach; ?>
    <div class="customer-grid">
        <section class="panel wallet">
            <h2>Points wallet</h2>
            <strong><?= escape(number_format($balance)) ?></strong>
            <p>points available</p>
        </section>
        <section class="panel">
            <h2>Claim a box code</h2>
            <p class="muted" id="code-help">Enter the code printed inside your product box.</p>
            <form class="stack" method="post">
                <?php csrfField(); ?>
                <label>Box code <input name="box_code" autocomplete="off" spellcheck="false" maxlength="50"
                    value="<?= escape(post('box_code') ?: ($_SESSION['pending_box_code'] ?? '')) ?>"
                    placeholder="XXXXX-XXXXX-XXXXX-XXXXX" aria-describedby="code-help" required></label>
                <button name="action" value="claim">Claim points</button>
            </form>
        </section>
    </div>
    <div class="grid-two section-stack">
        <section class="panel">
            <h2>Redeem a reward</h2>
            <?php if ($rewards === []): ?><p class="muted">The factory hasn’t listed any rewards yet.</p><?php endif; ?>
            <ul class="entries">
                <?php foreach ($rewards as $reward): ?>
                    <li class="row">
                        <div>
                            <h3><?= escape($reward['name']) ?></h3>
                            <span class="muted"><?= escape($reward['cost']) ?> points · <?= escape($reward['stock']) ?> available</span>
                        </div>
                        <form method="post">
                            <?php csrfField(); ?>
                            <input type="hidden" name="reward" value="<?= escape($reward['id']) ?>">
                            <input type="hidden" name="expected_cost" value="<?= escape($reward['cost']) ?>">
                            <button class="compact" name="action" value="redeem" aria-label="Redeem <?= escape($reward['name']) ?>"
                                <?= $reward['stock'] < 1 || $balance < $reward['cost'] ? 'disabled' : '' ?>>Redeem</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <section class="panel">
            <h2>Recent activity</h2>
            <?php if ($entries === []): ?><p class="muted">Your first claim will appear here.</p><?php endif; ?>
            <ul class="entries">
                <?php foreach ($entries as $entry): ?>
                    <li>
                        <div class="row">
                            <strong><?= $entry['suffix'] !== null
                                ? 'Box code ending ' . escape($entry['suffix'])
                                : escape($entry['name']) ?></strong>
                            <span class="point-delta <?= $entry['delta'] > 0 ? 'earned' : 'spent' ?>"><?= $entry['delta'] > 0 ? '+' : '' ?><?= escape($entry['delta']) ?> points</span>
                        </div>
                        <span class="muted"><?= escape($entry['created_at']) ?><?= $entry['pickup_ref'] !== null
                            ? ($entry['fulfilled_at'] !== null ? ' · Fulfilled' : ($entry['ready_at'] !== null ? ' · Ready' : ' · Pending')) : '' ?></span>
                        <?php if ($entry['pickup_ref'] !== null && $entry['fulfilled_at'] === null): ?>
                            <div class="muted">Pickup reference <span class="code-text"><?= escape($entry['pickup_ref']) ?></span></div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
<?php endif; ?>
<?php pageEnd(); ?>
