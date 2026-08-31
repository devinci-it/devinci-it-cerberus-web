<?php /** @var array $notes @var string $csrf @var ?string $error @var callable $e */ ?>
<h1>Dashboard</h1>
<p class="lead">You're past the gate. These notes are read from a flat JSON file.</p>

<?php if (!empty($error)): ?>
    <div class="error"><?= $e($error) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Add a note</h3>
    <form method="post" action="/dashboard/notes">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <div class="field">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" required>
        </div>
        <div class="field">
            <label for="body">Body</label>
            <textarea id="body" name="body" rows="3"></textarea>
        </div>
        <button type="submit">Save note</button>
    </form>
</div>

<div class="card">
    <h3>Recent security events</h3>
    <p style="margin:6px 0 12px;color:var(--muted);font-size:13px">Written by the CerberusWeb audit log.</p>
    <?php if (empty($events)): ?>
        <p style="color:var(--muted)">No events yet.</p>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <?php foreach ($events as $ev): ?>
                <tr style="border-top:1px solid var(--border)">
                    <td style="padding:6px 8px 6px 0;white-space:nowrap;color:var(--muted)"><?= $e($ev['ts'] ?? '') ?></td>
                    <td style="padding:6px 8px"><code><?= $e($ev['event'] ?? '') ?></code></td>
                    <td style="padding:6px 0;color:var(--muted)"><?= $e($ev['ip'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<?php foreach ($notes as $note): ?>
    <div class="card">
        <h3><?= $e($note['title'] ?? '') ?></h3>
        <time><?= $e($note['created_at'] ?? '') ?></time>
        <?php if (!empty($note['body'])): ?><p><?= $e($note['body']) ?></p><?php endif; ?>
    </div>
<?php endforeach; ?>
