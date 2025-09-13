<?php
session_start();
if (empty($_SESSION['admin_id'])) {
  header('Location: admin_login.php');
  exit;
}
require_once 'db_connection.php';   // $conn

/* ── DELETE CUSTOMER ───────────────────────────────── */
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
  $cid=(int)$_POST['id'];
  $stmt=mysqli_prepare($conn,"DELETE FROM customers WHERE id=?");
  mysqli_stmt_bind_param($stmt,'i',$cid);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  header('Location: customers.php');
  exit;
}

/* ── FETCH CUSTOMERS ──────────────────────────────── */
$res=mysqli_query($conn,"
  SELECT id,name,email,contact_no,gender,address,created_at
    FROM customers
   ORDER BY created_at DESC");

/* ── ADMIN INFO ───────────────────────────────────── */
$stmt=mysqli_prepare($conn,"SELECT username FROM admins WHERE id=?");
mysqli_stmt_bind_param($stmt,'i',$_SESSION['admin_id']);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt,$username);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);
$avatar='https://i.pravatar.cc/60';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Customers – JAR Garments</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
<script src="https://unpkg.com/lucide/dist/lucide.js"></script>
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
.table thead{background:#fff}.table tbody tr{background:#fff}.table tbody tr:nth-child(odd){background:#fafcff}
</style>
</head>
<body>

<div class="wrapper">
  <!-- ===== SIDEBAR ===== -->
  <aside class="sidebar">
    <!-- logo -->
    <div class="sidebar-logo"><h5>JAR Garments</h5></div>

    <!-- profile -->
    <div class="sidebar-profile">
      <img src="" alt="">
      <div class="fw-semibold"><?= htmlspecialchars($username) ?></div>
    </div>

    <!-- nav pills -->
    <nav class="flex-grow-1 px-2">
      <ul class="nav nav-pills flex-column">
        <li class="nav-item"><a href="orders.php"    class="nav-link"><i data-lucide="shopping-cart"></i> Orders</a></li>
        <li class="nav-item"><a href="customers.php" class="nav-link active"><i data-lucide="users"></i> Customers</a></li>
        <li class="nav-item"><a href="admin.php"     class="nav-link"><i data-lucide="package"></i> Products</a></li>
        <li class="nav-item"><a href="analytics.php" class="nav-link"><i data-lucide="bar-chart-3"></i> Analytics</a></li>
      </ul>
    </nav>

    <!-- logout -->
    <div class="mt-auto p-4 border-top text-center">
      <form method="POST" action="admin_logout.php">
        <button class="logout-btn">Logout</button>
      </form>
    </div>
  </aside>

  <!-- ===== MAIN ===== -->
  <div class="main">
    <!-- top bar -->
    <nav class="navbar px-4 shadow-sm">
      <form class="d-flex flex-grow-1"><input class="form-control me-2" placeholder="Search customers…"></form>
    </nav>

    <div class="container-fluid py-4">
      <div class="card shadow-sm">
        <div class="card-body p-0">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>Name</th><th>Email</th><th>Contact</th><th>Gender</th><th>Address</th><th>Joined</th><th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php while($c=mysqli_fetch_assoc($res)): ?>
              <tr>
                <td><?= htmlspecialchars($c['name']) ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td><?= htmlspecialchars($c['contact_no']) ?></td>
                <td><?= ucfirst($c['gender']) ?></td>
                <td><?= htmlspecialchars($c['address']) ?></td>
                <td><?= date('j M, Y',strtotime($c['created_at'])) ?></td>
                <td class="text-end">
                  <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?=$c['id']?>">
                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this customer?');">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>lucide.createIcons()</script>
</body>
</html>
