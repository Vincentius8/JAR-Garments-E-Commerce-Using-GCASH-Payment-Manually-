<?php
session_start();
require_once 'db_connection.php';

$cid = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;
if (!$cid) {
    header('Location: index.php');
    exit;
}

$errors = [];
$successMessage = '';
$showGcashModal = false;

// Fetch cart
$sql = "
  SELECT c.id AS line_id, c.product_id, p.product_name, p.price,
         c.quantity, c.size, c.color
    FROM cart c
    JOIN products p ON p.id = c.product_id
   WHERE c.customer_id = ?
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $cid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$grand = 0;
$cart = [];
while ($row = mysqli_fetch_assoc($res)) {
    $row['subtotal'] = $row['price'] * $row['quantity'];
    $grand += $row['subtotal'];
    $cart[] = $row;
}
if ($grand <= 0) {
    header('Location: cart.php');
    exit;
}

// GCash receipt submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gcash_submit'])) {
    $refNumber = trim($_POST['refNumber'] ?? '');
    $receipt = $_FILES['receiptImg'] ?? null;

    if (empty($refNumber)) $errors[] = "Reference number is required.";
    if (!$receipt || $receipt['error'] !== 0) $errors[] = "Receipt image is required.";

    if (!isset($_SESSION['gcash_cart'], $_SESSION['gcash_due_date'], $_SESSION['gcash_cid'])) {
        $errors[] = "Session expired. Please try again.";
    }

    if (empty($errors)) {
        $targetDir = 'receipts/';
        if (!is_dir($targetDir)) mkdir($targetDir);
        $filename = 'rcpt_' . time() . '_' . basename($receipt['name']);
        $targetPath = $targetDir . $filename;

        if (move_uploaded_file($receipt['tmp_name'], $targetPath)) {
            $cart = $_SESSION['gcash_cart'];
            $dueDate = $_SESSION['gcash_due_date']; // already 'Y-m-d'
            $cid = $_SESSION['gcash_cid'];

            $q = "
                INSERT INTO orders 
                    (customer_id, product_id, quantity, size, color, due_date, total_amount, payment_method, status, pay_status, gcash_ref, gcash_receipt)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'gcash', 'pending', 'pending', ?, ?)
            ";
            $stmt = mysqli_prepare($conn, $q);

            foreach ($cart as $item) {
                mysqli_stmt_bind_param(
                    $stmt, 'iiisssdss',
                    $cid,
                    $item['product_id'],
                    $item['quantity'],
                    $item['size'],
                    $item['color'],
                    $dueDate,
                    $item['subtotal'],
                    $refNumber,
                    $targetPath
                );
                mysqli_stmt_execute($stmt);
            }

            mysqli_stmt_close($stmt);
            $clearCart = mysqli_prepare($conn, "DELETE FROM cart WHERE customer_id = ?");
            mysqli_stmt_bind_param($clearCart, 'i', $cid);
            mysqli_stmt_execute($clearCart);
            mysqli_stmt_close($clearCart);

            unset($_SESSION['gcash_cart'], $_SESSION['gcash_due_date'], $_SESSION['gcash_cid']);
            $successMessage = "✅ GCash receipt uploaded successfully!";
        } else {
            $errors[] = "Upload failed. Try again.";
        }
    }

    $showGcashModal = true;
}

// GCash trigger
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['paymethod']) && $_POST['paymethod'] === 'gcash' && !isset($_POST['gcash_submit'])) {
    $needed_date = $_POST['needed_date'] ?? '';
    $dt = DateTime::createFromFormat('Y-m-d', $needed_date);
    $today = new DateTime('today');

    if (!$dt || $dt < $today) {
        $errors[] = "Please select a valid needed date.";
    }

    if (empty($errors)) {
        $_SESSION['gcash_cart'] = $cart;
        $_SESSION['gcash_due_date'] = $dt->format('Y-m-d'); // ✅ date only
        $_SESSION['gcash_cid'] = $cid;
        $showGcashModal = true;
    }
}

