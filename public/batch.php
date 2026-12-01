<?php

declare(strict_types=1);

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/rewards.php';
require __DIR__ . '/../app/web.php';
require __DIR__ . '/../app/layout.php';

startWeb();
try {
    $db = db();
    factoryAccount($db);
    $batchId = filter_var(query('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    $find = $db->prepare(
        'SELECT b.id, b.lot_number, b.issued_at, p.name FROM code_batches b JOIN products p ON p.id = b.product_id WHERE b.id = ?'
    );
    $find->execute([$batchId ?: 0]);
    $batch = $find->fetch();
    if ($batch === false) {
        http_response_code(404);
        exit('Batch not found.');
    }

    $csv = query('format') === 'csv';
    $lookup = $db->prepare('SELECT suffix, code_hash, encrypted_code, claimed_at, revoked_at FROM box_codes WHERE batch_id = ? ORDER BY id');
    $lookup->execute([$batchId]);
    $entries = $lookup->fetchAll();
    $key = null;
    $labels = [];
    $missing = 0;
    foreach ($entries as $index => $row) {
        $status = $row['revoked_at'] !== null ? 'Voided' : ($row['claimed_at'] !== null ? 'Claimed' : 'Unused');
        if (!$csv && $status !== 'Unused') {
            continue;
        }
        $code = $row['encrypted_code'] === null
            ? null : fullBoxCode($row['encrypted_code'], $row['code_hash'], $key ??= boxCodeKey());
        $entries[$index]['full_code'] = $code;
        $entries[$index]['status'] = $status;
        if ($code === null) {
            $missing++;
        } elseif (!$csv) {
            $labels[] = $code;
        }
    }

    if ($csv) {
        $safe = static fn (string $value): string => preg_match('/\A[\s]*[=+@-]|[\x00-\x1F]/', $value) === 1 ? "'" . $value : $value;
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="box-batch-' . $batchId . '.csv"');
        $output = fopen('php://output', 'wb');
        fputcsv($output, ['Batch', 'Product', 'Lot', 'Box code', 'Suffix', 'Status'], ',', '"', '');
        foreach ($entries as $entry) {
            fputcsv($output, [
                $batchId, $safe($batch['name']), $safe($batch['lot_number'] ?? ''), $entry['full_code'] ?? '',
                $entry['suffix'], $entry['status'],
            ], ',', '"', '');
        }
        fclose($output);
        exit;
    }

    $appUrl = loyaltyConfig()['APP_URL'] ?? 'http://localhost:8010/';
    $url = parse_url($appUrl);
    if (filter_var($appUrl, FILTER_VALIDATE_URL) === false || !in_array($url['scheme'] ?? '', ['http', 'https'], true)
        || isset($url['query']) || isset($url['fragment']) || isset($url['user'])) {
        throw new FormError('Set APP_URL to the customer portal address in the local configuration.');
    }
    $images = [];
    if ($labels !== []) {
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new FormError('Run composer install to enable QR label printing.');
        }
        require $autoload;
        $options = new QROptions(['outputInterface' => QRGdImagePNG::class, 'scale' => 5, 'eccLevel' => 'M']);
        foreach ($labels as $code) {
            $images[$code] = (new QRCode($options))->render(rtrim($appUrl, '/') . '/?box=' . rawurlencode($code));
        }
    }
} catch (FormError $error) {
    http_response_code(422);
    pageStart('Batch labels', true, isset($batch));
    showFeedback($error->getMessage());
    pageEnd();
    exit;
} catch (Throwable $error) {
    logFailure($error);
    exit('The batch could not be loaded.');
}

pageStart('Print box labels', true, true);
?>
<header class="page-heading">
    <h1>Batch #<?= escape($batchId) ?> labels</h1>
    <p class="muted"><?= escape($batch['name']) ?><?= $batch['lot_number'] === null ? '' : ' · Lot ' . escape($batch['lot_number']) ?></p>
</header>
<p class="no-print"><a href="owner.php?batch=<?= escape($batchId) ?>#boxes">Back to box codes</a> ·
    <a href="?id=<?= escape($batchId) ?>&amp;format=csv">Download CSV</a></p>
<?php if ($images !== []): ?>
    <p class="muted no-print">Use your browser’s Print command. Place one label inside each sealed box.</p>
<?php else: ?>
    <p class="muted">This batch has no printable unused codes.</p>
<?php endif; ?>
<?php if ($missing > 0): ?><p class="message stock-alert no-print"><?= escape($missing) ?> unused codes need their saved originals before printing.</p><?php endif; ?>
<div class="label-grid">
    <?php foreach ($images as $code => $image): ?>
        <section class="box-label">
            <img src="<?= escape($image) ?>" alt="Scan to open the claim page" width="112" height="112">
            <strong><?= escape($batch['name']) ?></strong>
            <span class="code-text"><?= escape($code) ?></span>
        </section>
    <?php endforeach; ?>
</div>
<?php pageEnd(); ?>
