<?php

declare(strict_types=1);

function pageStart(string $title, bool $owner, bool $signedIn): void
{
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= escape($title) ?> | Box Rewards</title>
        <?php require __DIR__ . '/styles.php'; ?>
    </head>
    <body>
        <header class="bar"><div class="frame bar-inner">
            <a class="brand" href="<?= $owner ? 'owner.php' : './' ?>"><span class="brand-mark" aria-hidden="true">B</span> Box Rewards</a>
            <?php if ($signedIn): ?>
                <form method="post"><?php csrfField(); ?><button class="secondary" name="action" value="logout">Sign out</button></form>
            <?php else: ?>
                <a class="secondary" href="<?= $owner ? './' : 'owner.php' ?>"><?= $owner ? 'Customer portal' : 'Factory sign-in' ?></a>
            <?php endif; ?>
        </div></header>
        <main class="frame main">
    <?php
}

function pageEnd(): void
{
    echo '</main></body></html>';
}

function authPage(bool $owner, bool $register, ?string $error): void
{
    $title = $owner ? 'Factory sign-in' : ($register ? 'Create an account' : 'Customer sign-in');
    pageStart($title, $owner, false);
    ?>
    <div class="signin">
        <section class="intro">
            <h1><?= $owner ? 'Run your rewards program.' : 'Good things come in boxes.' ?></h1>
            <p><?= $owner
                ? 'Issue box codes, manage reward stock, and fulfill customer requests.'
                : 'Find the code inside your product box. Claim points and use them to redeem rewards.' ?></p>
        </section>
        <section class="panel auth-panel">
            <h2><?= escape($title) ?></h2>
            <?php showFeedback($error); ?>
            <form class="stack" method="post">
                <?php csrfField(); ?>
                <?php if ($register): ?>
                    <label>Name <input name="name" autocomplete="name" value="<?= escape(post('name')) ?>" required></label>
                <?php endif; ?>
                <label>Email <input type="email" name="email" autocomplete="username" value="<?= escape(post('email')) ?>" required></label>
                <label>Password <input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'minlength="10"' : '' ?> required></label>
                <button name="action" value="<?= $register ? 'register' : 'login' ?>"><?= $register ? 'Create account' : 'Sign in' ?></button>
            </form>
            <?php if (!$owner): ?>
                <p class="muted"><?= $register ? 'Already registered?' : 'First time here?' ?>
                    <a href="<?= $register ? './' : '?mode=register' ?>"><?= $register ? 'Sign in' : 'Create an account' ?></a>
                </p>
            <?php endif; ?>
        </section>
    </div>
    <?php
    pageEnd();
}
