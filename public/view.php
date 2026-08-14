<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/ProductRepository.php';
require_once __DIR__ . '/../src/ApiClient.php';
require_once __DIR__ . '/../src/layout.php';

$repo = new ProductRepository();
$id   = (int) ($_GET['id'] ?? 0);
$row  = $id > 0 ? $repo->find($id) : null;

if (!$row) {
    flash('danger', 'Product not found.');
    header('Location: /index.php');
    exit;
}

// Live category details straight from System 2's API (proof of integration).
$cat = (new ApiClient())->category((int) $row['category_id']);

render_header('View Product', 'list');
?>
<h1><?= e($row['product_name']) ?></h1>

<div class="panel">
  <div class="table-wrap">
  <table>
    <tbody>
      <tr><th style="width:220px">ID</th><td><?= (int) $row['id'] ?></td></tr>
      <tr><th>Product Name</th><td><?= e($row['product_name']) ?></td></tr>
      <tr><th>Description</th><td><?= e($row['description']) !== '' ? nl2br(e($row['description'])) : '&mdash;' ?></td></tr>
      <tr><th>Category ID</th><td><?= (int) $row['category_id'] ?></td></tr>
      <tr><th>Category Name</th><td><?= e($row['category_name']) ?></td></tr>
      <tr><th>Quantity</th><td><?= (int) $row['quantity'] ?></td></tr>
      <tr><th>Unit Price</th><td><?= money((float) $row['unit_price']) ?></td></tr>
      <tr><th>Total Value</th><td><?= money((int) $row['quantity'] * (float) $row['unit_price']) ?></td></tr>
      <tr><th>Status</th><td><?= badge($row['status']) ?></td></tr>
      <tr><th>Created At</th><td><?= e($row['created_at']) ?></td></tr>
      <tr><th>Updated At</th><td><?= e($row['updated_at']) ?></td></tr>
    </tbody>
  </table>
  </div>
</div>

<div class="panel">
  <h2 style="font-size:1.05rem;margin-top:0">Live category info from System 2 API</h2>
  <?php if ($cat['ok']): ?>
    <p><strong><?= e($cat['data']['category_name']) ?></strong> &middot; <?= badge($cat['data']['status']) ?></p>
    <p class="help"><?= e((string) $cat['data']['description']) ?></p>
  <?php else: ?>
    <div class="alert alert-danger">Category service unavailable: <?= e($cat['error']) ?></div>
  <?php endif; ?>
</div>

<p>
  <a class="btn" href="/edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
  <a class="btn btn-outline" href="/index.php">Back to list</a>
</p>
<?php render_footer();
