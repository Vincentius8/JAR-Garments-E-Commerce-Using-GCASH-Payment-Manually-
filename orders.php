<?php
session_start();
if (empty($_SESSION['admin_id'])) { header('Location: admin_login.php'); exit; }
require_once 'db_connection.php';

/* ── FILTER & PAGINATION ───────────────────────── */
$search = trim($_GET['customer'] ?? '');
$month  = $_GET['month'] ?? 'all';
$year   = $_GET['year']  ?? 'all';
$statusFilter = $_GET['status'] ?? 'active';

$where=['o.id <> 16']; $types=''; $params=[];
if($search!==''){ $where[]='c.name LIKE ?'; $params[]='%'.$search.'%'; $types.='s'; }
if($month!=='all'&&is_numeric($month)){ $where[]='MONTH(o.order_date)=?'; $params[]=(int)$month; $types.='i'; }
if($year!=='all' &&preg_match('/^\d{4}$/',$year)){ $where[]='YEAR(o.order_date)=?'; $params[]=(int)$year; $types.='i'; }

if ($statusFilter === 'active') {
  $where[] = "o.status NOT IN ('cancelled', 'rejected', 'completed')";
} elseif (in_array($statusFilter, ['pending', 'ongoing', 'completed', 'cancelled'])) {
  $where[] = 'o.status = ?';
  $params[] = $statusFilter;
  $types .= 's';
}

$whereSQL='WHERE '.implode(' AND ',$where);

$page=max(1,intval($_GET['page']??1)); $perPage=10; $offset=($page-1)*$perPage;
$cnt="SELECT COUNT(DISTINCT o.id) cnt FROM orders o JOIN products p ON p.id=o.product_id JOIN customers c ON c.id=o.customer_id {$whereSQL}";
$cntStmt=mysqli_prepare($conn,$cnt); if($types) mysqli_stmt_bind_param($cntStmt,$types,...$params);
mysqli_stmt_execute($cntStmt); $totalRows=mysqli_stmt_get_result($cntStmt)->fetch_assoc()['cnt'];
$totalPages=max(1,ceil($totalRows/$perPage));

/* ── ACTION HANDLER ─────────────────────────────── */
if(isset($_GET['action'],$_GET['id'])){
  $oid=(int)$_GET['id']; $act=$_GET['action'];
  switch($act){
    case 'accept':  mysqli_query($conn,"UPDATE orders SET status='ongoing' WHERE id=$oid"); break;
    case 'reject':
    case 'cancel':  mysqli_query($conn,"UPDATE orders SET status='cancelled',pay_status='failed' WHERE id=$oid"); break;
    case 'complete':
      mysqli_query($conn,"UPDATE orders SET status='completed',pay_status='paid' WHERE id=$oid");
      if(!mysqli_query($conn,"SELECT 1 FROM transactions WHERE order_id=$oid")->num_rows){
        $agg=mysqli_fetch_assoc(mysqli_query($conn,"SELECT o.customer_id,SUM(o.quantity) qty,SUM(o.quantity*p.price) amt,MAX(o.payment_method) m FROM orders o JOIN products p ON p.id=o.product_id WHERE o.id=$oid"));
        if($agg){
          $hasQty=mysqli_query($conn,"SHOW COLUMNS FROM transactions LIKE 'total_qty'")->num_rows;
          if($hasQty){
            $st=mysqli_prepare($conn,"INSERT INTO transactions(customer_id,order_id,transaction_amount,total_qty,payment_method,status) VALUES (?,?,?,?,?,'completed')");
            mysqli_stmt_bind_param($st,'iidsi',$agg['customer_id'],$oid,$agg['amt'],$agg['qty'],$agg['m']);
          }else{
            $st=mysqli_prepare($conn,"INSERT INTO transactions(customer_id,order_id,transaction_amount,payment_method,status) VALUES (?,?,?,?,'completed')");
            mysqli_stmt_bind_param($st,'iids',$agg['customer_id'],$oid,$agg['amt'],$agg['m']);
          }
          mysqli_stmt_execute($st);
        }
      }
      break;
  }
  header('Location: orders.php?'.http_build_query(['customer'=>$search,'month'=>$month,'year'=>$year,'status'=>$statusFilter,'page'=>$page]));
  exit;
}