// Handle cash
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['paymethod']) && $_POST['paymethod'] === 'cash') {
    $needed_date = $_POST['needed_date'] ?? '';
    $dt = DateTime::createFromFormat('Y-m-d', $needed_date);
    $today = new DateTime('today');

    if (!$dt || $dt < $today) {
        $errors[] = "Please select a valid needed date.";
    }

    if (empty($errors)) {
        $dueDate = $dt->format('Y-m-d'); // ✅ date only
        $q = "
          INSERT INTO orders
            (customer_id, product_id, quantity, size, color, due_date, total_amount, payment_method, status, pay_status)
          VALUES (?, ?, ?, ?, ?, ?, ?, 'cash', 'paid', 'paid')
        ";
        $ins = mysqli_prepare($conn, $q);

        foreach ($cart as $line) {
            mysqli_stmt_bind_param(
                $ins, 'iiisssd',
                $cid,
                $line['product_id'],
                $line['quantity'],
                $line['size'],
                $line['color'],
                $dueDate,
                $line['subtotal']
            );
            mysqli_stmt_execute($ins);
        }

        $clearStmt = mysqli_prepare($conn, "DELETE FROM cart WHERE customer_id = ?");
        mysqli_stmt_bind_param($clearStmt, 'i', $cid);
        mysqli_stmt_execute($clearStmt);

        header("Location: checkout.php?status=success");
        exit;
    }
}
?>

