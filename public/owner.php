<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/rewards.php';
require __DIR__ . '/../app/business.php';
require __DIR__ . '/../app/web.php';
require __DIR__ . '/../app/layout.php';
require __DIR__ . '/../app/owner-actions.php';

startWeb();
$account = null;
$errorMessage = null;
$available = false;

try {
    $db = db();
    $account = currentAccount($db);
    if ($account !== null && $account['role'] !== 'owner') {
        http_response_code(403);
        pageStart('Factory access', true, false);
        echo '<h1>Factory access only</h1><p><a href="./">Return to your rewards</a></p>';
        pageEnd();
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyPost();
        if ($account === null) {
            authenticate($db, 'owner');
            redirect('owner.php');
        }
        if (post('action') === 'logout') {
            logout('owner.php');
        }
        finishAction('owner.php', ownerAction($db));
    }
} catch (FormError $error) {
    http_response_code(422);
    $errorMessage = $error->getMessage();
} catch (Throwable $error) {
    logFailure($error);
    $errorMessage = 'The request could not be completed. Check the local database setup.';
}

if ($account === null) {
    authPage(true, false, $errorMessage);
    exit;
}

try {
    $metrics = $db->query(
        'SELECT (SELECT COUNT(*) FROM box_codes) AS issued,
                (SELECT COUNT(*) FROM box_codes WHERE claimed_at IS NOT NULL) AS claimed,
                (SELECT COALESCE(SUM(delta), 0) FROM point_ledger)
                    + (SELECT COALESCE(SUM(delta), 0) FROM wallet_adjustments) AS outstanding,
                (SELECT COUNT(*) FROM redemptions WHERE fulfilled_at IS NULL) AS pending'
    )->fetch();
    $products = $db->query('SELECT id, name, points FROM products ORDER BY name')->fetchAll();
    $rewards = $db->query('SELECT id, name, cost, stock, active, unit_cost_paise, reorder_level FROM rewards ORDER BY name')->fetchAll();
    $lowStock = array_filter($rewards, static fn (array $reward): bool => $reward['active'] && $reward['stock'] <= $reward['reorder_level']);
    $batches = $db->query(
        'SELECT b.id, b.quantity, b.issued_at, b.lot_number, p.name FROM code_batches b
         JOIN products p ON p.id = b.product_id ORDER BY b.id DESC LIMIT 12'
    )->fetchAll();
    $batchFilter = is_string($_GET['batch'] ?? null) ? $_GET['batch'] : '';
    $batchId = filter_var($batchFilter, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) ?: 0;
    $codeCounts = $db->prepare(
        'SELECT COUNT(*) AS total, COALESCE(SUM(encrypted_code IS NULL), 0) AS legacy
         FROM box_codes WHERE (? = 0 OR batch_id = ?)'
    );
    $codeCounts->execute([$batchId, $batchId]);
    $counts = $codeCounts->fetch();
    $pageSize = 50;
    $pageCount = max(1, (int) ceil((int) $counts['total'] / $pageSize));
    $requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $codePage = min($requestedPage, $pageCount);
    $pageFilter = $batchId ? ['batch' => $batchId] : [];
    $codesQuery = $db->prepare(
        'SELECT c.id, c.batch_id, c.suffix, c.code_hash, c.encrypted_code, c.claimed_at, c.revoked_at, p.name
         FROM box_codes c JOIN code_batches b ON b.id = c.batch_id JOIN products p ON p.id = b.product_id
         WHERE (? = 0 OR c.batch_id = ?) ORDER BY c.id DESC LIMIT ? OFFSET ?'
    );
    $codesQuery->bindValue(1, $batchId, PDO::PARAM_INT);
    $codesQuery->bindValue(2, $batchId, PDO::PARAM_INT);
    $codesQuery->bindValue(3, $pageSize, PDO::PARAM_INT);
    $codesQuery->bindValue(4, ($codePage - 1) * $pageSize, PDO::PARAM_INT);
    $codesQuery->execute();
    $codes = $codesQuery->fetchAll();
    $codeDisplayError = null;
    $key = null;
    try {
        foreach ($codes as $index => $code) {
            if ($code['encrypted_code'] !== null) {
                $key ??= boxCodeKey();
                $codes[$index]['full_code'] = fullBoxCode($code['encrypted_code'], $code['code_hash'], $key);
            }
        }
    } catch (FormError $error) {
        $codeDisplayError = $error->getMessage();
    }
    $pickup = strtoupper(trim(query('pickup')));
    $claimsQuery = $db->prepare(
        'SELECT r.id, r.cost, r.created_at, r.fulfilled_at, r.ready_at, r.pickup_ref, w.name AS reward, a.name, a.email
         FROM redemptions r JOIN rewards w ON w.id = r.reward_id JOIN accounts a ON a.id = r.account_id
         WHERE (? = \'\') OR r.pickup_ref = ?
         ORDER BY r.fulfilled_at IS NOT NULL, CASE WHEN r.fulfilled_at IS NULL THEN r.id END, r.id DESC LIMIT 30'
    );
    $claimsQuery->execute([$pickup, $pickup]);
    $claims = $claimsQuery->fetchAll();
    $available = true;
} catch (Throwable $error) {
    logFailure($error);
    $errorMessage = 'The dashboard could not load. Check the local database setup.';
}
$issued = null;
if ($available) {
    $issued = $_SESSION['issued_batch'] ?? null;
    unset($_SESSION['issued_batch']);
}

pageStart('Factory dashboard', true, true);
?>
<div class="owner-layout">
    <?php if ($available): ?>
        <aside class="dashboard-rail">
            <nav class="dashboard-nav" aria-label="Dashboard sections">
                <a href="#overview">Overview</a>
                <a href="#issue">Issue box codes</a>
                <a href="#rewards">Manage rewards</a>
                <a href="#redemptions">Redemptions</a>
                <a href="#boxes">Box code activity</a>
                <a href="customers.php">Customers</a>
                <a href="reports.php">Reports and budget</a>
            </nav>
        </aside>
    <?php endif; ?>
    <div class="dashboard-content<?= $available ? '' : ' dashboard-unavailable' ?>" id="overview">
        <header class="page-heading"><h1>Factory dashboard</h1></header>
        <?php showFeedback($errorMessage, readNotice()); ?>
        <?php if ($available): ?>
            <div class="metrics" aria-label="Program totals">
                <div class="metric"><strong><?= escape($metrics['issued']) ?></strong>Issued codes</div>
                <div class="metric"><strong><?= escape($metrics['claimed']) ?></strong>Claimed codes</div>
                <div class="metric"><strong><?= escape($metrics['outstanding']) ?></strong>Unspent points</div>
                <div class="metric"><strong><?= escape($metrics['pending']) ?></strong>Pending rewards</div>
            </div>
            <?php if ($lowStock !== []): ?>
                <p class="message stock-alert"><strong>Low stock</strong> · <?= escape(implode(', ', array_map(
                    static fn (array $reward): string => $reward['name'] . ' (' . $reward['stock'] . ' left)', $lowStock
                ))) ?></p>
            <?php endif; ?>

            <?php if ($issued !== null): ?>
                <section class="panel receipt">
                    <h2>Box codes for batch #<?= escape($issued['id']) ?></h2>
                    <p><a href="batch.php?id=<?= escape($issued['id']) ?>">Print labels</a> · <a href="batch.php?id=<?= escape($issued['id']) ?>&amp;format=csv">Download batch CSV</a></p>
                    <label>Print one code inside each sealed box. You can find these codes again in Box code activity.
                        <textarea rows="<?= min(12, count($issued['codes']) + 1) ?>" readonly spellcheck="false"><?= escape(implode("\n", $issued['codes'])) ?></textarea>
                    </label>
                </section>
            <?php endif; ?>

            <div class="section-stack">
                <div class="grid-two" id="issue">
                    <section class="panel">
                        <h2>Add a product</h2>
                        <form class="stack" method="post">
                            <?php csrfField(); ?>
                            <label>Product name <input name="name" maxlength="100" required></label>
                            <label>Points per box <input type="number" name="points" min="1" max="10000" required></label>
                            <button name="action" value="product">Add product</button>
                        </form>
                    </section>
                    <section class="panel">
                        <h2>Issue box codes</h2>
                        <?php if ($products === []): ?>
                            <p class="muted">Add a product to start issuing codes.</p>
                        <?php else: ?>
                            <form class="stack" method="post">
                                <?php csrfField(); ?>
                                <label>Product <select name="product">
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= escape($product['id']) ?>"><?= escape($product['name']) ?> · <?= escape($product['points']) ?> points</option>
                                    <?php endforeach; ?>
                                </select></label>
                                <label>Number of codes <input type="number" name="quantity" min="1" max="25" value="1" required></label>
                                <label>Lot number (optional) <input name="lot_number" maxlength="64"></label>
                                <button name="action" value="issue">Issue codes</button>
                            </form>
                        <?php endif; ?>
                    </section>
                </div>

                <div class="grid-two" id="rewards">
                    <section class="panel">
                        <h2>Add a reward</h2>
                        <form class="stack" method="post">
                            <?php csrfField(); ?>
                            <label>Reward name <input name="name" maxlength="100" required></label>
                            <label>Point cost <input type="number" name="cost" min="1" max="10000" required></label>
                            <label>Starting stock <input type="number" name="stock" min="0" max="10000" required></label>
                            <label>Factory cost in rupees <input type="number" name="unit_cost" min="0" max="9999999.99" step=".01"></label>
                            <label>Low-stock threshold <input type="number" name="reorder_level" min="0" max="10000" value="3" required></label>
                            <button name="action" value="reward">Add reward</button>
                        </form>
                    </section>
                    <section class="panel">
                        <h2>Reward catalog</h2>
                        <?php if ($rewards === []): ?><p class="muted">Add a reward so customers can spend points.</p><?php endif; ?>
                        <ul class="entries">
                            <?php foreach ($rewards as $reward): ?>
                                <li>
                                    <div class="row"><strong><?= escape($reward['name']) ?></strong><span><?= escape($reward['stock']) ?> in stock</span></div>
                                    <form class="reward-edit" method="post">
                                        <?php csrfField(); ?>
                                        <input type="hidden" name="reward" value="<?= escape($reward['id']) ?>">
                                        <label>Point cost <input type="number" name="cost" min="1" max="10000" value="<?= escape($reward['cost']) ?>" required></label>
                                        <label>Units to add <input type="number" name="restock" min="0" max="10000" value="0" required></label>
                                        <label>Factory cost in rupees <input type="number" name="unit_cost" min="0" max="9999999.99" step=".01"
                                            value="<?= $reward['unit_cost_paise'] === null ? '' : escape(number_format((int) $reward['unit_cost_paise'] / 100, 2, '.', '')) ?>"></label>
                                        <label>Low-stock threshold <input type="number" name="reorder_level" min="0" max="10000" value="<?= escape($reward['reorder_level']) ?>" required></label>
                                        <label>Visibility <select name="active">
                                            <option value="1" <?= $reward['active'] ? 'selected' : '' ?>>Visible</option>
                                            <option value="0" <?= !$reward['active'] ? 'selected' : '' ?>>Hidden</option>
                                        </select></label>
                                        <button class="compact" name="action" value="update_reward">Save reward</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </div>

                <section class="panel" id="redemptions">
                    <h2>Redemptions</h2>
                    <form class="row" method="get" action="owner.php#redemptions">
                        <label>Pickup reference <input name="pickup" value="<?= escape($pickup) ?>" maxlength="12" spellcheck="false"></label>
                        <button class="secondary compact">Find redemption</button>
                        <?php if ($pickup !== ''): ?><a href="owner.php#redemptions">Clear filter</a><?php endif; ?>
                    </form>
                    <?php if ($claims === []): ?><p class="muted"><?= $pickup === '' ? 'Redeemed rewards will appear here.' : 'No redemption found for that reference.' ?></p><?php endif; ?>
                    <ul class="entries">
                        <?php foreach ($claims as $claim): ?>
                            <li class="row">
                                <div>
                                    <strong>#<?= escape($claim['id']) ?> · <?= escape($claim['reward']) ?></strong>
                                    <div class="muted"><?= escape($claim['name']) ?> · <?= escape($claim['email']) ?> · <?= escape($claim['cost']) ?> points</div>
                                    <div>Pickup <span class="code-text"><?= escape($claim['pickup_ref']) ?></span></div>
                                    <div class="muted"><?= escape($claim['created_at']) ?>
                                        <span class="status <?= $claim['fulfilled_at'] === null ? 'status-pending' : 'status-complete' ?>">
                                            <?= $claim['fulfilled_at'] !== null ? 'Fulfilled' : ($claim['ready_at'] !== null ? 'Ready' : 'Pending') ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($claim['fulfilled_at'] === null): ?>
                                    <form method="post">
                                        <?php csrfField(); ?>
                                        <input type="hidden" name="redemption" value="<?= escape($claim['id']) ?>">
                                        <?php if ($claim['ready_at'] === null): ?><button class="secondary compact" name="action" value="ready">Mark ready</button><?php endif; ?>
                                        <button class="compact" name="action" value="fulfill">Mark fulfilled</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section class="panel" id="boxes">
                    <h2>Box code activity</h2>
                    <?php showFeedback($codeDisplayError); ?>
                    <?php if ($batches === []): ?><p class="muted">Issued batches and their claim status will appear here.</p><?php endif; ?>
                    <?php if ($batches !== []): ?>
                        <form class="row" method="get" action="owner.php#boxes">
                            <label>Batch number <input type="number" name="batch" min="1" value="<?= $batchId ? escape($batchId) : '' ?>"></label>
                            <button class="secondary compact">Filter codes</button>
                            <?php if ($batchId): ?><a href="owner.php#boxes">Clear filter</a><?php endif; ?>
                        </form>
                        <p class="muted">Recent batches</p>
                        <div class="pagenav">
                            <?php foreach ($batches as $batch): ?>
                                <a href="?batch=<?= escape($batch['id']) ?>#boxes">#<?= escape($batch['id']) ?> · <?= escape($batch['name']) ?><?= $batch['lot_number'] === null ? '' : ' · ' . escape($batch['lot_number']) ?> (<?= escape($batch['quantity']) ?>)</a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($batchId && $codes !== []): ?>
                        <p><a href="batch.php?id=<?= escape($batchId) ?>">Print batch labels</a> · <a href="batch.php?id=<?= escape($batchId) ?>&amp;format=csv">Download batch CSV</a></p>
                    <?php endif; ?>
                    <?php if ((int) $counts['legacy'] > 0): ?>
                        <details class="restore-boxes">
                            <summary>Restore earlier codes</summary>
                            <form class="stack" method="post">
                                <?php csrfField(); ?>
                                <label>Original box codes
                                    <textarea name="original_codes" rows="4" spellcheck="false" autocomplete="off" required></textarea>
                                </label>
                                <p class="muted">Paste up to 50 saved originals, one per line. Their claim and void statuses carry over.</p>
                                <button class="secondary" name="action" value="restore_codes">Restore codes</button>
                            </form>
                        </details>
                    <?php endif; ?>
                    <?php if ($batchId && $codes === []): ?><p class="muted">No codes found for that batch.</p><?php endif; ?>
                    <?php if ($codes !== []): ?>
                        <div class="table-wrap">
                            <table aria-label="Box code statuses">
                                <thead><tr><th scope="col">Box code</th><th scope="col">Product</th><th scope="col">Batch</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($codes as $code): ?>
                                        <tr>
                                            <td>
                                                <span class="code-text"><?= escape($code['full_code'] ?? '…' . $code['suffix']) ?></span>
                                                <?php if (!isset($code['full_code'])): ?>
                                                    <small class="code-unavailable muted"><?= $code['encrypted_code'] === null ? 'Original needed' : 'Full code unavailable' ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= escape($code['name']) ?></td>
                                            <td>#<?= escape($code['batch_id']) ?></td>
                                            <td>
                                                <span class="status <?= $code['revoked_at'] !== null ? 'status-void' : ($code['claimed_at'] !== null ? 'status-complete' : 'status-unused') ?>">
                                                    <?= $code['revoked_at'] !== null ? 'Voided' : ($code['claimed_at'] !== null ? 'Claimed' : 'Unused') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($code['claimed_at'] === null && $code['revoked_at'] === null): ?>
                                                    <form method="post">
                                                        <?php csrfField(); ?>
                                                        <input type="hidden" name="code_id" value="<?= escape($code['id']) ?>">
                                                        <button class="secondary compact" name="action" value="revoke" aria-label="Void code ending <?= escape($code['suffix']) ?>">Void</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($pageCount > 1): ?>
                            <nav class="row code-pages" aria-label="Box code pages">
                                <?php if ($codePage > 1): ?>
                                    <a class="secondary compact" href="?<?= escape(http_build_query($pageFilter + ['page' => $codePage - 1])) ?>#boxes">Newer codes</a>
                                <?php endif; ?>
                                <span class="muted">Page <?= $codePage ?> of <?= $pageCount ?></span>
                                <?php if ($codePage < $pageCount): ?>
                                    <a class="secondary compact" href="?<?= escape(http_build_query($pageFilter + ['page' => $codePage + 1])) ?>#boxes">Older codes</a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php pageEnd(); ?>
