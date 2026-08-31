<?php /** @var string $title @var string $content */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($title ?? 'CerberusWeb Demo') ?></title>
<style>
    :root {
        color-scheme: light dark;
        --bg: #f4f5f7; --surface: #fff; --border: #e2e4e8; --text: #1c1e21;
        --muted: #6b7075; --accent: #1c1e21; --focus: #3b5bdb;
        --err-bg: #fdecec; --err-border: #f5c2c2; --err-text: #a12622;
    }
    @media (prefers-color-scheme: dark) {
        :root {
            --bg: #16181c; --surface: #1f2226; --border: #2c3036; --text: #e4e6eb;
            --muted: #9aa0a6; --accent: #e4e6eb;
            --err-bg: #3a1e1e; --err-border: #5c2a2a; --err-text: #f5a3a3;
        }
    }
    * { box-sizing: border-box; }
    body {
        margin: 0; background: var(--bg); color: var(--text);
        font: 15px/1.6 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    header.top {
        border-bottom: 1px solid var(--border); background: var(--surface);
    }
    .wrap { max-width: 760px; margin: 0 auto; padding: 0 20px; }
    nav { display: flex; gap: 18px; align-items: center; height: 56px; }
    nav .brand { font-weight: 600; margin-right: auto; }
    nav a { color: var(--text); text-decoration: none; font-size: 14px; }
    nav a:hover { text-decoration: underline; }
    nav a.logout { color: var(--muted); }
    main { padding: 32px 0 64px; }
    h1 { font-size: 22px; margin: 0 0 4px; }
    p.lead { color: var(--muted); margin: 0 0 24px; }
    .card {
        background: var(--surface); border: 1px solid var(--border); border-radius: 10px;
        padding: 20px; margin-bottom: 16px;
    }
    .card h3 { margin: 0 0 6px; font-size: 15px; }
    .card time { color: var(--muted); font-size: 12px; }
    .card p { margin: 8px 0 0; }
    label { display: block; font-size: 13px; font-weight: 600; margin: 0 0 6px; }
    input[type=text], textarea {
        width: 100%; padding: 9px 11px; font: inherit; color: inherit;
        background: var(--bg); border: 1px solid var(--border); border-radius: 6px;
    }
    input:focus, textarea:focus { outline: 2px solid var(--focus); outline-offset: 0; }
    .field { margin-bottom: 12px; }
    button {
        padding: 9px 16px; font: inherit; font-weight: 600; color: var(--bg);
        background: var(--accent); border: 0; border-radius: 6px; cursor: pointer;
    }
    .error { background: var(--err-bg); border: 1px solid var(--err-border); color: var(--err-text);
        padding: 10px 12px; border-radius: 6px; font-size: 13px; margin-bottom: 16px; }
    code { background: var(--bg); border: 1px solid var(--border); border-radius: 4px; padding: 1px 5px; font-size: 13px; }
    a.btn-link { color: var(--focus); text-decoration: none; }
</style>
</head>
<body>
    <header class="top"><div class="wrap"><?php include __DIR__ . '/partials/nav.php'; ?></div></header>
    <main><div class="wrap"><?= $content ?></div></main>
</body>
</html>
