<?php
session_start();
if (empty($_SESSION['customer_id'])) {
    header('Location: index.php');
    exit;
}
require_once 'db_connection.php';

$cid = (int) $_SESSION['customer_id'];

// ───── Update Address ─────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_address'])) {
    $new_address = trim($_POST['new_address'] ?? '');
    if (strlen($new_address) >= 5) {
        $upd = mysqli_prepare($conn, "
            UPDATE customers SET address = ? WHERE id = ?
        ");
        mysqli_stmt_bind_param($upd, 'si', $new_address, $cid);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
    }
    header('Location: profile.php');
    exit;
}

// ───── Fetch Customer ─────
$stmt = mysqli_prepare($conn, "
    SELECT name, email, contact_no, gender, address FROM customers WHERE id = ?
");
mysqli_stmt_bind_param($stmt, 'i', $cid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$customer = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

// ───── Fetch Orders + Image ─────
$orders_stmt = mysqli_prepare($conn, "
    SELECT o.id, p.product_name, p.image_url, o.quantity, o.size, o.color, o.status, o.order_date
    FROM orders o
    JOIN products p ON o.product_id = p.id
    WHERE o.customer_id = ?
    ORDER BY o.order_date DESC
");
mysqli_stmt_bind_param($orders_stmt, 'i', $cid);
mysqli_stmt_execute($orders_stmt);
$orders_res = mysqli_stmt_get_result($orders_stmt);
$orders = mysqli_fetch_all($orders_res, MYSQLI_ASSOC);
mysqli_stmt_close($orders_stmt);

// ───── Determine View ─────
$editing = isset($_GET['edit_address']);
$viewOrders = isset($_GET['view_orders']);

// ───── Fallbacks ─────
$name = htmlspecialchars($customer['name'] ?? 'Customer');
$address = nl2br(htmlspecialchars($customer['address'] ?? ''));

// ───── Helper: Image Parser ─────
function getPrimaryImage($image_url) {
    $decoded = json_decode($image_url, true);
    if (is_array($decoded) && isset($decoded[0])) return $decoded[0];
    return $image_url;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>JAR Garments — My Dashboard</title>
  <link rel="stylesheet" href="profile.css?v=3" />
  <link rel="stylesheet" href="style.css?v=3" />

  <style>
    .order-list { list-style: none; padding: 0; margin: 1rem 0; }
    .order-list li {
      padding: 1rem 0;
      border-bottom: 1px solid #eee;
      display: flex;
      gap: 1rem;
      align-items: center;
    }
    .order-img {
      width: 60px; height: 60px;
      object-fit: cover;
      border-radius: 6px;
      box-shadow: 0 0 5px rgba(0,0,0,0.1);
    }
    .order-details {
      font-size: 0.95rem;
    }
    .order-date {
      display: block;
      font-size: 0.8rem;
      color: #777;
    }
    .order-status-message {
      margin-top: .25rem;
      font-size: 0.85rem;
      color: #444;
      background: #f4f4f4;
      padding: 0.25rem 0.5rem;
      border-radius: 4px;
      display: inline-block;
    }

  /* Textarea design */
.address-form textarea {
    width: 100%;
    min-height: 120px;
    padding: 12px 14px;
    font-size: 0.95rem;
    border: 1px solid #ccc;
    border-radius: 10px; /* smooth rounded corners */
    resize: vertical; /* allow vertical resize only */
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
    box-shadow: inset 0 2px 5px rgba(0,0,0,0.05);
}

.address-form textarea:focus {
    border-color: #4caf50;
    box-shadow: 0 0 6px rgba(76, 175, 80, 0.4);
}

/* Buttons container - center align */
.address-form .form-actions {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-top: 1.2rem;
}

/* General button style */
.address-form .form-actions button,
.address-form .form-actions a {
    padding: 0.7rem 1.6rem;
    font-size: 1rem;
    font-weight: 600;
    border-radius: 12px; /* smooth, elegant curve */
    border: none;
    cursor: pointer;
    transition: all 0.25s ease;
    box-shadow: 0 4px 8px rgba(0,0,0,0.12);
    text-align: center;
    text-decoration: none;
}

/* Save button */
.address-form .form-actions .btn-save {
    background: linear-gradient(135deg, #030303ff, #404440ff);
    color: #fff;
}
.address-form .form-actions .btn-save:hover {
    background: linear-gradient(135deg, #464646ff, #636363ff);
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.18);
}

/* Cancel button */
.address-form .form-actions .btn-cancel {
    background: linear-gradient(135deg, #b3b3b3ff, #575151ff);
    color: #0c0c0cff;
}
.address-form .form-actions .btn-cancel:hover {
    background: linear-gradient(135deg, #c0bebeff, #cacacaff);
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.18);
}

/* Status colors */
.order-status-message.status-pending {
  background: #fff3cd;
  color: #856404;
  border: 1px solid #ffeeba;
}

.order-status-message.status-ongoing {
  background: #cce5ff;
  color: #004085;
  border: 1px solid #b8daff;
}

.order-status-message.status-completed {
  background: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.order-status-message.status-cancelled {
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

/* Filter buttons */
.order-filters {
    margin-top: 0.5rem;
    margin-bottom: 0.8rem;
}
.order-filters .filter-btn {
    padding: 0.4rem 0.8rem;
    margin-right: 0.5rem;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 600;
    background-color: #eee;
    transition: all 0.2s ease;
}
.order-filters .filter-btn.active,
.order-filters .filter-btn:hover {
    background-color: #ccc;
}

  </style>
</head>
<body>

<header class="top-bar">
  <div class="logo">
    <div class="logo-main">JAR</div>
    <div class="logo-sub">GARMENTS</div>
  </div>
</header>

<div class="dashboard-container">
  <aside class="dashboard-menu">
    <ul>
      <li><strong>My Dashboard</strong></li>
      <?php if (!$viewOrders): ?>
        <li><a href="profile.php?view_orders=1">My Orders History</a></li>
        <li><a href="edit_account.php">Edit Account</a></li>
      <?php else: ?>
        <li><a href="profile.php">Back to Dashboard</a></li>
      <?php endif; ?>
    </ul>
  </aside>

  <main class="dashboard-content">
    <div class="info-section">

      <?php if ($viewOrders): ?>
        <div class="section-block">
          <div class="section-header">
            <h2>All My Orders</h2>
            <!-- Filter Buttons -->
            <div class="order-filters">
              <button class="filter-btn active" data-filter="ongoing">Ongoing</button>
              <button class="filter-btn" data-filter="completed">Completed</button>
              <button class="filter-btn" data-filter="cancelled">Cancelled</button>
              <button class="filter-btn" data-filter="all">View All</button>
            </div>
          </div>
          <?php if (count($orders) > 0): ?>
            <ul class="order-list">
              <?php foreach ($orders as $order): ?>
                <?php 
                  $imgSrc = htmlspecialchars(getPrimaryImage($order['image_url'])); 
                  $status = strtolower($order['status']);
                ?>
                <li class="order-item" data-status="<?= $status ?>">
                  <img src="<?= $imgSrc ?>" alt="Product Image" class="order-img"/>
                  <div class="order-details">
                    <span class="order-date"><?= htmlspecialchars($order['order_date']) ?></span>
                    <?= htmlspecialchars($order['product_name']) ?> x<?= (int)$order['quantity'] ?>
                    (<?= htmlspecialchars($order['size']) ?>) —
                    <span class="order-status <?= $status ?>"><?= ucfirst($status) ?></span>
                    <?php
                      if ($status === 'pending') echo '<div class="order-status-message status-pending">Waiting for admin approval</div>';
                      elseif ($status === 'ongoing') echo '<div class="order-status-message status-ongoing">Your order is being processed</div>';
                      elseif ($status === 'completed') echo '<div class="order-status-message status-completed">Order completed successfully</div>';
                      elseif ($status === 'cancelled') echo '<div class="order-status-message status-cancelled">Your order has been cancelled</div>';
                    ?>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="empty-state">You haven’t placed any orders yet.</p>
          <?php endif; ?>
        </div>

      <?php else: ?>
        <div class="welcome-block">
          <h1>Welcome, <?= $name ?>!</h1>
        </div>

        <div class="section-block">
          <div class="section-header">
            <h2>My Orders</h2>
            <a href="profile.php?view_orders=1" class="view-all">VIEW ALL</a>
          </div>
          <?php if (count($orders) > 0): ?>
            <ul class="order-list">
              <?php foreach (array_slice($orders, 0, 3) as $order): ?>
                <?php $imgSrc = htmlspecialchars(getPrimaryImage($order['image_url'])); ?>
                <li>
                  <img src="<?= $imgSrc ?>" alt="Product Image" class="order-img"/>
                  <div class="order-details">
                    <span class="order-date"><?= htmlspecialchars($order['order_date']) ?></span>
                    
                    <?= htmlspecialchars($order['product_name']) ?> x<?= (int)$order['quantity'] ?> —
                    <?= ucfirst($order['status']) ?>
                    <?php
$status = strtolower($order['status']);
if ($status === 'pending') {
    echo '<div class="order-status-message status-pending">Waiting for admin approval</div>';
} elseif ($status === 'ongoing') {
    echo '<div class="order-status-message status-ongoing">Your order is being processed</div>';
} elseif ($status === 'completed') {
    echo '<div class="order-status-message status-completed">Order completed successfully</div>';
} elseif ($status === 'cancelled') {
    echo '<div class="order-status-message status-cancelled">Order has been cancelled</div>';
}
?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="empty-state">You haven’t placed any orders yet.</p>
          <?php endif; ?>
        </div>

        <div class="section-block">
          <h2 class="section-title">Your Addresses</h2>
          <div class="address-box">
            <div class="address-header">SHIPPING ADDRESS</div>
            <?php if ($editing): ?>
             <form method="POST" action="profile.php" class="address-form">
  <textarea name="new_address" class="address-input" rows="4" required><?= 
    htmlspecialchars(str_replace('<br />', "\n", $address)) 
  ?></textarea>

  <input type="hidden" name="update_address" value="1">

  <div class="form-actions">
    <button type="submit" class="btn btn-save">Save</button>
    <a href="profile.php" class="btn btn-cancel">Cancel</a>
  </div>
</form>
            <?php else: ?>
              <p class="address-content"><?= $address ?></p>
              <a href="profile.php?edit_address=1" class="edit-link">EDIT</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<nav class="bottom-nav">
  <a href="dashboard.php" class="bn-btn sm" title="Home">
    <svg class="feather" viewBox="0 0 24 24">
      <path d="M3 9.5 12 3l9 6.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/>
    </svg>
  </a>
  <a href="plisting.php#designs" class="bn-btn" title="Search">
    <svg class="feather" viewBox="0 0 24 24">
      <circle cx="11" cy="11" r="8"/>
      <line x1="21" y1="21" x2="16.65" y2="16.65"/>
    </svg>
  </a>
  <a href="profile.php" class="bn-btn sm" title="Account">
    <svg class="feather" viewBox="0 0 24 24">
      <circle cx="12" cy="7" r="4"/>
      <path d="M4 21v-2a4 4 0 0 1 3-3.87L12 13l5 2.13A4 4 0 0 1 20 19v2"/>
    </svg>
  </a>
</nav>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const filterBtns = document.querySelectorAll(".filter-btn");
    const orders = document.querySelectorAll(".order-item");

    function filterOrders(status) {
        orders.forEach(order => {
            const orderStatus = order.dataset.status;
            if(status === "all" || orderStatus === status) {
                order.style.display = "flex";
            } else {
                order.style.display = "none";
            }
        });
    }

    filterBtns.forEach(btn => {
        btn.addEventListener("click", () => {
            filterBtns.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");
            filterOrders(btn.dataset.filter);
        });
    });

    // Default filter: ongoing
    filterOrders("ongoing");
});
</script>

</body>
</html>
