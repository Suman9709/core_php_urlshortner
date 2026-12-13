<?php
session_start();
require_once __DIR__ . '/../src/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $longUrl = trim($_POST['url'] ?? '');
    $alias   = trim($_POST['alias'] ?? '');

    // Let people paste "example.com" without the scheme
    if ($longUrl !== '' && !preg_match('#^[a-z][a-z0-9+.-]*://#i', $longUrl)) {
        $longUrl = 'https://' . $longUrl;
    }

    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($longUrl === '') {
        $error = 'Please enter a URL.';
    } elseif (!is_valid_url($longUrl)) {
        $error = 'Please enter a valid http:// or https:// URL.';
    } elseif ($alias !== '' && !is_valid_alias($alias)) {
        $error = 'Alias must be 3–16 characters: letters, numbers, - or _.';
    } else {
        try {
            $code = create_short_url($longUrl, $alias);
            // Post/Redirect/Get: refreshing the page won't resubmit the form
            $_SESSION['last_code'] = $code;
            header('Location: ' . base_url() . '/');
            exit;
        } catch (InvalidArgumentException $ex) {
            $error = $ex->getMessage();
        } catch (Throwable $ex) {
            $error = 'Something went wrong. Please try again.';
        }
    }
}

$result = null;
if (!empty($_SESSION['last_code'])) {
    $result = find_by_code($_SESSION['last_code']);
    unset($_SESSION['last_code']);
}

$recent = recent_urls(10);
$stats  = total_stats();
$base   = base_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shortly: URL Shortener</title>
    <link rel="stylesheet" href="<?= e($base) ?>/assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a href="<?= e($base) ?>/" class="logo">short<span>ly</span></a>
        <div class="header-stats">
            <span><strong id="total-links"><?= number_format((int) $stats['links']) ?></strong> links</span>
            <span><strong id="total-clicks"><?= number_format((int) $stats['clicks']) ?></strong> clicks</span>
        </div>
    </div>
</header>

<main class="container">
    <section class="hero">
        <h1>Make long links short.</h1>
        <p>Paste a URL, get a short link you can share anywhere, and see how many times it was clicked.</p>
    </section>

    <section class="card">
        <form method="post" action="<?= e($base) ?>/" class="shorten-form" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label for="url" class="label">Long URL</label>
            <div class="row">
                <input type="text" id="url" name="url" placeholder="https://example.com/a/very/long/link"
                       value="<?= e($error ? ($_POST['url'] ?? '') : '') ?>" autocomplete="off" required autofocus>
                <button type="submit" class="btn">Shorten</button>
            </div>

            <details class="alias" <?= ($error && !empty($_POST['alias'])) ? 'open' : '' ?>>
                <summary>Custom alias (optional)</summary>
                <div class="alias-row">
                    <span class="prefix"><?= e(preg_replace('#^https?://#', '', $base)) ?>/</span>
                    <input type="text" name="alias" placeholder="my-link" maxlength="16"
                           value="<?= e($error ? ($_POST['alias'] ?? '') : '') ?>">
                </div>
            </details>
        </form>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($result): $short = $base . '/' . $result['short_code']; ?>
            <div class="result">
                <p class="result-label">Your short link is ready</p>
                <div class="row">
                    <input type="text" id="short-url" value="<?= e($short) ?>" readonly>
                    <button type="button" class="btn btn-copy" data-copy="<?= e($short) ?>">Copy</button>
                </div>
                <p class="result-original">→ <?= e($result['long_url']) ?></p>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Recent links</h2>
        <?php if (!$recent): ?>
            <p class="empty">No links yet. Shorten your first URL above.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Short link</th>
                        <th>Original URL</th>
                        <th class="num">Clicks</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recent as $row): $short = $base . '/' . $row['short_code']; ?>
                        <tr>
                            <td><a href="<?= e($short) ?>" target="_blank" rel="noopener"><?= e($row['short_code']) ?></a></td>
                            <td class="long" title="<?= e($row['long_url']) ?>"><?= e($row['long_url']) ?></td>
                            <td class="num" data-clicks="<?= e($row['short_code']) ?>"><?= number_format((int) $row['clicks']) ?></td>
                            <td class="date"><?= e(date('d M Y', strtotime($row['created_at']))) ?></td>
                            <td><button type="button" class="btn-link btn-copy" data-copy="<?= e($short) ?>">Copy</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<footer class="site-footer">
    <div class="container">Built with core PHP &amp; MySQL</div>
</footer>

<script>
document.querySelectorAll('.btn-copy').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var text = btn.getAttribute('data-copy');
        var done = function () {
            var old = btn.textContent;
            btn.textContent = 'Copied!';
            btn.classList.add('copied');
            setTimeout(function () { btn.textContent = old; btn.classList.remove('copied'); }, 1500);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            var t = document.createElement('textarea');
            t.value = text; document.body.appendChild(t); t.select();
            document.execCommand('copy'); document.body.removeChild(t); done();
        }
    });
});

// ---- Live click counts ----
var statsUrl = <?= json_encode($base . '/stats.php') ?>;

function refreshStats() {
    fetch(statsUrl, { cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            document.getElementById('total-links').textContent = data.links.toLocaleString();
            document.getElementById('total-clicks').textContent = data.clicks.toLocaleString();
            Object.keys(data.items).forEach(function (code) {
                var cell = document.querySelector('[data-clicks="' + CSS.escape(code) + '"]');
                if (cell) cell.textContent = data.items[code].toLocaleString();
            });
        })
        .catch(function () {});
}

// Refresh when you come back to this tab, shortly after clicking a link, and every 10s
document.addEventListener('visibilitychange', function () {
    if (!document.hidden) refreshStats();
});
window.addEventListener('focus', refreshStats);
document.querySelectorAll('td a[target="_blank"]').forEach(function (a) {
    a.addEventListener('click', function () { setTimeout(refreshStats, 1000); });
});
setInterval(function () { if (!document.hidden) refreshStats(); }, 10000);
</script>
</body>
</html>
