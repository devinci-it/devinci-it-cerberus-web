<?php
/**
 * @var string $content       Pre-rendered inner HTML (trusted; built by our own views).
 * @var string $title
 * @var bool   $authenticated
 */
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Northwind Ops</title>
<style>
    :root { color-scheme: light dark; --brand: #0f6e4f; --ink: #16241d; --bg: #f2f7f4; --card: #fff; --border: #d8e3dd; }
    * { box-sizing: border-box; }
    body { margin: 0; font: 15px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--ink); }
    header.site { background: var(--brand); color: #fff; }
    header.site .bar { max-width: 720px; margin: 0 auto; padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; }
    header.site .brand { font-weight: 700; letter-spacing: .02em; text-decoration: none; color: #fff; }
    header.site nav a { color: #d9f2e6; text-decoration: none; margin-left: 18px; font-size: 14px; }
    header.site nav a:hover { color: #fff; text-decoration: underline; }
    main { max-width: 720px; margin: 0 auto; padding: 40px 24px; }
    footer.site { text-align: center; color: #6b7075; font-size: 12px; padding: 24px; }
    @media (prefers-color-scheme: dark) {
        :root { --ink: #e4e6eb; --bg: #10140f; --card: #16241c; --border: #223229; }
    }
</style>
</head>
<body>
<header class="site">
    <div class="bar">
        <a class="brand" href="/">Northwind Ops</a>
        <?= view('partials/nav', ['authenticated' => $authenticated]) ?>
    </div>
</header>
<main>
<?= $content ?>
</main>
<footer class="site">Northwind Ops — internal tools, gated by <a href="https://github.com/devinci-it/cerberus-web">CerberusWeb</a></footer>
</body>
</html>
