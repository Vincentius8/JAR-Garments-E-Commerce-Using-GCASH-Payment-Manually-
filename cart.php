<?php
session_start();
if (empty($_SESSION['customer_id'])) {
    header('Location: index.php');
    exit;
}
require_once 'db_connection.php'; // $conn

// REMOVE ITEM
if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    $del = mysqli_prepare($conn, "DELETE FROM cart WHERE id = ? AND customer_id = ?");
    mysqli_stmt_bind_param($del, "ii", $id, $_SESSION['customer_id']);
    mysqli_stmt_execute($del);
    header('Location: cart.php');
    exit;
}

// UPDATE VIA + / –
if (isset($_GET['update']) && isset($_GET['delta'])) {
    $id    = (int)$_GET['update'];
    $delta = (int)$_GET['delta'];
    $upd = mysqli_prepare($conn,
        "UPDATE cart 
           SET quantity = GREATEST(quantity + ?, 1)
         WHERE id = ? AND customer_id = ?");
    mysqli_stmt_bind_param($upd, "iii", $delta, $id, $_SESSION['customer_id']);
    mysqli_stmt_execute($upd);
    header('Location: cart.php');
    exit;
}

// UPDATE DIRECT QUANTITY
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['line_id'], $_POST['quantity'])
) {
    $lid = (int)$_POST['line_id'];
    $q   = max(1, (int)$_POST['quantity']);
    $up  = mysqli_prepare($conn,
      "UPDATE cart 
         SET quantity = ? 
       WHERE id = ? AND customer_id = ?");
    mysqli_stmt_bind_param($up, "iii", $q, $lid, $_SESSION['customer_id']);
    mysqli_stmt_execute($up);
    header('Location: cart.php');
    exit;
}

// FETCH CART (newest first)
$cid = (int)$_SESSION['customer_id'];
$sql = "
SELECT
  c.id            AS line_id,
  c.quantity,
  c.size,
  c.color,
  p.product_name,
  p.image_url,
  p.price         AS unit_price
FROM cart c
JOIN products p ON c.product_id = p.id
WHERE c.customer_id = ?
ORDER BY c.added_at DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $cid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cart – JAR Garments</title>
  <style>
    /* RESET & BASE */
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:Arial,sans-serif; color:#333; background:#f9f9f9; }
    a { text-decoration:none; color:inherit; }
    img { display:block; max-width:100%; }

    /* TOP BAR */
    .top-bar {
      background:black; height:40px; display:flex;
      align-items:center; justify-content:center;
      color:#fff; font-size:0.9rem;
    }

    /* HEADER */
    header.cart-header {
      background:#fff; padding:1rem;
      border-bottom:1px solid #ddd;
      display:flex; align-items:center; justify-content:space-between;
    }
    header.cart-header .logo {
      font-size:1.5rem; font-weight:bold; color:black;
    }
    header.cart-header .continue a {
      font-size:0.9rem; color:#555;
    }
    header.cart-header .continue a:hover {
      text-decoration:underline;
    }

    /* CART LAYOUT */
    .cart-container {
      max-width:900px; margin:2rem auto; padding:0 1rem;
    }
    .cart-table {
      width:100%; border-collapse:collapse; background:#fff;
    }
    .cart-table th, .cart-table td {
      padding:1rem; text-align:left; border-bottom:1px solid #eee;
      vertical-align: middle;
    }
    .cart-table th {
      font-weight:600; text-transform:uppercase; font-size:0.85rem;
    }

    /* PRODUCT COLUMN */
    .product-info {
      display:flex; align-items:center;
    }
    .cart-item-img {
      width:80px; height:80px; object-fit:cover; border-radius:4px;
    }
    .product-details {
      margin-left:1rem;
      line-height:1.2; font-size:0.9rem;
    }

    /* COLOR SWATCHES */
    .color-swatches {
      margin-top:6px; display:flex; gap:4px;
    }
    .color-swatch {
      width:14px; height:14px; border:1px solid #ccc;
      border-radius:50%;
    }

    /* HYBRID QUANTITY CONTROL */
    .qty-controls {
      display:inline-flex; align-items:center; gap:8px;
    }
    .qty-btn {
      width:32px; height:32px; border:none;
      background:#000; color:#fff; font-size:1.25rem;
      font-weight:bold; border-radius:4px; cursor:pointer;
    }
    .qty-btn:hover { background:#333; }
    .qty-input {
      width:48px; padding:.25rem; text-align:center;
      font-size:1rem; border:1px solid #ccc; border-radius:4px;
      -moz-appearance: textfield;
    }
    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button {
      -webkit-appearance: none; margin:0;
    }

    /* REMOVE */
    .remove-link {
      display:inline-block; background:#000; color:#fff;
      padding:0.25rem 0.5rem; border-radius:4px;
      font-size:0.85rem;
    }
    .remove-link:hover { background:#333; }

    /* TOTAL & CHECKOUT */
    .cart-summary {
      display:flex; justify-content:flex-end;
      margin-top:1rem; font-size:1.1rem;
    }
    .cart-summary .label { margin-right:1rem; font-weight:600; }
    .btn-checkout {
      display:inline-block; background:#000; color:#fff;
      padding:0.75rem 1.5rem; border:none; border-radius:4px;
      font-size:1rem; float:right; margin-top:1rem;
    }
    .btn-checkout:hover { background:#333; }

    /* EMPTY STATE */
    .empty-state {
      text-align:center; padding:2rem; background:#fff;
      border:1px solid #ddd; border-radius:4px;
    }
    .empty-state a { color:#e60023; font-weight:600; }
  </style>
</head>
<body>

  <div class="top-bar">
    Enjoy effortless style with JAR Garments – your cart awaits!
  </div>

  <header class="cart-header">
    <div class="logo">JAR GARMENTS</div>
    <div class="continue"><a href="plisting.php">← Continue Shopping</a></div>
  </header>

  <div class="cart-container">
    <?php if (mysqli_num_rows($res) === 0): ?>
      <div class="empty-state">
        Your cart is empty.<br>
        <a href="plisting.php">Shop now →</a>
      </div>
    <?php else:
      $grandTotal = 0;
    ?>
      <table class="cart-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Subtotal</th>
            <th>Remove</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($res)):
            $subtotal = $row['unit_price'] * $row['quantity'];
            $grandTotal += $subtotal;
            $imgs = json_decode($row['image_url'], true) ?: [];
            $thumb = htmlspecialchars($imgs[0] ?? '');
            $cols  = array_filter(explode(',', $row['color']));
          ?>
          <tr>
            <td>
              <div class="product-info">
                <img src="<?= $thumb ?>" class="cart-item-img" alt="">
                <div class="product-details">
                  <?= htmlspecialchars($row['product_name']) ?><br>
                  <small>Size: <?= htmlspecialchars($row['size']) ?></small>
                  <?php if ($cols): ?>
                  <div class="color-swatches">
                    <?php foreach ($cols as $c): ?>
                      <span class="color-swatch" style="background:<?= htmlspecialchars($c) ?>;"></span>
                    <?php endforeach; ?>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td>
              <form method="post" action="cart.php" class="qty-controls">
                <input type="hidden" name="line_id" value="<?= $row['line_id'] ?>">
                <button type="submit" name="quantity" value="<?= max(1, $row['quantity'] - 1) ?>" class="qty-btn">−</button>
                <input
                  type="number"
                  name="quantity"
                  value="<?= (int)$row['quantity'] ?>"
                  min="1"
                  class="qty-input"
                  onchange="this.form.submit()"
                  onkeypress="if(event.key==='Enter') this.form.submit()"
                >
                <button type="submit" name="quantity" value="<?= $row['quantity'] + 1 ?>" class="qty-btn">+</button>
              </form>
            </td>
            <td>₱<?= number_format($row['unit_price'], 2) ?></td>
            <td>₱<?= number_format($subtotal, 2) ?></td>
            <td>
              <a href="cart.php?remove=<?= $row['line_id'] ?>" class="remove-link">✕</a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>

      <div class="cart-summary">
        <div class="label">Subtotal:</div>
        <div class="value">₱<?= number_format($grandTotal, 2) ?></div>
      </div>

      <a href="checkout.php" class="btn-checkout">Proceed to Checkout</a>
    <?php endif; ?>
  </div>

</body>
</html>
