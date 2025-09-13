<?php
/* ───────────── SESSION & DB ───────────── */
session_start();
require_once 'db_connection.php';   //  $conn (mysqli)

/* ───────── HANDLE “ADD TO CART” ───────── */
if (isset($_GET['add_to_cart'])) {
    $cid = $_SESSION['customer_id'] ?? 0;
    if (!$cid) { header('Location: index.php'); exit; }

    $pid      = (int)($_GET['product_id'] ?? 0);
    $size     = trim($_GET['size'] ?? '');
    $cols     = array_filter([
        trim($_GET['color1'] ?? ''),
        trim($_GET['color2'] ?? ''),
        trim($_GET['color3'] ?? '')
    ]);
    $color    = implode(',', $cols);
    $quantity = max(1, (int)($_GET['quantity'] ?? 1));

    if ($pid <= 0) { header('Location: plisting.php'); exit; }

    $chk = mysqli_prepare($conn,"SELECT price FROM products WHERE id=?");
    mysqli_stmt_bind_param($chk,'i',$pid);
    mysqli_stmt_execute($chk);
    mysqli_stmt_bind_result($chk,$unitPrice);
    if (!mysqli_stmt_fetch($chk)) { mysqli_stmt_close($chk); header('Location: plisting.php'); exit; }
    mysqli_stmt_close($chk);

    $lineTotal = $unitPrice * $quantity;
    $ins = mysqli_prepare($conn,"
      INSERT INTO cart (customer_id,product_id,quantity,size,color,price)
      VALUES (?,?,?,?,?,?)");
    mysqli_stmt_bind_param($ins,'iiissd',$cid,$pid,$quantity,$size,$color,$lineTotal);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    header('Location: dashboard.php?cart=1'); exit;
}

/* ───────── SEARCH HANDLING ───────── */
$keyword = trim($_GET['keyword'] ?? '');
$where   = "status='available'";
$params  = [];
$types   = '';

if ($keyword !== '') {
    $where .= " AND (product_name LIKE CONCAT('%', ?, '%') OR color LIKE CONCAT('%', ?, '%'))";
    $params = [$keyword, $keyword];
    $types  = 'ss';
}

/* ───────── PAGINATION ───────── */
$perPage    = 8;
$page       = max(1,(int)($_GET['page'] ?? 1));
$offset     = ($page - 1) * $perPage;

if ($keyword !== '') {
    $stmtCount = mysqli_prepare($conn,"SELECT COUNT(*) c FROM products WHERE $where");
    mysqli_stmt_bind_param($stmtCount, $types, ...$params);
    mysqli_stmt_execute($stmtCount);
    $resCount = mysqli_stmt_get_result($stmtCount);
    $totalRows = (int)$resCount->fetch_assoc()['c'];
    mysqli_stmt_close($stmtCount);

    if ($totalRows === 0) {
        echo "<script>alert('No products matched \"$keyword\"'); window.location.href='dashboard.php';</script>";
        exit;
    }
} else {
    $totalRows = (int)mysqli_query($conn,
        "SELECT COUNT(*) c FROM products WHERE status='available'")
        ->fetch_assoc()['c'];
}
$totalPages = max(1, ceil($totalRows / $perPage));

/* ───────── FETCH PRODUCTS (paged) ───────── */
if ($keyword !== '') {
    $stmt = mysqli_prepare($conn,"
      SELECT * FROM products
       WHERE $where
       ORDER BY product_name
       LIMIT ? OFFSET ?");
    $types2 = $types . "ii";
    $params2 = array_merge($params, [$perPage, $offset]);
    mysqli_stmt_bind_param($stmt, $types2, ...$params2);
} else {
    $stmt = mysqli_prepare($conn,"
      SELECT * FROM products
       WHERE status='available'
       ORDER BY product_name
       LIMIT ? OFFSET ?");
    mysqli_stmt_bind_param($stmt,'ii',$perPage,$offset);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$rows=[];
while($r=mysqli_fetch_assoc($res)){
  $imgs = json_decode($r['image_url'],true) ?: [];
  $cols = $r['color'] ? array_filter(array_map('trim',explode(',',$r['color']))) : [];
  $rows[]=[
    'id'    => (int)$r['id'],
    'img'   => $imgs[0] ?? '',
    'images'=> $imgs,
    'title' => $r['product_name'],
    'price' => '₱ '.number_format($r['price'],2),
    'old'   => '',
    'cols'  => $cols
  ];
}
mysqli_free_result($res);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Product Listing – JAR Garments</title>
<link rel="stylesheet" href="plistingg.css?v=3">
<link rel="stylesheet" href="style.css?v=3"/>
<style>
/* (lahat ng CSS mo unchanged — nilagay ko pa rin dito exactly gaya ng pinasa mo) */
.products{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(160px,1fr));
  gap:1rem;
}
.products .card{
  display:flex;flex-direction:column;
  border:1px solid #eee;border-radius:.5rem;
  overflow:hidden;background:#fff;text-decoration:none;color:inherit;
  transition:transform .15s;
}
.products .card:hover{transform:translateY(-4px)}
.products .card figure{margin:0;flex:1}
.products .card figure img{width:100%;height:100%;object-fit:cover}
.products .card .info{padding:.5rem;text-align:center;background:#fff}
.products .card .swatches span{display:inline-block;width:12px;height:12px;border-radius:50%;margin-right:2px}
.zoom-lens{position:absolute;width:120px;height:120px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 8px rgba(0,0,0,.35);pointer-events:none;background-repeat:no-repeat;display:none;cursor:none}
.pdp-gallery{position:relative}
.pdp-thumbs img{width:48px;height:48px;object-fit:cover;border:2px solid transparent;border-radius:.25rem;cursor:pointer;margin-right:.25rem}
.pdp-thumbs img.active{border-color:#bb2c27}
.chips button{border:1px solid #bbb;background:#fff;padding:.25rem .5rem;cursor:pointer;margin:.125rem}
.chips button.active{background:#bb2c27;color:#fff;border-color:#bb2c27}
.qty-btn{padding:.5rem 1rem;font-size:1.25rem;background:#eee;border:none;cursor:pointer;margin:0 .5rem}
.pagination{display:flex;justify-content:center;gap:.25rem;margin:2rem 0}
.pagination a{display:block;padding:.4rem .75rem;border:1px solid #ccc;border-radius:.375rem;text-decoration:none;color:#000;font-family:monospace}
.pagination a.active{background:#1f2430;color:#fff;border-color:#1f2430;pointer-events:none}
</style>
</head>
<body>
<!-- TOP BAR -->
<header class="top-bar"><h1 class="logo">JAR GARMENTS</h1></header>

<!-- HERO -->
<figure class="hero-wrap">
  <img id="hero" src="pic/banner.png" alt="collection banner">
</figure>

<!-- PRODUCT GRID -->
<section id="productWrap" class="products"></section>

<!-- PAGINATION BAR -->
<nav class="pagination">
  <?php for($i=1;$i<=$totalPages;$i++): ?>
    <a href="?page=<?=$i?><?= $keyword ? '&keyword='.urlencode($keyword) : '' ?>" class="<?=$i==$page?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</nav>

<!-- QUICK-VIEW MODAL -->
<div id="pdpModal" class="pdp-modal" aria-hidden="true">
  <div class="pdp-dialog">
    <button class="pdp-close" aria-label="Close">×</button>
    <div class="pdp-gallery">
      <img id="pdpHero" src="" alt="">
      <span id="zoomLens" class="zoom-lens"></span>
      <div id="pdpThumbs" class="pdp-thumbs"></div>
    </div>
    <aside class="pdp-info">
      <h1 id="pdpTitle"></h1>
      <p class="pdp-price"><span id="pdpOld" class="old"></span><span id="pdpNew" class="new"></span></p>
      <div class="pdp-colors">
        <label><span class="lbl">Color&nbsp;1:</span><input type="color" id="color1" class="color-picker"></label>
        <label><span class="lbl">Color&nbsp;2:</span><input type="color" id="color2" class="color-picker"></label>
        <label><span class="lbl">Color&nbsp;3:</span><input type="color" id="color3" class="color-picker"></label>
      </div>
      <div class="pdp-sizes"><span class="lbl">Size:</span><div id="pdpSizes" class="chips"></div></div>
      <div class="pdp-quantity">
        <button type="button" id="decreaseQty" class="qty-btn">−</button>
        <input type="number" id="qtyValue" value="1" min="1" style="width:60px; text-align:center;">

        <button type="button" id="increaseQty" class="qty-btn">＋</button>
      </div>
      <button class="btn-add" id="btnAddToCart">ADD&nbsp;TO&nbsp;CART</button>
    </aside>
  </div>
</div>

<!-- SEARCH SLIDE-UP -->
<div id="searchSlidePanel" class="search-slide">
  <div class="search-panel-inner">
    <input type="text" class="search-input" placeholder="Search by keyword">
  </div>
</div>

<!-- BOTTOM NAV -->
<nav class="bottom-nav">
  <a href="dashboard.php" class="bn-btn sm" title="Home">
    <svg class="feather" viewBox="0 0 24 24"><path d="M3 9.5 12 3l9 6.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/></svg>
  </a>
  <a href="#" id="searchToggleBtn" class="bn-btn raised" title="Search">
    <svg class="feather" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
  </a>
  <a href="profile.php" class="bn-btn sm" title="Account">
    <svg class="feather" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a4 4 0 0 1 3-3.87L12 13l5 2.13A4 4 0 0 1 20 19v2"/></svg>
  </a>
</nav>

<script>
const qs =(s,c=document)=>c.querySelector(s),
      qsa=(s,c=document)=>[...c.querySelectorAll(s)],
      DATA={'1':<?= json_encode($rows,
        JSON_UNESCAPED_SLASHES|
        JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>},
      wrap    = qs("#productWrap"),
      modal   = qs("#pdpModal"),
      hero    = qs("#pdpHero"),
      lens    = qs("#zoomLens"),
      thumbs  = qs("#pdpThumbs"),
      tEl     = qs("#pdpTitle"),
      oldEl   = qs("#pdpOld"),
      newEl   = qs("#pdpNew"),
      sizeBox = qs("#pdpSizes"),
      pickers = [qs("#color1"),qs("#color2"),qs("#color3")],
      decBtn  = qs("#decreaseQty"),
      incBtn  = qs("#increaseQty"),
      qtyEl   = qs("#qtyValue"), // now an <input type="number">
      btnAdd  = qs("#btnAddToCart");
let quantity = 1;

/* ───────── RENDER CARDS ───────── */
DATA['1'].forEach((p,i)=>{
  wrap.insertAdjacentHTML('beforeend',`
    <a href="#" class="card" data-idx="${i}">
      <figure><img src="${p.img}" alt="${p.title}"></figure>
      <div class="info">
        <span class="title">${p.title}</span>
        <span class="price">${p.price}</span>
        <div class="swatches">
          ${p.cols.map(c=>`<span style="background:${c}"></span>`).join('')}
        </div>
      </div>
    </a>`);
});

/* ───────── OPEN MODAL ───────── */
wrap.addEventListener('click',e=>{
  const card=e.target.closest('.card');
  if(!card) return;
  e.preventDefault();
  const p=DATA['1'][card.dataset.idx];

  btnAdd.dataset.id=p.id;

  hero.src=p.images[0]||'';
  hero.alt=p.title;
  tEl.textContent=p.title;
  oldEl.textContent=p.old;
  newEl.textContent=p.price;

  /* build thumbs for every image */
  thumbs.innerHTML=p.images.map((src,i)=>`
    <img src="${src}" class="${i===0?'active':''}" data-idx="${i}">
  `).join('');

  /* click-thumb = swap hero */
  thumbs.onclick=e=>{
    const t=e.target.closest('img');
    if(!t) return;
    qsa('#pdpThumbs img').forEach(x=>x.classList.remove('active'));
    t.classList.add('active');
    hero.src=t.src;
    hero.onload=()=>zoom(hero,lens,2);   // re-init zoom
  };

  sizeBox.innerHTML=['S','M','L','XL','XXL']
    .map(s=>`<button>${s}</button>`).join('');
  qsa('#pdpSizes button').forEach(b=>{
    b.onclick=()=>{qsa('#pdpSizes button').forEach(x=>x.classList.remove('active'));b.classList.add('active');};
  });

  pickers.forEach((pk,i)=>{
    pk.value=p.cols[i]||'#ffffff';
    btnAdd.dataset[`color${i+1}`]=pk.value;
    pk.oninput=()=>btnAdd.dataset[`color${i+1}`]=pk.value;
  });

  // Reset quantity
  quantity = 1;
  qtyEl.value = 1;
  btnAdd.dataset.quantity = 1;

  modal.style.display='flex';
  modal.setAttribute('aria-hidden','false');
  hero.onload=()=>zoom(hero,lens,2);
});

/* ───────── QTY BUTTONS + INPUT ───────── */
decBtn.onclick=()=>{
  if(quantity>1) quantity--;
  qtyEl.value = quantity;
  btnAdd.dataset.quantity = quantity;
};
incBtn.onclick=()=>{
  quantity++;
  qtyEl.value = quantity;
  btnAdd.dataset.quantity = quantity;
};
// Manual typing support
qtyEl.addEventListener('input',()=>{
  let val = parseInt(qtyEl.value) || 1;
  if(val < 1) val = 1;
  quantity = val;
  qtyEl.value = val;
  btnAdd.dataset.quantity = val;
});

/* ───────── ADD TO CART ───────── */
btnAdd.addEventListener('click',()=>{
  const sz=qs('#pdpSizes .active')?.textContent;
  if(!sz){ alert('Select a size.'); return; }
  const u=new URL(location.href);
  u.searchParams.set('add_to_cart','1');
  u.searchParams.set('product_id',btnAdd.dataset.id);
  u.searchParams.set('size',sz);
  u.searchParams.set('color1',btnAdd.dataset.color1);
  u.searchParams.set('color2',btnAdd.dataset.color2);
  u.searchParams.set('color3',btnAdd.dataset.color3);
  u.searchParams.set('quantity',btnAdd.dataset.quantity);
  location.href=u;
});

/* ───────── CLOSE + ZOOM ───────── */
modal.addEventListener('click',e=>{
  if(e.target===modal||e.target.classList.contains('pdp-close')){
    modal.style.display='none';
    modal.setAttribute('aria-hidden','true');
    lens.style.display='none';
    hero.onmousemove=null;
  }
});
window.addEventListener('keydown',e=>{
  if(e.key==='Escape'&&modal.getAttribute('aria-hidden')==='false')
    qs('.pdp-close').click();
});
function zoom(img,lens,z=2){
  const r=lens.offsetWidth/2,
        rect=img.getBoundingClientRect();
  lens.style.backgroundImage=`url(${img.src})`;
  lens.style.backgroundSize=`${rect.width*z}px ${rect.height*z}px`;
  lens.style.display='block';
  img.onmousemove=e=>{
    const x=e.clientX-rect.left, y=e.clientY-rect.top;
    lens.style.left=`${x-r}px`; lens.style.top=`${y-r}px`;
    lens.style.backgroundPosition=`${-(x*z-r)}px ${-(y*z-r)}px`;
  };
  img.onmouseenter=()=>lens.style.display='block';
  img.onmouseleave=()=>lens.style.display='none';
}

/* ───────── SEARCH PANEL ───────── */
document.addEventListener('DOMContentLoaded',()=>{
  const btn=qs('#searchToggleBtn'),
        panel=qs('#searchSlidePanel'),
        inp=panel.querySelector('.search-input');
  btn.addEventListener('click',e=>{
    e.preventDefault();
    panel.classList.toggle('active');
    btn.classList.toggle('active');
    if(panel.classList.contains('active'))
      setTimeout(()=>inp.focus(),300);
  });
  document.addEventListener('keydown',e=>{
    if(e.key==='Escape'){
      panel.classList.remove('active');
      btn.classList.remove('active');
    }
  });
});
</script>

</body>
</html>