$sql="
 SELECT o.id order_id,MIN(o.order_date) order_date,COALESCE(o.status,'pending') status,
        o.payment_method,o.due_date,c.name customer_name,
        COUNT(*) item_count,SUM(o.quantity*p.price) order_total,
        MAX(o.gcash_ref) gcash_ref, MAX(o.gcash_receipt) gcash_receipt
   FROM orders o
   JOIN products  p ON p.id=o.product_id
   JOIN customers c ON c.id=o.customer_id
   {$whereSQL}
  GROUP BY o.id
  ORDER BY 
    CASE 
      WHEN o.status = 'pending' THEN 0
      WHEN o.status = 'ongoing' THEN 1
      ELSE 2
    END,
    o.due_date IS NULL,
    o.due_date ASC,
    o.order_date DESC
  LIMIT ? OFFSET ?";

$st=mysqli_prepare($conn,$sql);
$types?mysqli_stmt_bind_param($st,$types.'ii',...array_merge($params,[$perPage,$offset])):
       mysqli_stmt_bind_param($st,'ii',$perPage,$offset);
mysqli_stmt_execute($st);
$orders=mysqli_stmt_get_result($st)->fetch_all(MYSQLI_ASSOC);

function firstThumb(mysqli $c,int $oid):array{
  $q="SELECT p.product_name,p.image_url FROM orders o JOIN products p ON p.id=o.product_id WHERE o.id=? LIMIT 1";
  $st=mysqli_prepare($c,$q); mysqli_stmt_bind_param($st,'i',$oid); mysqli_stmt_execute($st);
  $r=mysqli_stmt_get_result($st)->fetch_assoc(); if(!$r) return [null,null];
  $imgs=json_decode($r['image_url'],true)?:[]; return [$r['product_name'],$imgs[0]??''];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Orders – JAR Garments</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://unpkg.com/lucide/dist/lucide.js"></script>
  <style>
    body,.wrapper{height:100vh;margin:0;overflow:hidden}.wrapper{display:flex}
    .sidebar{width:240px;background:#1f2430;color:#fff;flex-shrink:0;display:flex;flex-direction:column}
    .sidebar-logo{background:#1b1f29;padding:1rem;text-align:center}
    .sidebar-logo h5{color:#fff;margin:0}
    .sidebar-profile{background:#2a2e3b;text-align:center;padding:.75rem}
    .sidebar-profile img{width:60px;height:60px;object-fit:cover;border-radius:50%;border:2px solid #fff;display:block;margin:0 auto}
    .sidebar-profile .fw-semibold{color:#fff;margin-top:.25rem}
    nav.nav-pills .nav-link{color:#bbb;padding:.5rem 1rem;border-radius:.375rem;margin:.25rem 0;display:flex;align-items:center;gap:.5rem}
    nav.nav-pills .nav-link.active,nav.nav-pills .nav-link:hover{color:#fff;background:rgba(255,255,255,.1)}
    .logout-btn{border-radius:999px;padding:.6rem 1.2rem;font-family:monospace;font-weight:500;font-size:1rem;background:#fff;color:#000;border:1px solid #ccc;width:100%;transition:transform .2s,box-shadow .2s}
    .logout-btn:hover{transform:translateY(-3px);box-shadow:0 6px 0 #000}
    .logout-btn:active{transform:translateY(2px);box-shadow:0 2px 0 #000}
    .main{flex:1;overflow-y:auto;background:#f5f6fa}.navbar{background:#fff}
    button.btn,a.btn{border-radius:999px;padding:.4rem 1rem;font-weight:500;font-family:monospace;transition:.2s;background:#fff;color:#000;border:1px solid #ccc}
    button.btn:hover,a.btn:hover{transform:translateY(-3px);box-shadow:0 6px 0 #000}
    button.btn:active,a.btn:active{transform:translateY(2px);box-shadow:0 2px 0 #000}
    .order-card{background:#fff;border:none;border-radius:.5rem;box-shadow:0 2px 6px rgba(0,0,0,.05)}
    .order-card+.order-card{margin-top:1rem}
    .pagination{justify-content:center}
  </style>
</head>
<body>
<div class="wrapper">
<aside class="sidebar">
  <div class="sidebar-logo"><h5>JAR Garments</h5></div>
  <div class="sidebar-profile">
    <img src="" alt="">
    <div class="fw-semibold"><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></div>
  </div>
  <nav class="flex-grow-1 px-2">
    <ul class="nav nav-pills flex-column">
      <li class="nav-item"><a href="orders.php" class="nav-link active"><i data-lucide="shopping-cart"></i> Orders</a></li>
      <li class="nav-item"><a href="customers.php" class="nav-link"><i data-lucide="users"></i> Customers</a></li>
      <li class="nav-item"><a href="admin.php" class="nav-link"><i data-lucide="package"></i> Products</a></li>
      <li class="nav-item"><a href="analytics.php" class="nav-link"><i data-lucide="bar-chart-3"></i> Analytics</a></li>
    </ul>
  </nav>
  <div class="mt-auto p-4 border-top text-center">
    <form method="POST" action="admin_logout.php"><button class="logout-btn">Logout</button></form>
  </div>
</aside>

<div class="main">
  <nav class="navbar px-4 shadow-sm">
    <form class="d-flex me-3" method="get">
      <input class="form-control me-2" name="customer" value="<?= htmlspecialchars($search) ?>" placeholder="Customer…">
      <select name="month" class="form-select me-2">
        <option value="all" <?= $month === 'all' ? 'selected' : '' ?>>All months</option>
        <?php foreach (['January','February','March','April','May','June','July','August','September','October','November','December'] as $i => $mn): ?>
          <option value="<?= $i + 1 ?>" <?= ((int)$month === ($i + 1)) ? 'selected' : '' ?>><?= $mn ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="form-select me-2">
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="ongoing" <?= $statusFilter === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
      </select>
      <input type="number" name="year" class="form-control me-2" placeholder="All years" min="2000" max="<?= date('Y') ?>" value="<?= $year !== 'all' ? htmlspecialchars($year) : '' ?>">
      <input type="hidden" name="page" value="1">
      <button class="btn btn-outline-secondary">Apply</button>
    </form>
  </nav>

  <div class="container-fluid py-4">
    <?php if (!$orders): ?>
      <div class="text-center text-muted py-5">No Data Found.</div>
    <?php else: ?>
      <?php foreach ($orders as $o): 
        [$pname, $thumb] = firstThumb($conn, $o['order_id']);
        $status = $o['status'] ?: 'pending'; 
        $badge = ['pending' => 'warning', 'ongoing' => 'primary', 'completed' => 'success', 'cancelled' => 'danger'][$status];
        $orderData = json_encode([
          'id' => $o['order_id'],
          'customer' => $o['customer_name'],
          'order_date' => date('F j, Y g:i A', strtotime($o['order_date'])),
          'status' => ucfirst($status),
          'payment_method' => strtoupper($o['payment_method']),
          'gcash_ref' => $o['gcash_ref'],
          'gcash_receipt' => $o['gcash_receipt']
        ], JSON_HEX_APOS | JSON_HEX_QUOT);
      ?>
        <div class="card order-card p-3">
          <div class="d-flex justify-content-between">
            <div>
              <small class="text-muted"><?= date('j M Y g:i A', strtotime($o['order_date'])) ?></small>
              <?php if ($o['due_date']): ?>
                <small class="text-muted ms-2">• Need by <?= date('j M Y', strtotime($o['due_date'])) ?></small>
              <?php endif; ?>
              <div class="small text-muted">Customer: <?= htmlspecialchars($o['customer_name']) ?></div>
            </div>
            <div>
              <span class="badge bg-<?= $badge ?>"><?= ucfirst($status) ?></span>
              <span class="badge bg-secondary"><?= strtoupper($o['payment_method']) ?></span>
            </div>
          </div>

          <div class="d-flex align-items-center mt-3">
            <?php if ($thumb): ?>
              <img src="<?= htmlspecialchars($thumb) ?>" width="48" class="me-3 rounded">
            <?php endif; ?>
            <div>
              <div><?= htmlspecialchars($pname) ?></div>
              <small class="text-muted">Items: <?= $o['item_count'] ?></small>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="fw-bold fs-5 mb-0">₱<?= number_format($o['order_total'], 2) ?></div>
            <div class="btn-group">
              <?php 
              $qs = http_build_query([
                'customer' => $search,
                'month' => $month,
                'year' => $year,
                'page' => $page
              ]);
              if ($status === 'pending') {
                echo "<a href='?action=accept&id={$o['order_id']}&$qs' class='btn btn-success btn-sm'>Accept</a>";
                echo "<a href='?action=reject&id={$o['order_id']}&$qs' class='btn btn-danger btn-sm'>Reject</a>";
              } elseif ($status === 'ongoing') {
                echo "<a href='?action=complete&id={$o['order_id']}&$qs' class='btn btn-primary btn-sm'>Mark Completed</a>";
                echo "<a href='?action=cancel&id={$o['order_id']}&$qs' class='btn btn-danger btn-sm'>Cancel</a>";
              }
              ?>
              <button class="btn btn-outline-primary btn-sm details-btn" data-order='<?= $orderData ?>' data-bs-toggle="modal" data-bs-target="#orderDetailsModal">Details</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<!-- Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header">
    <h5 class="modal-title" id="orderDetailsLabel">Order Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
      <p><strong>Customer:</strong> <span id="modalCustomer"></span></p>
      <p><strong>Order Date:</strong> <span id="modalOrderDate"></span></p>
      <p><strong>Status:</strong> <span id="modalStatus"></span></p>
      <p><strong>Payment Method:</strong> <span id="modalPaymentMethod"></span></p>
      <p><strong>GCash Reference:</strong> <span id="modalGcashRef"></span></p>
      <p><strong>GCash Receipt:</strong></p>
      <img id="modalGcashReceipt" src="" alt="GCash Receipt" class="img-fluid rounded" style="display:none; max-height:300px; cursor:pointer;">
      <p id="noReceiptText" class="text-muted" style="display:none;">No receipt image available.</p>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
  </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>lucide.createIcons()</script>
<script>
  document.querySelectorAll('.details-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const order = JSON.parse(btn.getAttribute('data-order'));
      document.getElementById('modalCustomer').textContent = order.customer;
      document.getElementById('modalOrderDate').textContent = order.order_date;
      document.getElementById('modalStatus').textContent = order.status;
      document.getElementById('modalPaymentMethod').textContent = order.payment_method;
      document.getElementById('modalGcashRef').textContent = order.gcash_ref || 'Not provided';

      const receiptImg = document.getElementById('modalGcashReceipt');
      const noReceiptText = document.getElementById('noReceiptText');

      if (order.gcash_receipt && order.gcash_receipt.trim() !== "") {
        receiptImg.src = order.gcash_receipt;
        receiptImg.style.display = 'block';
        noReceiptText.style.display = 'none';
        receiptImg.onclick = () => { window.open(order.gcash_receipt, '_blank'); };
      } else {
        receiptImg.src = '';
        receiptImg.style.display = 'none';
        noReceiptText.style.display = 'block';
        receiptImg.onclick = null;
      }
    });
  });
</script>
</body>
</html>
