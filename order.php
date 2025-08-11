<?php
include 'config.php';
session_start();

$conn = getDB();
$cart = $_SESSION['cart'] ?? [];
$total = 0;
$success = false;
$errorMessage = "";

if (count($cart) === 0) {
  header("Location: shop.php");
  exit();
}

// ✅ Calculate total BEFORE form submission to show it on page load
foreach ($cart as $item) {
  $total += $item['price'] * $item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $phone = trim($_POST['phone']);
  $address = trim($_POST['address']);

  try {
    $conn->beginTransaction();

    // Insert order
    $userId = $_SESSION['user']['id']; // get logged-in user's ID
    $stmt = $conn->prepare("INSERT INTO orders (user_id, customer_name, phone, address, total_amount) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $name, $phone, $address, $total]);
    $orderId = $conn->lastInsertId();

    foreach ($cart as $item) {
      // Subtract quantity with safety check
      $stmt = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");
      $stmt->execute([
        $item['quantity'],
        $item['id'],
        $item['quantity']
      ]);

      if ($stmt->rowCount() === 0) {
        $conn->rollBack(); // rollback everything
        $errorMessage = "❌ Not enough stock for <strong>" . htmlspecialchars($item['name']) . "</strong>.";
        break;
      }

      // Insert order item
      $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?)");
      $stmt->execute([
        $orderId,
        $item['name'],
        $item['price'],
        $item['quantity'],
        $item['price'] * $item['quantity']
      ]);
    }
    // helpers.php
    function getCustomerLevel($userId, $conn)
    {
      $stmt = $conn->prepare("SELECT SUM(total_amount) AS total FROM orders WHERE user_id = ?");
      $stmt->execute([$userId]);
      $total = $stmt->fetchColumn();

      if ($total >= 2) return 'Royal';
      if ($total >= 10) return 'Gold';
      if ($total >= 5) return 'Silver';
      return 'New';
    }

    if (!$errorMessage) {
      $conn->commit();
      $_SESSION['cart'] = [];
      $success = true;
      // 👇 Add this to update customer level
      $userId = $_SESSION['user']['id'];
      $level = getCustomerLevel($userId, $conn);
      $stmt = $conn->prepare("UPDATE users SET customer_level = ? WHERE id = ?");
      $stmt->execute([$level, $userId]);

      // Optional: Update session so the badge shows immediately
      $_SESSION['user']['customer_level'] = $level;
    }
  } catch (Exception $e) {
    $conn->rollBack();
    $errorMessage = "❌ Something went wrong: " . $e->getMessage();
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Confirm Order | Tharaphu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="icon" type="image/png" href="favicon.png">
  <style>
    body {
      background-color: #f8f9fa;
    }

    .order-card {
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
    }
  </style>
</head>

<body style="background-color: #e6f6ffff;">
  <div class="container my-5">
    <div class="order-card">
      <h3 class="mb-4">📦 Confirm Your Order</h3>

      <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger"><?= $errorMessage ?></div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success">✅ Your order has been placed successfully!</div>
        <a href="shop.php" class="btn btn-primary">← Back to Shop</a>
      <?php else: ?>
        <form method="post">
          <div class="row mb-4">
            <div class="col-md-4">
              <label class="form-label">👤 Name</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">📱 Phone</label>
              <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">🏠 Address</label>
              <input type="text" name="address" class="form-control" required>
            </div>
          </div>

          <h5 class="mb-3">🛒 Order Summary</h5>
          <table class="table table-bordered text-center">
            <thead class="table-light">
              <tr>
                <th>Product</th>
                <th>Qty</th>
                <th>Price (MMK)</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cart as $item):
                $subtotal = $item['price'] * $item['quantity'];
              ?>
                <tr>
                  <td><?= htmlspecialchars($item['name']) ?></td>
                  <td><?= $item['quantity'] ?></td>
                  <td><?= number_format($item['price']) ?></td>
                  <td><?= number_format($subtotal) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <th colspan="3" class="text-end">Total:</th>
                <th><?= number_format($total) ?> MMK</th>
              </tr>
            </tfoot>
          </table>

          <div class="text-end mt-3">
            <a href="cart.php" class="btn btn-secondary">← Back to Cart</a>
            <button type="submit" class="btn btn-success">✅ Place Order</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>

</html>