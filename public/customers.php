<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/rewards.php';
require __DIR__ . '/../app/business.php';
require __DIR__ . '/../app/web.php';
require __DIR__ . '/../app/layout.php';

startWeb();
$errorMessage = null;
$search = trim(query('q'));
$selected = filter_var(query('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
try {
    $db = db();
    $owner = factoryAccount($db);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyPost();
        $selected = numberField('customer', 'Customer', 1, 4294967295);
        $destination = 'customers.php?' . http_build_query(['id' => $selected, 'q' => $search]);
        if (post('action') === 'adjust') {
            adjustWallet($db, $selected, (int) $owner['id'], numberField('delta', 'Points', -10000, 10000), post('reason'));
            finishAction($destination, 'Points correction saved.');
        }
        if (post('action') === 'new_reset') {
            $_SESSION['password_reset_receipt'] = ['customer' => $selected, 'code' => issuePasswordReset($db, $selected)];
            finishAction($destination, 'Password reset code issued.');
        }
        throw new FormError('Select a valid customer action.');
    }
} catch (FormError $error) {
    http_response_code(422);
    $errorMessage = $error->getMessage();
} catch (Throwable $error) {
    logFailure($error);
    exit('The customer directory could not be loaded.');
}

try {
    $term = mb_substr($search, 0, 254);
    $pattern = '%' . strtr($term, ['!' => '!!', '_' => '!_', '%' => '!%']) . '%';
    $find = $db->prepare(
        "SELECT id, name, email FROM accounts WHERE role = 'customer'
         AND (name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!') ORDER BY id DESC LIMIT 30"
    );
    $find->execute([$pattern, $pattern]);
    $customers = $find->fetchAll();
    $customer = false;
    $resetCode = null;
    if ($selected !== 0) {
        $find = $db->prepare("SELECT name, email FROM accounts WHERE id = ? AND role = 'customer'");
        $find->execute([$selected]);
        $customer = $find->fetch();
        if ($customer !== false) {
            $balance = pointsBalance($db, $selected);
            $lookup = $db->prepare(
                'SELECT c.suffix, c.claimed_at, c.points, p.name FROM box_codes c
                 JOIN code_batches b ON b.id = c.batch_id JOIN products p ON p.id = b.product_id
                 WHERE c.claimed_by = ? ORDER BY c.claimed_at DESC, c.id DESC LIMIT 20'
            );
            $lookup->execute([$selected]);
            $claims = $lookup->fetchAll();
            $lookup = $db->prepare(
                'SELECT r.pickup_ref, r.cost, r.ready_at, r.fulfilled_at, w.name FROM redemptions r
                 JOIN rewards w ON w.id = r.reward_id WHERE r.account_id = ? ORDER BY r.id DESC LIMIT 20'
            );
            $lookup->execute([$selected]);
            $redemptions = $lookup->fetchAll();
            $lookup = $db->prepare(
                'SELECT a.delta, a.reason, a.created_at, o.owner_username FROM wallet_adjustments a
                 JOIN accounts o ON o.id = a.owner_id WHERE a.account_id = ? ORDER BY a.id DESC LIMIT 20'
            );
            $lookup->execute([$selected]);
            $corrections = $lookup->fetchAll();
            if (($_SESSION['password_reset_receipt']['customer'] ?? null) === $selected) {
                $resetCode = $_SESSION['password_reset_receipt']['code'];
                unset($_SESSION['password_reset_receipt']);
            }
        }
    }
} catch (Throwable $error) {
    logFailure($error);
    exit('The customer directory could not be loaded.');
}

pageStart('Customers', true, true);
?>
<header class="page-heading"><h1>Customers</h1></header>
<nav class="pagenav"><a href="owner.php">Factory dashboard</a><a href="reports.php">Reports and budget</a></nav>
<?php showFeedback($errorMessage, readNotice()); ?>
<div class="directory-layout">
    <section class="panel">
        <h2>Find a customer</h2>
        <form method="get" class="stack">
            <label>Name or email <input type="search" name="q" value="<?= escape($search) ?>" maxlength="254"></label>
            <button>Search customers</button>
        </form>
        <?php if ($customers === []): ?><p class="muted">No matching customers.</p><?php endif; ?>
        <ul class="entries section-stack">
            <?php foreach ($customers as $entry): ?>
                <li><a href="?<?= escape(http_build_query(['id' => $entry['id'], 'q' => $search])) ?>"><strong><?= escape($entry['name']) ?></strong></a>
                    <br><span class="muted"><?= escape($entry['email']) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php if (count($customers) === 30): ?><p class="muted">Showing up to 30 customers. Refine the search by name or email.</p><?php endif; ?>
    </section>
    <?php if ($customer !== false): ?>
        <section class="section-stack detail-stack">
            <div class="panel">
                <h2><?= escape($customer['name']) ?></h2>
                <p><?= escape($customer['email']) ?> · <strong><?= escape(number_format($balance)) ?> points</strong></p>
                <form method="post" class="stack">
                    <?php csrfField(); ?><input type="hidden" name="customer" value="<?= $selected ?>">
                    <label>Points correction <input type="number" name="delta" min="-10000" max="10000" required></label>
                    <label>Reason <input name="reason" maxlength="160" required></label>
                    <button name="action" value="adjust">Save points correction</button>
                </form>
            </div>
            <div class="panel">
                <h2>Password recovery</h2>
                <p class="muted">Verify the customer’s identity before sharing their one-time code privately. The code expires in 30 minutes.</p>
                <?php if ($resetCode !== null): ?><p class="message success code-text"><?= escape($resetCode) ?></p><?php endif; ?>
                <form method="post">
                    <?php csrfField(); ?><input type="hidden" name="customer" value="<?= $selected ?>">
                    <button class="secondary" name="action" value="new_reset">Issue password reset code</button>
                </form>
            </div>
            <div class="grid-two">
                <section class="panel"><h2>Recent claims</h2>
                    <?php if ($claims === []): ?><p class="muted">No claims yet.</p><?php endif; ?>
                    <ul class="entries"><?php foreach ($claims as $entry): ?>
                        <li><?= escape($entry['name']) ?> · …<?= escape($entry['suffix']) ?> · +<?= escape($entry['points']) ?> points
                            <br><span class="muted"><?= escape($entry['claimed_at']) ?></span></li>
                    <?php endforeach; ?></ul>
                </section>
                <section class="panel"><h2>Recent redemptions</h2>
                    <?php if ($redemptions === []): ?><p class="muted">No redemptions yet.</p><?php endif; ?>
                    <ul class="entries"><?php foreach ($redemptions as $entry): ?>
                        <li><?= escape($entry['name']) ?> · <?= escape($entry['cost']) ?> points
                            <br><span class="muted"><?= $entry['fulfilled_at'] !== null ? 'Fulfilled' : ($entry['ready_at'] !== null ? 'Ready' : 'Pending') ?> · <?= escape($entry['pickup_ref']) ?></span></li>
                    <?php endforeach; ?></ul>
                </section>
            </div>
            <div class="panel"><h2>Points corrections</h2>
                <?php if ($corrections === []): ?><p class="muted">No corrections yet.</p><?php endif; ?>
                <ul class="entries"><?php foreach ($corrections as $entry): ?>
                    <li><?= $entry['delta'] > 0 ? '+' : '' ?><?= escape($entry['delta']) ?> points · <?= escape($entry['reason']) ?>
                        <br><span class="muted"><?= escape($entry['owner_username']) ?> · <?= escape($entry['created_at']) ?></span></li>
                <?php endforeach; ?></ul>
            </div>
        </section>
    <?php elseif ($selected !== 0): ?><p class="muted">Customer unavailable.</p><?php endif; ?>
</div>
<?php pageEnd(); ?>
