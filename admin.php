<?php
session_start();
require 'db_connection.php';

/* ── 1. Guard ─────────────────────────────────────────── */
if (empty($_SESSION['admin_id'])) {
  header('Location: admin_login.php');
  exit;
}

/* ── 2. Handle form actions ───────────────────────────── */
$action = $_POST['action'] ?? '';

if ($action === 'add') {
  $name   = trim($_POST['product_name']);
  $size   = $_POST['size'];
  $price  = (float)$_POST['price'];
  $color  = trim($_POST['color_body']).','.trim($_POST['color_accent']).','.trim($_POST['color_trim']);
  $status = $_POST['status'];

  $imgArr = array_fill(0,4,'');
  if (!empty($_FILES['images']['name'][0])) {
    $dir = 'uploads/'; if(!is_dir($dir)) mkdir($dir,0755,true);
    foreach ($_FILES['images']['tmp_name'] as $i=>$tmp) {
      if ($i>3) break;
      if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
        $ext  = pathinfo($_FILES['images']['name'][$i],PATHINFO_EXTENSION);
        $file = time()."_add_{$i}.{$ext}";
        if (move_uploaded_file($tmp,$dir.$file)) $imgArr[$i] = $dir.$file;
      }
    }
  }

  $stmt = $conn->prepare(
    "INSERT INTO products (product_name,size,price,color,image_url,status)
     VALUES (?,?,?,?,?,?)");
  $stmt->bind_param('ssdsss',$name,$size,$price,$color,json_encode($imgArr),$status);
  $stmt->execute(); $stmt->close();
  header('Location: admin.php');
  exit;
}

if ($action === 'edit') {
  $id     = (int)$_POST['id'];
  $name   = trim($_POST['product_name']);
  $size   = $_POST['size'];
  $price  = (float)$_POST['price'];
  $color  = trim($_POST['color_body']).','.trim($_POST['color_accent']).','.trim($_POST['color_trim']);
  $status = $_POST['status'];

  $imgArr = json_decode($_POST['existing_images'] ?? '[]',true) ?: array_fill(0,4,'');
  $dir = 'uploads/'; if(!is_dir($dir)) mkdir($dir,0755,true);
  foreach ($_FILES['images']['tmp_name'] as $i=>$tmp) {
    if ($i>3) break;
    if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
      $ext  = pathinfo($_FILES['images']['name'][$i],PATHINFO_EXTENSION);
      $file = time()."_edit{$id}_{$i}.{$ext}";
      if (move_uploaded_file($tmp,$dir.$file)) {
        if ($imgArr[$i] && file_exists($imgArr[$i])) unlink($imgArr[$i]);
        $imgArr[$i] = $dir.$file;
      }
    }
  }

  $stmt=$conn->prepare(
    "UPDATE products SET product_name=?,size=?,price=?,color=?,image_url=?,status=? WHERE id=?");
  $stmt->bind_param('ssdsssi',$name,$size,$price,$color,json_encode($imgArr),$status,$id);
  $stmt->execute(); $stmt->close();
  header('Location: admin.php');
  exit;
}

if ($action === 'delete') {
  $id=(int)$_POST['id'];
  $stmt=$conn->prepare("SELECT image_url FROM products WHERE id=?");
  $stmt->bind_param('i',$id); $stmt->execute(); $stmt->bind_result($json); $stmt->fetch(); $stmt->close();
  foreach (json_decode($json,true)?:[] as $p) if ($p && file_exists($p)) unlink($p);
  $stmt=$conn->prepare("DELETE FROM products WHERE id=?");
  $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close();
  header('Location: admin.php');
  exit;
}

/* ── 3. Pagination & fetch ───────────────────────────── */
$per=10;$page=max(1,(int)($_GET['page']??1));$off=($page-1)*$per;
$total=$conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'];
$pages=ceil($total/$per);

