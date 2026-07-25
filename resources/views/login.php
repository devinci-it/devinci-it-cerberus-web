<?php
/**
 * Default login view. Overridable via Config::viewPath.
 *
 * Variables in scope (all pre-escaped where they are interpolated below except
 * where noted): $title, $heading, $message, $error, $csrfToken, $action,
 * $fieldName, $csrfField, $lockedUntil.
 *
 * @var string      $title
 * @var string      $heading
 * @var string      $message
 * @var string|null $error
 * @var string      $csrfToken
 * @var string      $action
 * @var string      $fieldName
 * @var string      $csrfField
 * @var int|null    $lockedUntil
 */
$e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $e($title) ?></title>
<style>
    :root { color-scheme: light dark; }
    * { box-sizing: border-box; }
    body {
        margin: 0; min-height: 100vh; display: grid; place-items: center;
        font: 15px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        background: #f4f5f7; color: #1c1e21; padding: 24px;
    }
    .card {
        width: 100%; max-width: 380px; background: #fff; border: 1px solid #e2e4e8;
        border-radius: 10px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,.06);
    }
    h1 { font-size: 18px; margin: 0 0 6px; font-weight: 600; }
    p.sub { margin: 0 0 20px; color: #6b7075; font-size: 14px; }
    label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    input[type=password] {
        width: 100%; padding: 10px 12px; font-size: 15px; border: 1px solid #ccd0d5;
        border-radius: 6px; background: #fff; color: inherit;
    }
    input[type=password]:focus { outline: 2px solid #3b5bdb; outline-offset: 0; border-color: #3b5bdb; }
    button {
        margin-top: 16px; width: 100%; padding: 10px 12px; font-size: 15px; font-weight: 600;
        color: #fff; background: #1c1e21; border: 0; border-radius: 6px; cursor: pointer;
    }
    button:hover { background: #33373b; }
    button:disabled { background: #9aa0a6; cursor: not-allowed; }
    .error { margin: 0 0 16px; padding: 10px 12px; font-size: 13px; border-radius: 6px;
        background: #fdecec; border: 1px solid #f5c2c2; color: #a12622; }
    footer { margin-top: 20px; text-align: center; font-size: 12px; color: #9aa0a6; }
    @media (prefers-color-scheme: dark) {
        body { background: #16181c; color: #e4e6eb; }
        .card { background: #1f2226; border-color: #2c3036; box-shadow: none; }
        p.sub { color: #9aa0a6; }
        input[type=password] { background: #16181c; border-color: #3a3f45; }
        button { background: #e4e6eb; color: #16181c; }
        button:hover { background: #cfd2d6; }
        .error { background: #3a1e1e; border-color: #5c2a2a; color: #f5a3a3; }
    }
</style>
</head>
<body>
    <div class="card">
        <h1><?= $e($heading) ?></h1>
        <p class="sub"><?= $e($message) ?></p>

        <?php if ($error !== null && $error !== ''): ?>
            <div class="error" role="alert"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $e($action) ?>" autocomplete="off">
            <?= $csrfField /* pre-built hidden input, safe */ ?>
            <label for="pwgw-pass">Password</label>
            <input
                id="pwgw-pass"
                type="password"
                name="<?= $e($fieldName) ?>"
                autofocus
                <?= $lockedUntil !== null ? 'disabled' : '' ?>
            >
            <button type="submit" <?= $lockedUntil !== null ? 'disabled' : '' ?>>
                <?= $lockedUntil !== null ? 'Locked' : 'Unlock' ?>
            </button>
        </form>

        <footer>Protected by devinci-it/cerberus-web</footer>
    </div>
</body>
</html>
