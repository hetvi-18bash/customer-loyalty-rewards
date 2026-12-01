<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/business.php';
require __DIR__ . '/../app/web.php';
require __DIR__ . '/../app/layout.php';

function reportDate(string $input, string $format): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!' . $format, $input);
    return $date !== false && $date->format($format) === $input ? $date : null;
}

startWeb();
$errorMessage = null;
try {
    $db = db();
    factoryAccount($db);
    $today = new DateTimeImmutable($db->query('SELECT CURRENT_DATE')->fetchColumn());
    $month = reportDate(query('month'), 'Y-m') ?? $today->modify('first day of this month');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyPost();
        $chosen = reportDate(post('month'), 'Y-m');
        $amount = paise(post('amount'));
        if (post('action') !== 'budget' || $chosen === null || $amount === null) {
            throw new FormError('Choose a valid month and enter a budget in rupees.');
        }
        $save = $db->prepare('INSERT INTO reward_budgets (month_start, amount_paise) VALUES (?, ?)
                             ON DUPLICATE KEY UPDATE amount_paise = VALUES(amount_paise)');
        $save->execute([$chosen->format('Y-m-01'), $amount]);
        finishAction('reports.php?month=' . $chosen->format('Y-m') . '#budget', 'Monthly budget saved.');
    }
} catch (FormError $error) {
    http_response_code(422);
    $errorMessage = $error->getMessage();
} catch (Throwable $error) {
    logFailure($error);
    exit('The reports could not be loaded.');
}

try {
    $start = reportDate(query('from'), 'Y-m-d') ?? $today->modify('first day of this month');
    $end = reportDate(query('to'), 'Y-m-d') ?? $today;
    if ($end < $start) {
        http_response_code(422);
        $errorMessage = 'The end date must be on or after the start date.';
        $start = $today->modify('first day of this month');
        $end = $today;
    }
    $range = [$start->format('Y-m-d'), $end->modify('+1 day')->format('Y-m-d')];
    $budget = rewardBudget($db, $month->format('Y-m-01'));
    $remaining = $budget['budget'] === null || (int) $budget['unknown'] !== 0
        ? null : (int) $budget['budget'] - (int) $budget['fulfilled'] - (int) $budget['pending'];
    $byProduct = $db->prepare(
        'SELECT p.name, COUNT(*) AS issued, SUM(c.claimed_at IS NOT NULL) AS claimed
         FROM box_codes c JOIN code_batches b ON b.id = c.batch_id JOIN products p ON p.id = b.product_id
         WHERE b.issued_at >= ? AND b.issued_at < ? GROUP BY p.id, p.name ORDER BY issued DESC, p.name'
    );
    $byProduct->execute($range);
    $products = $byProduct->fetchAll();
    $byBatch = $db->prepare(
        'SELECT b.id, b.lot_number, p.name, COUNT(*) AS issued,
                SUM(c.claimed_at IS NOT NULL) AS claimed, SUM(c.revoked_at IS NOT NULL) AS voided
         FROM box_codes c JOIN code_batches b ON b.id = c.batch_id JOIN products p ON p.id = b.product_id
         WHERE b.issued_at >= ? AND b.issued_at < ?
         GROUP BY b.id, b.lot_number, p.name ORDER BY b.id DESC'
    );
    $byBatch->execute($range);
    $batches = $byBatch->fetchAll();
    $repeatQuery = $db->prepare(
        'SELECT COUNT(*) AS claimers, COALESCE(SUM(claim_count > 1), 0) AS repeats
         FROM (SELECT COUNT(*) AS claim_count FROM box_codes
               WHERE claimed_at >= ? AND claimed_at < ? GROUP BY claimed_by) AS per_customer'
    );
    $repeatQuery->execute($range);
    $repeat = $repeatQuery->fetch();
    $popular = $db->prepare(
        'SELECT w.name, COUNT(*) AS redeemed, SUM(r.fulfilled_at IS NOT NULL) AS fulfilled
         FROM redemptions r JOIN rewards w ON w.id = r.reward_id WHERE r.created_at >= ? AND r.created_at < ?
         GROUP BY w.id, w.name ORDER BY redeemed DESC, w.name'
    );
    $popular->execute($range);
    $rewards = $popular->fetchAll();
} catch (Throwable $error) {
    logFailure($error);
    exit('The reports could not be loaded.');
}

