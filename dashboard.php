<?php
session_start();
if (empty($_SESSION['customer_id'])) {
  header('Location: index.php');
  exit;
}
require_once 'db_connection.php'; // $conn

// ───────── HANDLE REMOVE FROM CART ─────────
if (isset($_GET['remove'])) {
    $rm = (int) $_GET['remove'];
    $del = mysqli_prepare($conn,
      "DELETE FROM cart WHERE id = ? AND customer_id = ?");
    mysqli_stmt_bind_param($del, "ii", $rm, $_SESSION['customer_id']);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);
    header('Location: dashboard.php?cart=1');
    exit;
}

// ───────── FETCH CART ITEMS (newest first) ─────────
$cid = (int) $_SESSION['customer_id'];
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

// ───────── FETCH LATEST-3 PRODUCTS FOR “YOU MAY ALSO LIKE” ─────────
$latestStmt = mysqli_prepare(
  $conn,
  "SELECT id, product_name, image_url
     FROM products
    WHERE status = 'available'
 ORDER BY created_at DESC
    LIMIT 3"
);
mysqli_stmt_execute($latestStmt);
$latestRes = mysqli_stmt_get_result($latestStmt);
$latest    = mysqli_fetch_all($latestRes, MYSQLI_ASSOC);
mysqli_stmt_close($latestStmt);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard – JAR Garments</title>
  <link rel="stylesheet" href="style.css?v=3" />
  <style>
    /* ─── Cart Sidebar Color-Picker Swatches ─── */
    .cart-sidebar { display: flex; flex-direction: column; }
    .cart-items  { flex: 1; overflow-y: auto; padding: 0 16px; max-height: calc(100vh - 360px); }
    .cart-summary { padding: 1rem 16px; border-top: 1px solid #eee; font-size: 14px; }
    .cart-summary .line { display: flex; justify-content: space-between; text-transform: uppercase; font-weight: 600; }
    .cart-footer  { margin-top: auto; padding: 1rem 16px; }
    .review-cart-btn { width: 100%; padding: 1.2rem 0; background: #000 !important; color: #fff !important; border: none; border-radius: 6px; font-size: 1rem; font-weight: 700; transition: background 0.3s ease, transform 0.3s ease; }
    .review-cart-btn:hover { background: #ffa600 !important; transform: translateY(-2px); }

    /* ── Cart-item layout ── */
    .cart-item { display: flex; align-items: flex-start; gap: 12px; padding: 12px 0; border-bottom: 1px solid #eee; }
    #cartSidebar .cart-thumb { flex: 0 0 140px !important; width: 140px !important; height: 140px !important; object-fit: contain !important; background: transparent !important; box-shadow: none !important; border-radius: 0 !important; }
    .item-info { flex: 1; font-size: 14px; line-height: 1.3; }
    .item-title { font-weight: 500; margin-bottom: 4px; }
    .item-variant { color: #555; font-size: 12px; margin-bottom: 6px; }

    .item-colors { display: flex; gap: 6px; margin: 6px 0; }
    .item-colors .color-picker { width: 20px; height: 20px; padding: 0; border: none; border-radius: 50%; pointer-events: none; margin-right: 6px; appearance: none; }
    .item-colors .color-picker::-webkit-color-swatch-wrapper { padding: 0; border-radius: 50%; }
    .item-colors .color-picker::-webkit-color-swatch { border-radius: 50%; }
    .item-colors .color-picker::-moz-color-swatch { border-radius: 50%; border: none; }

    .remove-item { font-size: 20px; color: #ee4d2d; text-decoration: none; margin-left: auto; }

    /* ─── Hide the “Favourite” icon ─── */
    .top-right.fixed-nav .icon-button[title="Favourite"] { display: none !important; }
  </style>
</head>

<body>
  <!-- ░░░ Scroll indicator ░░░ -->
  <div class="scroll-indicator">
    <span class="dot active"></span>
    <span class="dot"></span>
    <span class="dot"></span>
    <span class="dot"></span>
  </div>

  <div id="pageContent">
    <!-- ░░░ HERO ░░░ -->
    <section class="hero" id="hero">
      <div class="top-left">
        <div class="logo-main">JAR</div>
        <div class="logo-sub">GARMENTS</div>
      </div>
      <div class="top-right fixed-nav">
        <a href="#" class="icon-button" title="Favourite">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
               stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
               class="feather feather-heart">
            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.8 1-1a5.5 5.5 0 0 0 0-7.8z"/>
          </svg>
        </a>
        <a href="#" class="icon-button" title="Cart" id="openCartBtn">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
               stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
               class="feather feather-shopping-cart">
            <circle cx="9" cy="21" r="1"/>
            <circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.7 13.4a1 1 0 0 0 1 .8h9.5a1 1 0 0 0 1-.8l1.3-7.2H6"/>
          </svg>
        </a>
        <a href="logout.php" class="login-button" id="logoutBtn">Log out</a>
      </div>
      <div class="logo-container animated-logo">
        <div class="logo-main">JAR</div>
        <div class="logo-sub">GARMENTS</div>
      </div>
    </section>

    <!-- ░░░ “You may also like” ░░ -->
    <section class="ymyl" id="designs">
      <header class="ymyl-top">
        <h2><span>JAR GARMENTS</span><br/><span>DESIGNS</span></h2>
       
        </a>
      </header>
      <div class="ymyl-grid">
        <?php foreach ($latest as $idx => $p):
          $imgs  = json_decode($p['image_url'], true) ?: [];
          $thumb = htmlspecialchars($imgs[0] ?? 'pic/placeholder.png');
          $label = 'LOOK ' . ($idx + 1);
        ?>
        <a href="plisting.php?pid=<?= $p['id'] ?>" class="look-link">
          <figure>
            <img src="<?= $thumb ?>" alt="<?= $label ?>" />
            
          </figure>
        </a>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- ░░░ Split panel ░░░ -->
    <section class="summer-collection" id="summer">
      <div class="sc-col left">
        <img src="pic/16.png" alt="" />
        <ul class="sc-menu">
          <li>POLO-SHIRTS</li><li>EMBROID LOGO</li><li>CUSTOM COLOR</li><li>CUSTOM DESIGNS</li>
        </ul>
      </div>
      <div class="sc-title"><h2>JAR GARMENTS</h2><span class="year">1989</span></div>
      <div class="sc-col right">
        <img src="pic/18.png" alt="" />
        <ul class="sc-menu">
          <li>POLO-SHIRTS</li><li>EMBROID LOGO</li><li>CUSTOM COLOR</li><li>CUSTOM DESIGNS</li>
        </ul>
      </div>
    </section>

    <!-- ░░░ Product collage ░░░ -->
    <section class="product-collage">
      <figure class="pc-item tall"><img src="pic/20.png" alt=""/><figcaption class="pc-info"></figure>
      <figure class="pc-item"><img src="pic/21.png" alt=""/></figure>
      <figure class="pc-item focus-collar"><img src="pic/22.png" alt=""/></figure>
    </section>
  </div> <!-- / #pageContent -->

  <!-- ░░░ Bottom floating nav ░░░ -->
  <nav class="bottom-nav">
    <a href="dashboard.php" class="bn-btn sm" title="Home"><svg class="feather" viewBox="0 0 24 24"><path d="M3 9.5 12 3l9 6.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1"/></svg></a>
    <a href="#" id="searchToggleBtn" class="bn-btn raised" title="Search"><svg class="feather" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></a>
    <a href="profile.php" class="bn-btn sm" title="Account"><svg class="feather" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a4 4 0 0 1 3-3.87L12 13l5 2.13A4 4 0 0 1 20 19v2"/></svg></a>
  </nav>

  <!-- 🔍 SLIDE-UP SEARCH PANEL -->
  <div id="searchSlidePanel" class="search-slide"><div class="search-panel-inner"><form id="dashboardSearchForm" action="plisting.php" method="get"><input type="text" name="keyword" class="search-input" placeholder="Search by keyword" required/></form></div></div>

  <!-- ✅ CART OVERLAY & SIDEBAR -->
  <div id="cartOverlay" class="cart-overlay"></div>
  <aside id="cartSidebar" class="cart-sidebar">
    <div class="cart-header-text"><div class="logo-main">JAR</div><div class="logo-sub">GARMENTS</div></div>
    <button id="closeCart" class="close-cart" aria-label="Close Cart">&times;</button>
    <h2 class="cart-title">Your Cart</h2>
    <div class="cart-items">
      <?php if (mysqli_num_rows($res) === 0): ?>
        <p class="empty">Your cart is empty.</p>
      <?php else:
        $cartTotal = 0;
        while ($row = mysqli_fetch_assoc($res)):
          $lineSubtotal = $row['unit_price'] * $row['quantity'];
          $cartTotal   += $lineSubtotal;
          $imgs  = json_decode($row['image_url'], true) ?: [];
          $thumb = htmlspecialchars($imgs[0] ?? '');
      ?>
      <div class="cart-item" data-line="<?= $row['line_id'] ?>">
        <img src="<?= $thumb ?>" class="cart-thumb" alt="<?= htmlspecialchars($row['product_name']) ?>" />
        <div class="item-info">
          <div class="item-title"><?= htmlspecialchars($row['product_name']) ?></div>
          <div class="item-variant">Size: <?= htmlspecialchars($row['size']) ?></div>
          <div class="item-variant">Colors: <?= htmlspecialchars($row['color']) ?></div>
          <div class="item-variant">Quantity: <?= (int)$row['quantity'] ?></div>
          <div class="item-variant">Unit Price: ₱<?= number_format($row['unit_price'], 2) ?></div>
          <div class="item-variant">Total: ₱<?= number_format($lineSubtotal, 2) ?></div>
          <div class="item-colors">
            <?php foreach (array_filter(explode(',', $row['color'])) as $col): ?>
              <input type="color" class="color-picker" value="<?= htmlspecialchars($col) ?>" disabled/>
            <?php endforeach; ?>
          </div>
        </div>
        <a href="dashboard.php?remove=<?= $row['line_id'] ?>" class="remove-item" aria-label="Remove">&times;</a>
      </div>
      <?php endwhile; endif; ?>
    </div>
    <div class="cart-summary"><div class="line"><span>Subtotal</span><span>₱<?= number_format($cartTotal ?? 0, 2) ?></span></div></div>
    <div class="cart-footer"><a href="cart.php" class="btn-solid review-cart-btn">Review Cart</a></div>
  </aside>

  <!-- ░░░ Scripts ░░░ -->
  <script>
    /* ---------- SECTION LISTS & WHEEL SMOOTHING ---------- */
    const sections = Array.from(document.querySelectorAll("section"));
    const dots     = Array.from(document.querySelectorAll(".scroll-indicator .dot"));
    let ticking = false;
    window.addEventListener("wheel", e => {
      if (!ticking) {
        ticking = true;
        const dir = e.deltaY > 0 ? 1 : -1;
        const curr = sections.find(s => {
          const r = s.getBoundingClientRect();
          return r.top >= 0 && r.top < innerHeight;
        });
        let idx = sections.indexOf(curr) + dir;
        idx = Math.max(0, Math.min(idx, sections.length - 1));
        sections[idx].scrollIntoView({ behavior: "smooth" });
        setTimeout(() => (ticking = false), 1000);
      }
      e.preventDefault();
    }, { passive: false });

    /* ---------- DOT INDICATOR ---------- */
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const i = sections.indexOf(entry.target);
          dots.forEach(d => d.classList.remove("active"));
          if (dots[i]) dots[i].classList.add("active");
        }
      });
    }, { threshold: 0.55 });
    sections.forEach(sec => observer.observe(sec));

    /* ---------- SEARCH TOGGLE ---------- */
    document.addEventListener("DOMContentLoaded", () => {
      const searchBtn   = document.getElementById("searchToggleBtn");
      const searchPanel = document.getElementById("searchSlidePanel");
      const searchForm  = document.getElementById("dashboardSearchForm");
      const searchInput = searchForm.querySelector(".search-input");

      searchBtn.addEventListener("click", e => {
        e.preventDefault();
        searchPanel.classList.toggle("active");
        searchBtn.classList.toggle("active");
        if (searchPanel.classList.contains("active")) {
          searchInput.focus();
        }
      });

      document.addEventListener("keydown", e => {
        if (e.key === "Escape") {
          searchPanel.classList.remove("active");
          searchBtn.classList.remove("active");
        }
      });

      searchInput.addEventListener("keydown", e => {
        if (e.key === "Enter") {
          e.preventDefault();
          if (searchInput.value.trim()) searchForm.submit();
        }
      });
    });

    /* ---------- CART SIDEBAR BEHAVIOR ---------- */
    document.addEventListener("DOMContentLoaded", () => {
      const openCartBtn  = document.getElementById("openCartBtn"),
            closeCartBtn = document.getElementById("closeCart"),
            cartSidebar  = document.getElementById("cartSidebar"),
            cartOverlay  = document.getElementById("cartOverlay"),
            pageContent  = document.getElementById("pageContent"),
            cartItems    = document.querySelector("#cartSidebar .cart-items");

      function openCart() {
        cartSidebar.classList.add("open");
        cartOverlay.classList.add("active");
        pageContent.classList.add("blur");
      }
      function closeCart() {
        cartSidebar.classList.remove("open");
        cartOverlay.classList.remove("active");
        pageContent.classList.remove("blur");
      }

      openCartBtn.addEventListener("click", e => { e.preventDefault(); openCart(); });
      closeCartBtn.addEventListener("click", e => { e.preventDefault(); closeCart(); });
      cartOverlay.addEventListener("click", e => {
        if (!cartSidebar.contains(e.target)) closeCart();
      });
      document.addEventListener("keydown", e => {
        if (e.key === "Escape") closeCart();
      });

      if (cartItems) {
        cartItems.style.overscrollBehavior = "contain";
        cartItems.addEventListener("wheel", e => e.stopPropagation(), { passive: false });
      }

      if (new URLSearchParams(location.search).get("cart") === "1") {
        openCart();
      }
    });
  </script>
</body>
</html>
