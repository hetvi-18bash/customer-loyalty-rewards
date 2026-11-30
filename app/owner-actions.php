<?php

declare(strict_types=1);

function ownerAction(PDO $db): string
{
    try {
        return match (post('action')) {
            'product' => addProduct($db),
            'issue' => issueFromForm($db),
            'restore_codes' => restoreCodesFromForm($db),
            'reward' => addReward($db),
            'update_reward' => updateReward($db),
            'revoke' => revokeCode($db),
            'fulfill' => fulfillRedemption($db),
            default => throw new FormError('Select a valid factory action.'),
        };
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new FormError('That name already exists or the code batch needs to be issued again.');
        }
        throw $error;
    }
}

function addProduct(PDO $db): string
{
    $insert = $db->prepare('INSERT INTO products (name, points) VALUES (?, ?)');
    $insert->execute([textField(post('name'), 'Product name', 100), numberField('points', 'Points', 1, 10000)]);
    return 'Product added.';
}

function issueFromForm(PDO $db): string
{
    $batch = issueBatch($db, numberField('product', 'Product', 1, 4294967295), numberField('quantity', 'Quantity', 1, 25));
    $_SESSION['issued_batch'] = $batch;
    return 'Box codes issued.';
}

function restoreCodesFromForm(PDO $db): string
{
    $restored = restoreBoxCodes($db, post('original_codes'));
    return $restored === 1 ? 'Restored 1 box code.' : "Restored $restored box codes.";
}

function addReward(PDO $db): string
{
    $insert = $db->prepare('INSERT INTO rewards (name, cost, stock) VALUES (?, ?, ?)');
    $insert->execute([
        textField(post('name'), 'Reward name', 100),
        numberField('cost', 'Point cost', 1, 10000),
        numberField('stock', 'Stock', 0, 10000),
    ]);
    return 'Reward added.';
}

function updateReward(PDO $db): string
{
    $reward = numberField('reward', 'Reward', 1, 4294967295);
    $cost = numberField('cost', 'Point cost', 1, 10000);
    $restock = numberField('restock', 'Units to add', 0, 10000);
    $active = numberField('active', 'Visibility', 0, 1);
    return transaction($db, function () use ($db, $reward, $cost, $restock, $active) {
        $lookup = $db->prepare('SELECT stock FROM rewards WHERE id = ? FOR UPDATE');
        $lookup->execute([$reward]);
        $stock = $lookup->fetchColumn();
        if ($stock === false || (int) $stock + $restock > 10000) {
            throw new FormError('Choose an existing reward and keep stock at or below 10,000 units.');
        }
        $update = $db->prepare('UPDATE rewards SET cost = ?, stock = stock + ?, active = ? WHERE id = ?');
        $update->execute([$cost, $restock, $active, $reward]);
        return 'Reward updated.';
    });
}

function revokeCode(PDO $db): string
{
    $revoke = $db->prepare('UPDATE box_codes SET revoked_at = NOW() WHERE id = ? AND claimed_at IS NULL AND revoked_at IS NULL');
    $revoke->execute([numberField('code_id', 'Code', 1, 4294967295)]);
    if ($revoke->rowCount() !== 1) {
        throw new FormError('Only unused codes can be voided.');
    }
    return 'Box code voided.';
}

function fulfillRedemption(PDO $db): string
{
    $update = $db->prepare('UPDATE redemptions SET fulfilled_at = NOW() WHERE id = ? AND fulfilled_at IS NULL');
    $update->execute([numberField('redemption', 'Redemption', 1, 4294967295)]);
    if ($update->rowCount() !== 1) {
        throw new FormError('That redemption is unavailable or was already fulfilled.');
    }
    return 'Redemption marked fulfilled.';
}