pageStart('Reports and budget', true, true);
?>
<header class="page-heading"><h1>Reports and budget</h1></header>
<nav class="pagenav"><a href="owner.php">Factory dashboard</a><a href="customers.php">Customers</a></nav>
<?php showFeedback($errorMessage, readNotice()); ?>
<div class="section-stack">
    <section class="panel" id="budget">
        <h2>Rewards budget</h2>
        <p class="muted">Reward costs are assigned to the month the customer redeemed them.</p>
        <form class="report-filters" method="get" action="reports.php#budget">
            <label>Budget month <input type="month" name="month" value="<?= $month->format('Y-m') ?>" required></label>
            <button class="secondary">View month</button>
        </form>
        <div class="metrics">
            <div class="metric"><strong><?= $budget['budget'] === null ? '—' : escape(rupees((int) $budget['budget'])) ?></strong>Monthly budget</div>
            <div class="metric"><strong><?= escape(rupees((int) $budget['fulfilled'])) ?></strong>Fulfilled reward cost</div>
            <div class="metric"><strong><?= escape(rupees((int) $budget['pending'])) ?></strong>Pending reward cost</div>
            <div class="metric<?= $remaining !== null && $remaining < 0 ? ' metric-over' : '' ?>"><strong><?= $remaining === null ? '—' : escape(rupees($remaining)) ?></strong>Available budget</div>
        </div>
        <?php if ((int) $budget['unknown'] > 0): ?>
            <p class="message stock-alert"><?= escape($budget['unknown']) ?> redemptions have no recorded factory cost. Totals cover known costs.</p>
        <?php endif; ?>
        <form method="post" class="report-filters">
            <?php csrfField(); ?><input type="hidden" name="month" value="<?= $month->format('Y-m') ?>">
            <label>Monthly budget (₹) <input name="amount" type="number" min="0" max="9999999.99" step=".01"
                value="<?= $budget['budget'] === null ? '' : escape(number_format((int) $budget['budget'] / 100, 2, '.', '')) ?>" required></label>
            <button name="action" value="budget">Save monthly budget</button>
        </form>
    </section>

    <section class="panel" id="performance">
        <h2>Program performance</h2>
        <form class="report-filters" method="get" action="reports.php#performance">
            <input type="hidden" name="month" value="<?= $month->format('Y-m') ?>">
            <label>From <input type="date" name="from" value="<?= $start->format('Y-m-d') ?>" required></label>
            <label>To <input type="date" name="to" value="<?= $end->format('Y-m-d') ?>" required></label>
            <button class="secondary">Apply dates</button>
        </form>
        <p><strong><?= escape($repeat['repeats']) ?> of <?= escape($repeat['claimers']) ?></strong> customers who claimed a box in this period claimed at least two.</p>
        <p class="muted">Product and batch figures show codes issued in the selected dates and their current claim status.</p>
        <div class="grid-two">
            <section>
                <h3>Claims by product</h3>
                <?php if ($products === []): ?><p class="muted">No boxes issued in this period.</p><?php endif; ?>
                <ul class="entries"><?php foreach ($products as $product): ?>
                    <li class="row"><strong><?= escape($product['name']) ?></strong>
                        <span><?= escape($product['claimed']) ?> of <?= escape($product['issued']) ?> · <?= round(100 * (int) $product['claimed'] / (int) $product['issued'], 1) ?>%</span></li>
                <?php endforeach; ?></ul>
            </section>
            <section>
                <h3>Most redeemed rewards</h3>
                <?php if ($rewards === []): ?><p class="muted">No redemptions in this period.</p><?php endif; ?>
                <ul class="entries"><?php foreach ($rewards as $reward): ?>
                    <li class="row"><strong><?= escape($reward['name']) ?></strong>
                        <span><?= escape($reward['redeemed']) ?> redeemed · <?= escape($reward['fulfilled']) ?> fulfilled</span></li>
                <?php endforeach; ?></ul>
            </section>
        </div>
        <h3>Claims by batch</h3>
        <?php if ($batches !== []): ?>
            <div class="table-wrap">
                <table aria-label="Batch claim report">
                    <thead><tr><th scope="col">Batch</th><th scope="col">Product</th><th scope="col">Lot</th><th scope="col">Issued</th><th scope="col">Claimed</th><th scope="col">Voided</th></tr></thead>
                    <tbody><?php foreach ($batches as $batch): ?><tr>
                        <td><a href="owner.php?batch=<?= escape($batch['id']) ?>#boxes">#<?= escape($batch['id']) ?></a></td>
                        <td><?= escape($batch['name']) ?></td><td><?= escape($batch['lot_number'] ?? '—') ?></td>
                        <td><?= escape($batch['issued']) ?></td><td><?= escape($batch['claimed']) ?></td><td><?= escape($batch['voided']) ?></td>
                    </tr><?php endforeach; ?></tbody>
                </table>
            </div>
        <?php else: ?><p class="muted">No batches issued in this period.</p><?php endif; ?>
    </section>
</div>
<?php pageEnd(); ?>
