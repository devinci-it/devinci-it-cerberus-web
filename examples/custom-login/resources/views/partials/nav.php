<?php
/** @var bool $authenticated */
?>
<nav>
    <a href="/">Home</a>
    <?php if ($authenticated): ?>
        <a href="/dashboard">Dashboard</a>
        <a href="/logout">Log out</a>
    <?php else: ?>
        <a href="/login">Log in</a>
    <?php endif; ?>
</nav>
