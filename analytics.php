<?php
session_start();
if (empty($_SESSION['admin_id'])) {
  header('Location: admin_login.php');
  exit;
}
require_once 'db_connection.php';  // $conn

/* ── ADMIN INFO ─────────────────────────────────────── */
$stmt = mysqli_prepare($conn,"SELECT username FROM admins WHERE id=?");
mysqli_stmt_bind_param($stmt,'i',$_SESSION['admin_id']);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$username);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);
$avatar = 'https://i.pravatar.cc/60';

/* ── FILTER PARAM (fixed) ───────────────────────────── */
$p      = $_GET['period'] ?? 'monthly';                 // safe read
$period = in_array($p, ['monthly','yearly']) ? $p : 'monthly';

/* ── AGGREGATE DATA ─────────────────────────────────── */
$fmt = $period === 'monthly'
     ? "DATE_FORMAT(o.order_date,'%Y-%m')"
     : "DATE_FORMAT(o.order_date,'%Y')";
$sql="
  SELECT $fmt AS period,
         SUM(o.quantity*p.price) AS revenue,
         SUM(o.quantity)        AS qty
    FROM orders o
    JOIN products p ON p.id=o.product_id
   WHERE o.status='completed'
   GROUP BY period
   ORDER BY period";
$res = mysqli_query($conn,$sql);
$labels=$revenue=$qty=[];
while($row=mysqli_fetch_assoc($res)){
  $labels[]  = $row['period'];
  $revenue[] = (float)$row['revenue'];
  $qty[]     = (int)$row['qty'];
}

/* ── METRICS ────────────────────────────────────────── */
$totalOrders    = (int)mysqli_query($conn,"SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'];
$totalCustomers = (int)mysqli_query($conn,"SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'];
$totalProducts  = (int)mysqli_query($conn,"SELECT COUNT(*) c FROM products")->fetch_assoc()['c'];
$totalRevenue   = (float)mysqli_query($conn,"
  SELECT SUM(o.quantity*p.price) total
    FROM orders o
    JOIN products p ON p.id=o.product_id
   WHERE o.status='completed'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Analytics – JAR Garments</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
<script src="https://unpkg.com/lucide/dist/lucide.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
/* —— your original UI styles —— */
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
.metric-card{background:#fff;border:none;border-radius:.5rem;box-shadow:0 2px 6px rgba(0,0,0,.05);text-align:center;padding:1.5rem}
.metric-card i{stroke-width:1.5;width:2rem;height:2rem;margin-bottom:.5rem;color:#000}
</style>
</head>
<body>

<div class="wrapper">
  <!-- ===== SIDEBAR ===== -->
  <aside class="sidebar">
    <div class="sidebar-logo"><h5>JAR Garments</h5></div>

    <div class="sidebar-profile">
      <img src="" alt="">
      <div class="fw-semibold"><?= htmlspecialchars($username) ?></div>
    </div>

    <nav class="flex-grow-1 px-2">
      <ul class="nav nav-pills flex-column">
        <li class="nav-item"><a href="orders.php"                 class="nav-link"><i data-lucide="shopping-cart"></i> Orders</a></li>
        <li class="nav-item"><a href="customers.php"              class="nav-link"><i data-lucide="users"></i> Customers</a></li>
        <li class="nav-item"><a href="admin.php"                  class="nav-link"><i data-lucide="package"></i> Products</a></li>
        <li class="nav-item"><a href="analytics.php?period=<?=$period?>" class="nav-link active"><i data-lucide="bar-chart-3"></i> Analytics</a></li>
      </ul>
    </nav>

    <div class="mt-auto p-4 border-top text-center">
      <form method="POST" action="admin_logout.php">
        <button class="logout-btn">Logout</button>
      </form>
    </div>
  </aside>

  <!-- ===== MAIN ===== -->
  <div class="main">
    <nav class="navbar px-4 shadow-sm"><form class="d-flex flex-grow-1"><input class="form-control" placeholder="Search analytics…"></form></nav>

    <div class="container-fluid py-4">
      <!-- METRIC CARDS -->
      <div class="row g-4 mb-4">
        <div class="col-sm-6 col-lg-3"><div class="metric-card"><i data-lucide="shopping-cart"></i><h3><?=number_format($totalOrders)?></h3><p class="mb-0 text-muted">Total Orders</p></div></div>
        <div class="col-sm-6 col-lg-3"><div class="metric-card"><i data-lucide="users"></i><h3><?=number_format($totalCustomers)?></h3><p class="mb-0 text-muted">Total Customers</p></div></div>
        <div class="col-sm-6 col-lg-3"><div class="metric-card"><i data-lucide="package"></i><h3><?=number_format($totalProducts)?></h3><p class="mb-0 text-muted">Total Products</p></div></div>
        <div class="col-sm-6 col-lg-3"><div class="metric-card"><i data-lucide="dollar-sign"></i><h3>₱<?=number_format($totalRevenue,2)?></h3><p class="mb-0 text-muted">Total Revenue</p></div></div>
      </div>

      <!-- PERIOD SELECT -->
      <div class="d-flex align-items-center mb-3">
        <label class="me-2">View by:</label>
        <select id="periodSelect" class="form-select w-auto">
          <option value="monthly" <?=$period==='monthly'?'selected':''?>>Monthly</option>
          <option value="yearly"  <?=$period==='yearly'?'selected':''?>>Yearly</option>
        </select>
      </div>

      <!-- CHARTS -->
      <div class="row">
        <div class="col-12 col-lg-6 mb-4"><div class="card p-3"><h5>Revenue (<?=ucfirst($period)?>)</h5><canvas id="revChart" height="200"></canvas></div></div>
        <div class="col-12 col-lg-6 mb-4"><div class="card p-3"><h5>Quantity Sold (<?=ucfirst($period)?>)</h5><canvas id="qtyChart" height="200"></canvas></div></div>
      </div>
    </div>
  </div>
</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>lucide.createIcons()</script>
<script>
// redirect on change
document.getElementById('periodSelect').addEventListener('change',e=>{
  location.search='period='+e.target.value;
});

// chart data
const labels  = <?=json_encode($labels)?>;
const revenue = <?=json_encode($revenue)?>;
const qty     = <?=json_encode($qty)?>;

// revenue line
new Chart(revChart,{type:'line',data:{labels,datasets:[{label:'Revenue (₱)',data:revenue,fill:false,tension:.3}]},options:{scales:{y:{beginAtZero:true}}}});
// quantity bar
new Chart(qtyChart,{type:'bar',data:{labels,datasets:[{label:'Units Sold',data:qty}]},options:{scales:{y:{beginAtZero:true}}}});
</script>
</body>
</html>