<!-- FRONTEND HTML — SAME UI LAYOUT -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Checkout</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
    nav { background: #000; padding: 1rem; color: white; }
    nav a { color: white; text-decoration: none; font-weight: bold; }
    .container { max-width: 600px; margin: 3rem auto; background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
    table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; }
    th, td { border: 1px solid #ddd; padding: 0.5rem; }
    th { background: #f0f0f0; }
    .grand-total { font-weight: bold; }
    label { display: block; margin: 0.5rem 0 0.25rem; }
    input[type="date"], select, button, input[type="text"], input[type="file"] {
      width: 100%; padding: 0.5rem; font-size: 1rem; margin-bottom: 1rem;
      border-radius: 4px; border: 1px solid #ccc;
    }
    button { background: black; color: white; border: none; cursor: pointer; }
    .errors, .success {
      padding: 1rem; margin-bottom: 1rem; border-radius: 4px;
    }
    .errors { background: #fdd; border: 1px solid #d00; color: #900; }
    .success { background: #dfd; border: 1px solid #090; color: #060; }

    #gcashModal {
      display: <?= $showGcashModal ? 'flex' : 'none' ?>;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0, 0, 0, 0.75);
      justify-content: center; align-items: center;
      z-index: 10000;
      transition: all 0.3s ease-in-out;
      backdrop-filter: blur(6px);
    }

    .modal-content {
      background: #fff;
      width: 90%;
      max-width: 340px;
      padding: 1rem;
      border-radius: 14px;
      text-align: center;
      box-shadow: 0 12px 40px rgba(0, 0, 0, 0.35);
      animation: fadeInUp 0.3s ease-out;
    }

    .modal-content h3 {
      font-size: 1.2rem;
      margin-bottom: 0.5rem;
      color: #333;
    }

    .modal-content p {
      font-size: 0.85rem;
      color: #555;
      margin-bottom: 0.75rem;
    }

    .modal-content img {
      width: 100%;
      max-width: 280px;
      border-radius: 8px;
      margin: 0.5rem auto 1rem;
      border: 1px solid #ccc;
    }

    .modal-content label {
      font-size: 0.9rem;
      font-weight: 600;
      text-align: left;
      display: block;
      margin-bottom: 0.2rem;
      color: #333;
    }

    .modal-content input[type="text"],
    .modal-content input[type="file"] {
      width: 100%;
      padding: 0.45rem;
      margin-bottom: 0.8rem;
      font-size: 0.9rem;
      border: 1px solid #ccc;
      border-radius: 5px;
      transition: border 0.2s;
    }

    .modal-content input:focus {
      border-color: #000;
      outline: none;
    }

    .modal-actions {
      display: flex;
      gap: 0.8rem;
      margin-top: 0.5rem;
    }

    .modal-actions button {
      flex: 1;
      padding: 0.45rem;
      font-size: 0.9rem;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-weight: 600;
      transition: background 0.3s;
    }

    .back-btn {
      background: #e0e0e0;
      color: #000;
    }

    .back-btn:hover {
      background: #d0d0d0;
    }

    .confirm-btn {
      background: #000;
      color: #fff;
    }

    .confirm-btn:hover {
      background: #333;
    }

    @keyframes fadeInUp {
      from { transform: translateY(40px); opacity: 0; }
      to   { transform: translateY(0); opacity: 1; }
    }
  </style>
</head>
<body>

<nav><a href="cart.php">← Back to Cart</a></nav>

<div class="container">
  <h1>Checkout</h1>

  <?php if (!empty($errors)): ?>
    <div class="errors"><ul><?php foreach ($errors as $err): ?><li><?=htmlspecialchars($err)?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <?php if ($successMessage): ?>
    <div class="success"><?= $successMessage ?></div>
  <?php endif; ?>

  <table>
    <thead><tr><th>Product</th><th>Size</th><th>Color</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
    <tbody>
      <?php foreach ($cart as $item): ?>
      <tr>
        <td><?=htmlspecialchars($item['product_name'])?></td>
        <td><?=htmlspecialchars($item['size'])?></td>
        <td><?=htmlspecialchars($item['color'])?></td>
        <td><?=htmlspecialchars($item['quantity'])?></td>
        <td>₱<?=number_format($item['price'], 2)?></td>
        <td>₱<?=number_format($item['subtotal'], 2)?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="grand-total"><td colspan="5" style="text-align:right;">Grand Total:</td><td>₱<?=number_format($grand, 2)?></td></tr>
    </tbody>
  </table>

  <form method="POST" action="checkout.php" enctype="multipart/form-data">
    <label for="needed_date">Needed Date</label>
    <input type="date" name="needed_date" required min="<?=date('Y-m-d')?>" value="<?=htmlspecialchars($_POST['needed_date'] ?? '')?>">
    <label for="paymethod">Payment Method</label>
    <select name="paymethod" id="paymethod" required>
      <option value="">-- Select Payment Method --</option>
      <option value="cash" <?= (isset($_POST['paymethod']) && $_POST['paymethod'] === 'cash') ? 'selected' : '' ?>>Cash</option>
      <option value="gcash" <?= (isset($_POST['paymethod']) && $_POST['paymethod'] === 'gcash') ? 'selected' : '' ?>>GCash</option>
    </select>
    <button type="submit">Place Order</button>
  </form>
</div>

<!-- GCash Modal -->
<div id="gcashModal" style="display:<?= $showGcashModal ? 'flex' : 'none' ?>;">
  <div class="modal-content">
    <h3>Pay via GCash</h3>
    <p>Scan the QR code using your GCash app and upload the receipt.</p>
    <img src="gcqrc.jpg" alt="GCash QR Code">
    <form method="POST" action="checkout.php" enctype="multipart/form-data">
      <input type="hidden" name="gcash_submit" value="1">
      <label for="refNumber">GCash Reference Number</label>
      <input type="text" name="refNumber" placeholder="Enter 13-digit GCash Ref #" required>
      <label for="receiptImg">Upload Receipt Image</label>
      <input type="file" name="receiptImg" accept="image/*" required>
      <div class="modal-actions">
        <button type="button" class="back-btn" onclick="hideModal()">Back</button>
        <button type="submit" class="confirm-btn">Submit Receipt</button>
      </div>
    </form>
  </div>
</div>

<script>
function hideModal() {
  document.getElementById("gcashModal").style.display = "none";
}

// ✅ Auto-hide modal if form submitted successfully
<?php if ($successMessage): ?>
  setTimeout(() => {
    hideModal();
  }, 100); // short delay to allow visual feedback
<?php endif; ?>
</script>

</body>
</html>
