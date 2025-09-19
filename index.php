<?php
session_start();

// -------------------- Part 1: Initialize Products --------------------
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            "id" => 1,
            "name" => "Laptop",
            "description" => "A high performance laptop",
            "price" => 1200.50,
            "category" => "Electronics",
            "image" => "https://via.placeholder.com/80"
        ],
        [
            "id" => 2,
            "name" => "Chair",
            "description" => "Comfortable office chair",
            "price" => 150,
            "category" => "Furniture",
            "image" => "https://via.placeholder.com/80"
        ]
    ];
}

$products = &$_SESSION['products']; // reference
$categories = ["Electronics", "Furniture", "Clothing", "Food"];

$errors = [];
$submittedData = [];
$successMessage = "";

// -------------------- Part 2: Handle Delete --------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    foreach ($products as $index => $p) {
        if ($p['id'] === $deleteId) {
            unset($products[$index]);
            $successMessage = "Product deleted successfully!";
            break;
        }
    }
    $products = array_values($products); // reindex
}

// -------------------- Part 3: Handle Add/Edit Form --------------------
$editId = $_GET['edit_id'] ?? null;
$editingProduct = null;
if ($editId) {
    foreach ($products as $p) {
        if ($p['id'] == $editId) {
            $editingProduct = $p;
            break;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_product'])) {
    // Sanitize input
    $submittedData['name'] = trim($_POST['name'] ?? "");
    $submittedData['description'] = trim($_POST['description'] ?? "");
    $submittedData['price'] = trim($_POST['price'] ?? "");
    $submittedData['category'] = trim($_POST['category'] ?? "");
    $submittedData['image'] = trim($_POST['image'] ?? "");

    // Validation
    if ($submittedData['name'] === "") {
        $errors['name'] = "Product name is required.";
    }
    if ($submittedData['description'] === "") {
        $errors['description'] = "Description is required.";
    }
    if ($submittedData['price'] === "" || !is_numeric($submittedData['price']) || $submittedData['price'] <= 0) {
        $errors['price'] = "Enter a valid positive price.";
    }
    if ($submittedData['category'] === "" || !in_array($submittedData['category'], $categories)) {
        $errors['category'] = "Please select a valid category.";
    }
    if ($submittedData['image'] === "" || !filter_var($submittedData['image'], FILTER_VALIDATE_URL)) {
        $errors['image'] = "Enter a valid image URL.";
    }

    // If no errors
    if (empty($errors)) {
        if ($editId && $editingProduct) {
            // Update existing
            foreach ($products as &$p) {
                if ($p['id'] == $editId) {
                    $p['name'] = htmlspecialchars($submittedData['name']);
                    $p['description'] = htmlspecialchars($submittedData['description']);
                    $p['price'] = (float)$submittedData['price'];
                    $p['category'] = htmlspecialchars($submittedData['category']);
                    $p['image'] = htmlspecialchars($submittedData['image']);
                }
            }
            $successMessage = "Product updated successfully!";
        } else {
            // Add new
            $newId = empty($products) ? 1 : max(array_column($products, "id")) + 1;
            $products[] = [
                "id" => $newId,
                "name" => htmlspecialchars($submittedData['name']),
                "description" => htmlspecialchars($submittedData['description']),
                "price" => (float)$submittedData['price'],
                "category" => htmlspecialchars($submittedData['category']),
                "image" => htmlspecialchars($submittedData['image'])
            ];
            $successMessage = "Product added successfully!";
        }

        $submittedData = []; // clear form
        $editingProduct = null;
        $editId = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PHP Product Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">

    <h1 class="mb-4 text-center">Product Inventory</h1>

    <!-- Success Message -->
    <?php if ($successMessage): ?>
        <div class="alert alert-success"><?= $successMessage ?></div>
    <?php endif; ?>

    <!-- General Error -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">Please fix the errors below.</div>
    <?php endif; ?>

    <!-- Product Table -->
    <div class="card mb-4">
        <div class="card-header">Product List</div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                <tr>
                    <th>ID</th><th>Image</th><th>Name</th><th>Description</th><th>Price</th><th>Category</th><th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= $product['id'] ?></td>
                        <td><img src="<?= $product['image'] ?>" width="80" height="80" class="rounded"></td>
                        <td><?= $product['name'] ?></td>
                        <td><?= $product['description'] ?></td>
                        <td>$<?= number_format($product['price'], 2) ?></td>
                        <td><?= $product['category'] ?></td>
                        <td>
                            <a href="?edit_id=<?= $product['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <!-- Delete button triggers modal -->
                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $product['id'] ?>">Delete</button>

                            <!-- Modal -->
                            <div class="modal fade" id="deleteModal<?= $product['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Confirm Delete</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            Are you sure you want to delete <strong><?= $product['name'] ?></strong>?
                                        </div>
                                        <div class="modal-footer">
                                            <form method="post">
                                                <input type="hidden" name="delete_id" value="<?= $product['id'] ?>">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Product Form -->
    <div class="card">
        <div class="card-header"><?= $editingProduct ? "Edit Product #{$editingProduct['id']}" : "Add New Product" ?></div>
        <div class="card-body">
            <form method="post" novalidate>
                <input type="hidden" name="save_product" value="1">

                <!-- Name -->
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="name"
                           class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                           value="<?= htmlspecialchars($submittedData['name'] ?? $editingProduct['name'] ?? '') ?>">
                    <?php if (isset($errors['name'])): ?>
                        <div class="invalid-feedback"><?= $errors['name'] ?></div>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description"
                              class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= htmlspecialchars($submittedData['description'] ?? $editingProduct['description'] ?? '') ?></textarea>
                    <?php if (isset($errors['description'])): ?>
                        <div class="invalid-feedback"><?= $errors['description'] ?></div>
                    <?php endif; ?>
                </div>

                <!-- Price -->
                <div class="mb-3">
                    <label class="form-label">Price</label>
                    <input type="text" name="price"
                           class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                           value="<?= htmlspecialchars($submittedData['price'] ?? $editingProduct['price'] ?? '') ?>">
                    <?php if (isset($errors['price'])): ?>
                        <div class="invalid-feedback"><?= $errors['price'] ?></div>
                    <?php endif; ?>
                </div>

                <!-- Category -->
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category"
                            class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>">
                        <option value="">-- Select --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat ?>"
                                <?= ((isset($submittedData['category']) && $submittedData['category'] === $cat) ||
                                    ($editingProduct && $editingProduct['category'] === $cat)) ? 'selected' : '' ?>>
                                <?= $cat ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category'])): ?>
                        <div class="invalid-feedback"><?= $errors['category'] ?></div>
                    <?php endif; ?>
                </div>

                <!-- Image -->
                <div class="mb-3">
                    <label class="form-label">Image URL</label>
                    <input type="text" name="image"
                           class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                           value="<?= htmlspecialchars($submittedData['image'] ?? $editingProduct['image'] ?? '') ?>">
                    <?php if (isset($errors['image'])): ?>
                        <div class="invalid-feedback"><?= $errors['image'] ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">
                    <?= $editingProduct ? "Update Product" : "Add Product" ?>
                </button>
                <?php if ($editingProduct): ?>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
<html/>