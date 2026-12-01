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
        <link rel="icon" href="favicon.ico" sizes="32x32">
        <?php require __DIR__ . '/styles.php'; ?>
    </head>
    <body class="<?= $signedIn ? ($owner ? 'owner-page' : 'customer-page') : 'guest-page' ?>">
        <header class="bar"><div class="frame bar-inner">
            <a class="brand" href="<?= $owner ? 'owner.php' : './' ?>"><span class="brand-mark" aria-hidden="true"></span> Box Rewards</a>
            <?php if ($signedIn): ?>
                <form method="post" action="<?= $owner ? 'owner.php' : './' ?>"><?php csrfField(); ?><button class="secondary" name="action" value="logout">Sign out</button></form>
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

function authPage(bool $owner, bool $register, ?string $error, bool $reset = false): void
{
    $title = $owner ? 'Factory sign-in' : ($reset ? 'Reset your password' : ($register ? 'Create an account' : 'Customer sign-in'));
    pageStart($title, $owner, false);
    ?>
    <div class="signin">
        <section class="intro">
            <img class="signin-art" src="assets/rewards-boxes.webp" alt="" decoding="async">
            <div class="intro-copy">
                <h1><?= $owner ? 'Manage your loyalty program.' : 'Turn box codes into rewards.' ?></h1>
                <p><?= $owner
                    ? 'Issue codes, manage stock, and fulfill customer requests from one dashboard.'
                    : 'Find the code inside your product box, claim points, and redeem a reward.' ?></p>
            </div>
        </section>
        <section class="panel auth-panel">
            <h2><?= escape($title) ?></h2>
            <?php showFeedback($error); ?>
            <?php if ($reset): ?><p class="muted">Enter the one-time code provided by the factory owner.</p><?php endif; ?>
            <?php if (!$owner && isset($_SESSION['pending_box_code'])): ?><p class="message success">Your scanned box code will be ready after sign-in.</p><?php endif; ?>
            <form class="stack" method="post">
                <?php csrfField(); ?>
                <?php if ($register): ?>
                    <label>Name <input name="name" autocomplete="name" value="<?= escape(post('name')) ?>" required></label>
                <?php endif; ?>
                <?php if ($owner): ?>
                    <label>Username <input name="username" autocomplete="username" spellcheck="false" maxlength="40" value="<?= escape(post('username')) ?>" required></label>
                <?php else: ?>
                    <label>Email <input type="email" name="email" autocomplete="username" value="<?= escape(post('email')) ?>" required></label>
                <?php endif; ?>
                <?php if ($reset): ?><label>Reset code <input name="reset_code" maxlength="50" autocomplete="off" required></label><?php endif; ?>
                <label><?= $reset ? 'New password' : 'Password' ?> <input type="password" name="password" autocomplete="<?= $register || $reset ? 'new-password' : 'current-password' ?>" <?= $register || $reset ? 'minlength="10"' : '' ?> required></label>
                <button name="action" value="<?= $reset ? 'reset' : ($register ? 'register' : 'login') ?>"><?= $reset ? 'Save password' : ($register ? 'Create account' : 'Sign in') ?></button>
            </form>
            <?php if (!$owner): ?>
                <p class="muted">
                    <a href="<?= $register || $reset ? './' : '?mode=register' ?>"><?= $register || $reset ? 'Back to sign-in' : 'Create an account' ?></a>
                    <?php if (!$register && !$reset): ?> · <a href="?mode=reset">Reset password</a><?php endif; ?>
                </p>
            <?php endif; ?>
        </section>
    </div>
    <?php
    pageEnd();
}
