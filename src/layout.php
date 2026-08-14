<?php
declare(strict_types=1);

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function badge(string $status): string
{
    $cls = $status === 'active' ? 'badge-active' : 'badge-inactive';
    return '<span class="badge ' . $cls . '">' . e(ucfirst($status)) . '</span>';
}

function money(float $n): string
{
    return '&#8369;' . number_format($n, 2);
}

function flash(?string $type = null, ?string $msg = null): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if ($type !== null) {
        $_SESSION['flash'] = ['type' => $type, 'msg' => (string) $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function render_header(string $title, string $active = ''): void
{
    $f    = flash();
    $host = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))[0];
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> &middot; Product Inventory</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<nav class="navbar">
  <div class="container">
    <span class="brand">Product Inventory &middot; System 1</span>
    <a href="/index.php" class="<?= $active === 'list' ? 'active' : '' ?>">Products</a>
    <span class="spacer"></span>
    <a href="http://<?= e($host) ?>:81/" target="_blank">Category Service &rarr;</a>
  </div>
</nav>
<main class="container">
<?php if ($f): ?>
  <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endif;
}

function render_footer(): void
{
    ?>
</main>
<footer>IT302 Final Performance Task &middot; Mendoza &middot; System 1 (Port 80)</footer>
</body>
</html><?php
}
