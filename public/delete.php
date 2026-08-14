<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/ProductRepository.php';
require_once __DIR__ . '/../src/layout.php';

// POST-only: the confirm dialog on the list page submits this form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    flash('danger', 'Invalid delete request.');
    header('Location: /index.php');
    exit;
}

$repo = new ProductRepository();
$id   = (int) ($_POST['id'] ?? 0);
$row  = $id > 0 ? $repo->find($id) : null;

if (!$row) {
    flash('danger', 'Product not found.');
} else {
    $repo->delete($id);
    flash('success', 'Product "' . $row['product_name'] . '" was deleted.');
}

header('Location: /index.php');