$stmt=$conn->prepare(
  "SELECT id,product_name,size,price,color,image_url,status
     FROM products ORDER BY created_at DESC LIMIT ?,?");
$stmt->bind_param('ii',$off,$per); $stmt->execute();
$products=$stmt->get_result(); $stmt->close();

/* ── 4. Admin info ───────────────────────────────────── */
$stmt=$conn->prepare("SELECT username FROM admins WHERE id=?");
$stmt->bind_param('i',$_SESSION['admin_id']); $stmt->execute();
$stmt->bind_result($username); $stmt->fetch(); $stmt->close();
$avatar='img/default-avatar.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Products – JAR Garments</title>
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
</style>
</head>
<body>
<div class="wrapper">

  <!-- SIDEBAR (original layout) -->
  <aside class="sidebar">
    <div class="sidebar-logo"><h5>JAR Garments</h5></div>

    <div class="sidebar-profile">
      <img src="" width="60" class="rounded-circle" alt="">
      <div class="fw-semibold"><?= htmlspecialchars($username) ?></div>
    </div>

    <nav class="flex-grow-1 px-2">
      <ul class="nav nav-pills flex-column">
        <li class="nav-item"><a href="orders.php"    class="nav-link"><i data-lucide="shopping-cart"></i> Orders</a></li>
        <li class="nav-item"><a href="customers.php" class="nav-link"><i data-lucide="users"></i> Customers</a></li>
        <li class="nav-item"><a href="admin.php"     class="nav-link active"><i data-lucide="package"></i> Products</a></li>
        <li class="nav-item"><a href="analytics.php" class="nav-link"><i data-lucide="bar-chart-3"></i> Analytics</a></li>
      </ul>
    </nav>

    <div class="mt-auto p-4 border-top text-center">
      <form method="POST" action="admin_logout.php">
        <button type="submit" class="logout-btn">Logout</button>
      </form>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">
    <nav class="navbar px-4 shadow-sm">
      <form class="d-flex flex-grow-1"><input class="form-control me-2" placeholder="Search products…"></form>
    </nav>

    <div class="container-fluid py-4">
      <div class="d-flex align-items-center mb-4">
        <h1 class="h3 me-auto">Products</h1>
        <button class="btn btn-primary btn-sm me-2" data-bs-toggle="modal" data-bs-target="#addModal">Add</button>
      </div>

      <div class="card shadow-sm mb-3">
        <div class="card-body p-0">
          <table class="table table-striped table-hover mb-0">
            <thead class="table-light"><tr><th>Image</th><th>Name</th><th>Size</th><th>Price</th><th>Color</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php while($p=$products->fetch_assoc()):
              $imgs=json_decode($p['image_url'],true)?:[]; $thumb=$imgs[0]??''; ?>
              <tr>
                <td><img src="<?= $thumb?:'https://via.placeholder.com/30' ?>" width="30" height="30" class="rounded"></td>
                <td><?= htmlspecialchars($p['product_name']) ?></td>
                <td><?= $p['size'] ?></td>
                <td>₱<?= number_format($p['price'],2) ?></td>
                <td><?= htmlspecialchars($p['color']) ?></td>
                <td><span class="badge bg-success"><?= ucfirst($p['status']) ?></span></td>
                <td class="text-end d-flex justify-content-end gap-2">
                  <button class="btn btn-outline-secondary btn-sm"
                          data-bs-toggle="modal" data-bs-target="#editModal"
                          data-id="<?= $p['id'] ?>"
                          data-name="<?= htmlspecialchars($p['product_name']) ?>"
                          data-size="<?= $p['size'] ?>"
                          data-price="<?= $p['price'] ?>"
                          data-color="<?= htmlspecialchars($p['color']) ?>"
                          data-status="<?= $p['status'] ?>"
                          data-images='<?= htmlspecialchars(json_encode($imgs)) ?>'>Edit</button>
                  <form method="POST" onsubmit="return confirm('Delete this product?');">
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button class="btn btn-outline-danger btn-sm">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if($pages>1): ?>
      <nav class="d-flex justify-content-end">
        <ul class="pagination mb-0">
          <?php for($i=1;$i<=$pages;$i++): ?><li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li><?php endfor; ?>
        </ul>
      </nav>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ADD MODAL (unchanged design) -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Add Product</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="product_name" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Size</label><select name="size" class="form-select"><option>S</option><option>M</option><option>L</option><option>XL</option><option>XXL</option></select></div>
            <div class="col-md-3"><label class="form-label">Price</label><input name="price" type="number" step="0.01" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Body</label><input name="color_body" type="color" class="form-control form-control-color"></div>
            <div class="col-md-4"><label class="form-label">Accent</label><input name="color_accent" type="color" class="form-control form-control-color"></div>
            <div class="col-md-4"><label class="form-label">Trim</label><input name="color_trim" type="color" class="form-control form-control-color"></div>
            <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><option value="available">Available</option><option value="unavailable">Unavailable</option></select></div>
            <?php for($i=0;$i<4;$i++): ?><div class="col-md-3"><label class="form-label">Image <?= $i+1 ?></label><input type="file" name="images[]" accept="image/*" class="form-control"></div><?php endfor; ?>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
      </form>
    </div>
  </div>
</div>

<!-- EDIT MODAL (unchanged design) -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Edit Product</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="edit-id"><input type="hidden" name="existing_images" id="edit-existing">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input id="edit-name" name="product_name" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Size</label><select id="edit-size" name="size" class="form-select"><option>S</option><option>M</option><option>L</option><option>XL</option><option>XXL</option></select></div>
            <div class="col-md-3"><label class="form-label">Price</label><input id="edit-price" name="price" type="number" step="0.01" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Body</label><input id="edit-body" name="color_body" type="color" class="form-control form-control-color"></div>
            <div class="col-md-4"><label class="form-label">Accent</label><input id="edit-accent" name="color_accent" type="color" class="form-control form-control-color"></div>
            <div class="col-md-4"><label class="form-label">Trim</label><input id="edit-trim" name="color_trim" type="color" class="form-control form-control-color"></div>
            <div class="col-md-4"><label class="form-label">Status</label><select id="edit-status" name="status" class="form-select"><option value="available">Available</option><option value="unavailable">Unavailable</option></select></div>
            <?php for($i=0;$i<4;$i++): ?><div class="col-md-3 text-center"><img id="pv<?= $i ?>" src="https://via.placeholder.com/80" width="80" class="mb-1 img-prev"><input type="file" name="images[]" accept="image/*" class="form-control"></div><?php endfor; ?>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Update</button></div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>lucide.createIcons()</script>
<script>
/* Prefill Edit Modal */
document.getElementById('editModal').addEventListener('show.bs.modal',e=>{
  const d=e.relatedTarget.dataset;
  document.getElementById('edit-id').value=d.id;
  document.getElementById('edit-existing').value=d.images;
  document.getElementById('edit-name').value=d.name;
  document.getElementById('edit-size').value=d.size;
  document.getElementById('edit-price').value=d.price;
  const c=(d.color||'').split(',');
  document.getElementById('edit-body').value=c[0]||'#ffffff';
  document.getElementById('edit-accent').value=c[1]||'#cccccc';
  document.getElementById('edit-trim').value=c[2]||'#999999';
  document.getElementById('edit-status').value=d.status;
  JSON.parse(d.images||'[]').forEach((src,i)=>document.getElementById('pv'+i).src = src || 'https://via.placeholder.com/80');
});
</script>
</body>
</html>
