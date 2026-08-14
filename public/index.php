<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/ProductRepository.php';
require_once __DIR__ . '/../src/ApiClient.php';
require_once __DIR__ . '/../src/layout.php';

$repo = new ProductRepository();
$api  = new ApiClient();

// ---- Handle the "Add Product" modal submit (posts to this same page) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data   = $repo->sanitize($_POST);
    $errors = $repo->validate($data);

    if (!$errors) {
        // The category NAME is resolved from System 2's API (never from its DB).
        $cat = $api->category((int) $data['category_id']);
        if (!$cat['ok'] || empty($cat['data']['category_name'])) {
            $errors[] = 'Could not verify the category with the Category Microservice: '
                      . ($cat['error'] ?? 'unknown error');
        } else {
            $data['category_name'] = $cat['data']['category_name'];
            $repo->create($data);
            flash('success', 'Product "' . $data['product_name'] . '" was added successfully.');
            header('Location: /index.php');
            exit;
        }
    }

    flash('danger', 'Could not add the product: ' . implode(' ', $errors));
    header('Location: /index.php');
    exit;
}

$q          = trim((string) ($_GET['q'] ?? ''));
$categoryId = (string) ($_GET['category_id'] ?? '');
$status     = (string) ($_GET['status'] ?? '');

$rows  = $repo->search($q, $categoryId, $status);
$stats = $repo->stats();

// The category FILTER list also comes from System 2 - fetched server-side with cURL.
$cats = $api->categories();

render_header('Products', 'list');
?>
<h1>Product Inventory Dashboard</h1>

<div class="cards">
  <div class="card"><h3>Total Products</h3><div class="value"><?= $stats['total'] ?></div></div>
  <div class="card"><h3>Active Products</h3><div class="value" style="color:#198754"><?= $stats['active'] ?></div></div>
  <div class="card"><h3>Categories Used</h3><div class="value"><?= $stats['categories'] ?></div></div>
  <div class="card"><h3>Inventory Value</h3><div class="value"><?= money($stats['value']) ?></div></div>
  <div class="card"><h3>Low Stock (&lt;10)</h3><div class="value" style="color:#dc3545"><?= $stats['lowstock'] ?></div></div>
</div>

<?php if (!$cats['ok']): ?>
  <div class="alert alert-danger">
    <strong>Category service warning:</strong> <?= e($cats['error']) ?>
    The category filter is unavailable until System 2 (port 81) is running.
  </div>
<?php endif; ?>

<div class="panel">
  <form method="get" class="toolbar">
    <div class="form-row">
      <label for="q">Search by product name</label>
      <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. Laptop">
    </div>
    <div class="form-row">
      <label for="filter_category">Filter by category</label>
      <select id="filter_category" name="category_id" <?= $cats['ok'] ? '' : 'disabled' ?>>
        <option value="">All categories</option>
        <?php foreach ($cats['data'] as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (string) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['category_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row">
      <label for="filter_status">Filter by status</label>
      <select id="filter_status" name="status">
        <option value="">All statuses</option>
        <option value="active"   <?= $status === 'active'   ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
    </div>
    <div class="form-row" style="flex:0 0 auto">
      <button class="btn" type="submit">Apply</button>
      <a class="btn btn-outline" href="/index.php">Reset</a>
      <button type="button" class="btn btn-success" id="btn-add-product">+ Add Product</button>
    </div>
  </form>
</div>

<div class="panel">
  <div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Product Name</th><th>Category</th>
        <th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th>
        <th>Status</th><th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8"><div class="empty">
        No products found<?= ($q !== '' || $categoryId !== '' || $status !== '') ? ' for the current filters' : '' ?>.
        <a href="#" onclick="document.getElementById('btn-add-product').click();return false;">Add a product</a>.
      </div></td></tr>
    <?php else: foreach ($rows as $r):
        $line = (int) $r['quantity'] * (float) $r['unit_price']; ?>
      <tr>
        <td><?= (int) $r['id'] ?></td>
        <td><strong><?= e($r['product_name']) ?></strong></td>
        <td><?= e($r['category_name']) ?></td>
        <td class="text-end">
          <?= (int) $r['quantity'] ?>
          <?php if ((int) $r['quantity'] < 10): ?> <span class="badge badge-warn">Low</span><?php endif; ?>
        </td>
        <td class="text-end"><?= money((float) $r['unit_price']) ?></td>
        <td class="text-end"><?= money($line) ?></td>
        <td><?= badge($r['status']) ?></td>
        <td class="text-end" style="white-space:nowrap">
          <a class="btn btn-sm btn-outline" href="/view.php?id=<?= (int) $r['id'] ?>">View</a>
          <a class="btn btn-sm btn-outline" href="/edit.php?id=<?= (int) $r['id'] ?>">Edit</a>
          <form method="post" action="/delete.php" style="display:inline"
                onsubmit="return confirm('Permanently delete &quot;<?= e($r['product_name']) ?>&quot;?\nThis cannot be undone.');">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>

<!-- ===== Add Product modal (native <dialog>, no JS library) =====
     Posts back to this same page; the handler at the top of the file does the
     server-side validation. The category <select> keeps id="category_id" so
     assets/categories.js fills it from System 2's API - nothing hardcoded. -->
<dialog id="modal-product">
  <form method="post" action="/index.php" novalidate>
    <div class="modal-head">
      <h2>Add Product</h2>
      <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-row">
        <label for="m_product_name">Product Name *</label>
        <input type="text" id="m_product_name" name="product_name" maxlength="150" required>
      </div>
      <div class="form-row">
        <label for="m_description">Description</label>
        <textarea id="m_description" name="description" maxlength="2000"></textarea>
      </div>
      <div class="grid-2">
        <div class="form-row">
          <label for="category_id">Category * <span class="help">(loaded from System 2 API)</span></label>
          <select id="category_id" name="category_id" required data-selected="">
            <option value="">Loading categories...</option>
          </select>
          <div id="category-status" class="alert alert-info" style="margin-top:8px"></div>
        </div>
        <div class="form-row">
          <label for="m_status">Status *</label>
          <select id="m_status" name="status" required>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-row">
          <label for="m_quantity">Quantity *</label>
          <input type="number" id="m_quantity" name="quantity" min="0" step="1" required value="0">
        </div>
        <div class="form-row">
          <label for="m_unit_price">Unit Price *</label>
          <input type="number" id="m_unit_price" name="unit_price" min="0" step="0.01" required value="0.00">
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-outline" data-close>Cancel</button>
      <button type="submit" class="btn btn-success">Save Product</button>
    </div>
  </form>
</dialog>

<script src="/assets/categories.js"></script>
<script>
(function () {
  var dlg = document.getElementById('modal-product');
  var btn = document.getElementById('btn-add-product');
  if (!dlg || !btn || typeof dlg.showModal !== 'function') return; // old browser -> plain link
  btn.addEventListener('click', function (ev) {
    ev.preventDefault();
    dlg.showModal();
    document.getElementById('m_product_name').focus();
  });
  dlg.querySelectorAll('[data-close]').forEach(function (b) {
    b.addEventListener('click', function () { dlg.close(); });
  });
})();
</script>
<?php render_footer();
