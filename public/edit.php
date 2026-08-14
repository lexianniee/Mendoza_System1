<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/ProductRepository.php';
require_once __DIR__ . '/../src/ApiClient.php';
require_once __DIR__ . '/../src/layout.php';

$repo = new ProductRepository();
$api  = new ApiClient();

$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $id > 0 ? $repo->find($id) : null;

if (!$row) {
    flash('danger', 'Product not found.');
    header('Location: /index.php');
    exit;
}

$errors = [];
$data   = [
    'product_name' => $row['product_name'],
    'description'  => (string) $row['description'],
    'category_id'  => (string) $row['category_id'],
    'quantity'     => (string) $row['quantity'],
    'unit_price'   => (string) $row['unit_price'],
    'status'       => $row['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data   = $repo->sanitize($_POST);
    $errors = $repo->validate($data);

    if (!$errors) {
        // Re-read the name from System 2 so a renamed category stays in sync.
        $cat = $api->category((int) $data['category_id']);
        if (!$cat['ok'] || empty($cat['data']['category_name'])) {
            $errors[] = 'Could not verify the category with the Category Microservice: '
                      . ($cat['error'] ?? 'unknown error');
        } else {
            $data['category_name'] = $cat['data']['category_name'];
            $repo->update($id, $data);
            flash('success', 'Product updated successfully.');
            header('Location: /index.php');
            exit;
        }
    }
}

render_header('Edit Product', 'list');
?>
<h1>Edit Product #<?= (int) $id ?></h1>

<?php if ($errors): ?>
  <div class="alert alert-danger"><strong>Please fix:</strong>
    <ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="panel">
  <form method="post" novalidate>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <div class="form-row">
      <label for="product_name">Product Name *</label>
      <input type="text" id="product_name" name="product_name" maxlength="150" required
             value="<?= e($data['product_name']) ?>">
    </div>

    <div class="form-row">
      <label for="description">Description</label>
      <textarea id="description" name="description" maxlength="2000"><?= e($data['description']) ?></textarea>
    </div>

    <div class="grid-2">
      <div class="form-row">
        <label for="category_id">Category * <span class="help">(loaded from System 2 API)</span></label>
        <!-- data-selected tells categories.js which option to pre-select. -->
        <select id="category_id" name="category_id" required data-selected="<?= e($data['category_id']) ?>">
          <option value="">Loading categories...</option>
        </select>
        <div id="category-status" class="alert alert-info" style="margin-top:8px"></div>
        <p class="help">Currently saved: <strong><?= e($row['category_name']) ?></strong> (id <?= (int) $row['category_id'] ?>)</p>
      </div>

      <div class="form-row">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
          <option value="active"   <?= $data['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>
    </div>

    <div class="grid-2">
      <div class="form-row">
        <label for="quantity">Quantity *</label>
        <input type="number" id="quantity" name="quantity" min="0" step="1" required
               value="<?= e($data['quantity']) ?>">
      </div>
      <div class="form-row">
        <label for="unit_price">Unit Price *</label>
        <input type="number" id="unit_price" name="unit_price" min="0" step="0.01" required
               value="<?= e($data['unit_price']) ?>">
      </div>
    </div>

    <button class="btn" type="submit">Update Product</button>
    <a class="btn btn-outline" href="/index.php">Cancel</a>
  </form>
</div>

<script src="/assets/categories.js"></script>
<?php render_footer();
