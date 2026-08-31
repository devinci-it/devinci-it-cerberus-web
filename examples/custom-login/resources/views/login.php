<?php
/**
 * The login form itself — this is the piece CerberusWeb never sees or renders
 * in 'app' login mode. It's plain markup wrapped in OUR OWN layout (see
 * layout.php), styled to match the rest of Northwind Ops rather than
 * CerberusWeb's default card.
 *
 * Field names are our choice — CerberusWeb never sees them. We define them
 * once, as LOGIN_FIELD_PASSWORD / LOGIN_FIELD_CSRF (src/support.php), and use
 * those constants here AND in public/index.php's $_POST read, so the two
 * ends of the form can't drift out of sync.
 *
 * @var string   $csrfToken
 * @var string   $loginPath
 * @var string|null $error
 * @var int|null $lockedUntil
 */
$locked = $lockedUntil !== null;
?>
<div style="max-width:360px;margin:0 auto;">
    <h1 style="font-size:20px;margin:0 0 4px;">Sign in</h1>
    <p style="color:#6b7075;margin:0 0 20px;">Northwind Ops is password protected. Enter the shared access password.</p>

    <?php if ($error !== null && $error !== ''): ?>
        <div role="alert" style="background:#fdecec;border:1px solid #f5c2c2;color:#a12622;padding:10px 12px;border-radius:6px;margin-bottom:16px;font-size:13px;">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e($loginPath) ?>" autocomplete="off">
        <input type="hidden" name="<?= LOGIN_FIELD_CSRF ?>" value="<?= e($csrfToken) ?>">

        <label for="password" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">Password</label>
        <input
            id="password" name="<?= LOGIN_FIELD_PASSWORD ?>" type="password" autofocus <?= $locked ? 'disabled' : '' ?>
            style="width:100%;padding:10px 12px;font-size:15px;border:1px solid #d8e3dd;border-radius:6px;"
        >

        <button type="submit" <?= $locked ? 'disabled' : '' ?>
            style="margin-top:14px;width:100%;padding:10px 12px;font-weight:600;color:#fff;background:#0f6e4f;border:0;border-radius:6px;cursor:pointer;">
            <?= $locked ? 'Locked' : 'Sign in' ?>
        </button>
    </form>
</div>
