<?php /** @var string $path @var callable $e */ ?>
<h1>404 — Not found</h1>
<p class="lead">No route for <code><?= $e($path ?? '') ?></code>.</p>
<p><a class="btn-link" href="/">Back to home</a></p>
