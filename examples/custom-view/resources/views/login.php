<?php
/**
 * Custom login template, wired via config/gateway.php's 'view_path'.
 *
 * CerberusWeb still owns /login entirely — routing, CSRF issuance/validation,
 * throttling, session establishment. This file only controls what's rendered.
 * It must accept exactly the variables LoginRenderer passes (see
 * src/View/LoginRenderer.php in the library and the default template at
 * resources/views/login.php for the full contract); nothing here is
 * pre-escaped except $csrfField, so escape everything else same as the
 * default template does.
 *
 * @var string      $title
 * @var string      $heading
 * @var string      $message
 * @var string|null $error
 * @var string      $csrfToken
 * @var string      $csrfField   Pre-built <input type="hidden" ...>, safe to echo.
 * @var string      $action
 * @var string      $fieldName
 * @var int|null    $lockedUntil
 */
$e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$locked = $lockedUntil !== null;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $e($title) ?></title>
<style>
    :root { color-scheme: dark; }
    * { box-sizing: border-box; }
    body {
        margin: 0; min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr;
        font: 15px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        background: #0b1220; color: #e6ebf5;
    }
    .brand { display: flex; flex-direction: column; justify-content: center; padding: 48px; background: #101a30; }
    .brand .mark { width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg,#5b8def,#7c5bef); margin-bottom: 20px; }
    .brand h2 { margin: 0 0 8px; font-size: 22px; }
    .brand p { margin: 0; color: #93a1c2; max-width: 320px; }
    .panel { display: flex; align-items: center; justify-content: center; padding: 24px; }
    .card { width: 100%; max-width: 340px; }
    h1 { font-size: 20px; margin: 0 0 6px; }
    p.sub { margin: 0 0 24px; color: #93a1c2; font-size: 14px; }
    label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    input[type=password] {
        width: 100%; padding: 11px 12px; font-size: 15px; border: 1px solid #2a3550;
        border-radius: 8px; background: #101a30; color: inherit;
    }
    input[type=password]:focus { outline: 2px solid #5b8def; outline-offset: 0; border-color: #5b8def; }
    button {
        margin-top: 16px; width: 100%; padding: 11px 12px; font-size: 15px; font-weight: 600;
        color: #0b1220; background: #5b8def; border: 0; border-radius: 8px; cursor: pointer;
    }
    button:hover { background: #7c9ff2; }
    button:disabled { background: #445070; color: #93a1c2; cursor: not-allowed; }
    .error { margin: 0 0 16px; padding: 10px 12px; font-size: 13px; border-radius: 8px;
        background: #3a1622; border: 1px solid #6e2338; color: #ff9db4; }
    @media (max-width: 700px) { body { grid-template-columns: 1fr; } .brand { display: none; } }
</style>
</head>
<body>
    <div class="brand">
        <div class="mark"></div>
        <h2>Beacon Analytics</h2>
        <p>A completely different look from CerberusWeb's default card — proof that <code>view_path</code> hands you the whole page.</p>
    </div>
    <div class="panel">
        <div class="card">
            <h1><?= $e($heading) ?></h1>
            <p class="sub"><?= $e($message) ?></p>

            <?php if ($error !== null && $error !== ''): ?>
                <div class="error" role="alert"><?= $e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= $e($action) ?>" autocomplete="off">
                <?= $csrfField /* pre-built hidden input, safe to echo as-is */ ?>
                <label for="beacon-pass">Password</label>
                <input
                    id="beacon-pass"
                    type="password"
                    name="<?= $e($fieldName) ?>"
                    autofocus
                    <?= $locked ? 'disabled' : '' ?>
                >
                <button type="submit" <?= $locked ? 'disabled' : '' ?>>
                    <?= $locked ? 'Locked' : 'Sign in' ?>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
