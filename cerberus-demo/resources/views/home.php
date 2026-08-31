<?php /** @var callable $e */ ?>
<h1>Public landing page</h1>
<p class="lead">This page is in the gateway's <code>except</code> list, so anyone can see it without signing in.</p>

<div class="card">
    <h3>Try the gate</h3>
    <p>The <a class="btn-link" href="/dashboard">Dashboard</a> is protected. Opening it while signed out
       sends you to the login page; after you enter the password you land back on the dashboard.</p>
</div>

<div class="card">
    <h3>What's wired up</h3>
    <p style="margin-top:12px">
        <code>GET /</code> — public (this page)<br>
        <code>GET /health</code> — public JSON, for monitors<br>
        <code>GET /dashboard</code> — protected<br>
        <code>POST /dashboard/notes</code> — protected, app-level CSRF<br>
        <code>/gateway</code> and <code>/gateway/logout</code> — handled by CerberusWeb, not the app router
    </p>
</div>
