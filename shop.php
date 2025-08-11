<?php
include 'config.php';
session_start();
$conn = getDB();

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Fetch all categories
$categories = $conn->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

// Handle category filter
$selectedCategory = $_GET['category'] ?? '';

// Fetch filtered products
if ($selectedCategory) {
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                            FROM products p 
                            JOIN categories c ON p.category_id = c.id 
                            WHERE c.id = ?");
    $stmt->execute([$selectedCategory]);
} else {
    $stmt = $conn->query("SELECT p.*, c.name as category_name 
                          FROM products p 
                          JOIN categories c ON p.category_id = c.id");
}
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group products by category
$productsGrouped = [];
foreach ($products as $product) {
    $category = $product['category_name'];
    $productsGrouped[$category][] = $product;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="icon" type="image/png" href="favicon.png">
</head>
<body style="background-color: #e6f6ffff;">

<div class="container py-4">

  <!-- Header -->
  <div class="d-flex justify-content-between align-items-center mb-4">
<h2>
 <img src="favicon.png" alt="Logo" width="120" height="120 " class="me-2">
 <span style="color: #0051ffff;">Tharaphu Online Shop</span>

</h2>
    <div>
      <?php if (isset($_SESSION['user'])): ?>
        <span class="me-3">
          👋 Welcome, <?= htmlspecialchars($_SESSION['user']['name']) ?>
          <?php if (!empty($_SESSION['user']['customer_level'])): ?>
            <span class="badge bg-info text-dark"><?= htmlspecialchars($_SESSION['user']['customer_level']) ?> Customer</span>
          <?php endif; ?>
        </span>
        <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-primary btn-sm me-2">Login</a>
        <a href="signup.php" class="btn btn-outline-primary btn-sm">Register</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Category Filter Dropdown -->
  <form method="get" class="mb-4">
    <div class="row">
      <div class="col-md-4">
        <select name="category" class="form-select" onchange="this.form.submit()">
          <option value="">-- All Categories --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $selectedCategory == $cat['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </form>

  <!-- Product List -->
  <?php if (empty($products)): ?>
    <p class="text-muted">No products found in this category.</p>
  <?php else: ?>
    <?php foreach ($productsGrouped as $categoryName => $productList): ?>
      <h4 class="mt-4 mb-3"><?= htmlspecialchars($categoryName) ?></h4>
      <div class="row">
        <?php foreach ($productList as $product): ?>
          <div class="col-md-4">
            <div class="card mb-3">
              <?php if (!empty($product['image'])): ?>
                <img src="<?= IMAGE_BASE_URL . htmlspecialchars($product['image']) ?>" 
                     alt="Product Image"
                     class="card-img-top"
                     style="height: 200px; object-fit: contain;">
              <?php else: ?>
                <img src="assets/no-image.png" class="card-img-top" alt="No Image" style="height: 200px; object-fit: cover;">
              <?php endif; ?>

              <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($product['product_name']) ?></h5>
                <p class="card-text"><strong>Price:</strong> <?= number_format($product['price']) ?> MMK</p>
                <?php if (isset($_SESSION['user'])): ?>
                  <form method="post" action="add_to_cart.php">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <input type="hidden" name="product_name" value="<?= $product['product_name'] ?>">
                    <input type="hidden" name="price" value="<?= $product['price'] ?>">
                    <input type="number" name="quantity" min="1" value="1" class="form-control mb-2" required>
                    <button type="submit" class="btn btn-sm btn-success w-100">Add to Cart</button>
                  </form>
                <?php else: ?>
                  <input type="number" min="1" value="1" class="form-control mb-2" disabled>
                  <button type="button" class="btn btn-sm btn-success w-100" onclick="alert('Please login or register first.');">Add to Cart</button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <a href="cart.php" class="btn btn-primary mt-4">View Cart 🛒</a>
</div>
</body>
</html>
