<?php
session_start();
$cart = $_SESSION['cart'] ?? [];
$total = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Checkout | Tharaphu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="icon" type="image/png" href="favicon.png">
  <style>
    body {
      background-color: #f8f9fa;
    }
    .checkout-card {
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0,0,0,0.05);
    }
  </style>
</head>
<body style="background-color: #e6f6ffff;">
<div class="container my-5">
  <div class="checkout-card">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="mb-0">🛒 Your Cart</h3>
      <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
    </div>

    <?php if (count($cart) > 0): ?>
      <div class="table-responsive">
        <table class="table table-bordered align-middle text-center">
          <thead class="table-light">
            <tr>
              <th>Product</th>
              <th>Price (MMK)</th>
              <th>Quantity</th>
              <th>Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($cart as $item): 
              $subtotal = $item['price'] * $item['quantity'];
              $total += $subtotal;
            ?>
            <tr>
              <td><?= htmlspecialchars($item['name']) ?></td>
              <td><?= number_format($item['price']) ?></td>
              <td><?= $item['quantity'] ?></td>
              <td><?= number_format($subtotal) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="text-end">
        <h5 class="mt-3">🧾 Total: <strong><?= number_format($total) ?> MMK</strong></h5>
        <a href="shop.php" class="btn btn-secondary mt-2">← Continue Shopping</a>
        <a href="order.php" class="btn btn-success mt-2">✅ Proceed to Checkout</a>
      </div>

    <?php else: ?>
      <div class="alert alert-info">
        Your cart is currently empty.
      </div>
      <a href="shop.php" class="btn btn-primary">← Go to Shop</a>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
