<?php
/**
 * index.php  – JAR Garments landing page
 * (No lines removed, only augmented.)
 *
 * We inject one tiny PHP query at the very top to grab the three
 * latest “available” products, then loop through those inside
 * <div class="ymyl-grid">. Everything else stays byte-for-byte.
 */

require_once 'db_connection.php';                // exposes $conn

// pull the 3 most-recent available products
$latestProdStmt = mysqli_prepare(
  $conn,
  "SELECT id, product_name, image_url
     FROM products
    WHERE status = 'available'
 ORDER BY created_at DESC
    LIMIT 3"
);
mysqli_stmt_execute($latestProdStmt);
$prodRes   = mysqli_stmt_get_result($latestProdStmt);
$latest    = mysqli_fetch_all($prodRes, MYSQLI_ASSOC);
mysqli_stmt_close($latestProdStmt);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>JAR Garments</title>

  <!-- Main stylesheet -->
  <link rel="stylesheet" href="style.css?v=3" />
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

      <!-- fixed nav (top-right) -->
      <div class="top-right fixed-nav">
        <!-- cart -->
        <a href="#" class="icon-button" title="Cart" id="openCartBtn">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
               stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
               class="feather feather-shopping-cart">
            <circle cx="9" cy="21" r="1"></circle>
            <circle cx="20" cy="21" r="1"></circle>
            <path d="M1 1h4l2.7 13.4a1 1 0 0 0 1 .8h9.5a1 1 0 0 0 1-.8l1.3-7.2H6" />
          </svg>
        </a>

        <!-- login -->
        <a href="#" class="login-button" id="openLogin">Log in</a>
      </div>

      <div class="logo-container animated-logo">
        <div class="logo-main">JAR</div>
        <div class="logo-sub">GARMENTS</div>
      </div>
    </section>

    <!-- ░░░ “You may also like” ░░░ -->
    <section class="ymyl" id="designs">
      <header class="ymyl-top">
        <h2><span>JAR GARMENTS</span><br /><span>DESIGNS</span></h2>

       
      </header>

      <div class="ymyl-grid">
        <?php if ($latest): ?>
          <?php foreach ($latest as $idx => $p):
                $imgs  = json_decode($p['image_url'], true) ?: [];
                $thumb = htmlspecialchars($imgs[0] ?? 'pic/placeholder.png');
                $look  = 'LOOK&nbsp;' . ($idx + 1);
          ?>
          <a href="plisting.php?pid=<?= $p['id'] ?>" class="look-link">
            <figure>
              <img src="<?= $thumb ?>" alt="<?= $look ?>" />
              
            </figure>
          </a>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- fallback if no products -->
          <p class="empty-state" style="grid-column:1/-1;text-align:center;">
            No products available yet.
          </p>
        <?php endif; ?>
      </div>
    </section>

    <!-- ░░░ Split panel ░░░ -->
    <section class="summer-collection" id="summer">
      <div class="sc-col left">
        <img src="pic/16.png" alt="" />
        <ul class="sc-menu">
          <li>POLO-SHIRTS</li>
          <li>EBROID LOGO</li>
          <li>CUSTOM COLOR</li>
          <li>CUSTOM DESIGNS</li>
        </ul>
      </div>

      <div class="sc-title">
        <h2>JAR GARMENTS</h2><span class="year">1989</span>
      </div>

      <div class="sc-col right">
        <img src="pic/18.png" alt="" />
        <ul class="sc-menu">
          <li>POLO-SHIRTS</li>
          <li>EBROID LOGO</li>
          <li>CUSTOM COLOR</li>
          <li>CUSTOM DESIGNS</li>
        </ul>
      </div>
    </section>

    <!-- ░░░ Product collage ░░░ -->
    <section class="product-collage">
      <figure class="pc-item tall">
        <img src="pic/20.png" alt="" />
        <figcaption class="pc-info">
          <span class="badge">NEW ARRIVAL</span>
          <h3>Dry Waffle Henley T-Shirt</h3>
          <p class="sub">The distinctive feel of waffle fabric</p>
          <p class="price">₱790</p>
        </figcaption>
      </figure>

      <figure class="pc-item"><img src="pic/21.png" alt="" /></figure>
      <figure class="pc-item focus-collar"><img src="pic/22.png" alt="" /></figure>
    </section>
  </div> <!-- / #pageContent -->

  <!-- ░░░ Bottom floating nav ░░░ -->
  <nav class="bottom-nav">
    <a href="#hero" class="bn-btn sm" title="Home">
      <svg class="feather" viewBox="0 0 24 24">
        <path d="M3 9.5 12 3l9 6.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/>
      </svg>
    </a>
    <a href="#designs" class="bn-btn" title="Search">
      <svg class="feather" viewBox="0 0 24 24">
        <circle cx="11" cy="11" r="8"/>
        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
    </a>
    <a href="profile.html" class="bn-btn sm" title="Account">
      <svg class="feather" viewBox="0 0 24 24">
        <circle cx="12" cy="7" r="4"/>
        <path d="M4 21v-2a4 4 0 0 1 3-3.87L12 13l5 2.13A4 4 0 0 1 20 19v2"/>
      </svg>
    </a>
  </nav>

  <!-- ░░░ Login modal ░░░ -->
<div class="login-modal" id="loginModal" role="dialog" aria-modal="true">
  <div class="login-dialog">
    <button class="close-modal" id="closeModal" aria-label="Close">&times;</button>
    <div class="login-grid">
      <!-- LEFT – LOGIN -->
      <form action="customer_login.php" method="POST" class="login-col">
        <h2>LOGIN</h2>
        <p class="subtxt">Log in with your email address and password.</p>

        <div class="field-group">
          <label for="loginEmail">Email address *</label>
          <input type="email" id="loginEmail" name="email" class="login-input"
                 placeholder="you@example.com" required />
        </div>

        <div class="field-group">
          <label for="loginPwd">Password *</label>
          <input type="password" id="loginPwd" name="password" class="login-input"
                 minlength="8" maxlength="20"
                 placeholder="Enter your password (8–20 characters)" required />
          <div class="row">
            <input type="checkbox" id="showPwd" />
            <label for="showPwd">Show password</label>
          </div>
        </div>

        <button class="btn-solid w-100" type="submit">LOG IN</button>
      </form>

      <!-- RIGHT – REGISTER -->
      <div class="login-col border-left">
        <h2>Create an account</h2>
        <p class="subtxt">
          If you create an account, it takes less time to go through checkout and complete your orders.
          Register today for free!
        </p>
        <a href="signup.php" class="btn-solid w-100 alt">CREATE AN ACCOUNT</a>
      </div>
    </div>
  </div>
</div>
  <!-- ✅ CART OVERLAY & SIDEBAR -->
  <div id="cartOverlay" class="cart-overlay"></div>
  <aside id="cartSidebar" class="cart-sidebar">
    <div class="cart-header-text">
      <div class="logo-main">JAR</div>
      <div class="logo-sub">GARMENTS</div>
    </div>
    <button id="closeCart" class="close-cart" aria-label="Close Cart">&times;</button>
    <h2 class="cart-title">Your Cart</h2>
    <div class="cart-items">
      <p class="empty">Your cart is empty.</p>
    </div>
    <div class="cart-footer"><button class="btn-solid review-cart-btn">Review Cart</button></div>
  </aside>

  <!-- ░░░ Scripts ░░░ -->
  <script>
    /* ---------- SECTION SCROLL ---------- */
    const sections = [...document.querySelectorAll("section")];
    const dots     = [...document.querySelectorAll(".scroll-indicator .dot")];
    let ticking = false;
    window.addEventListener("wheel", e => {
      if (!ticking) {
        ticking = true;
        const dir  = e.deltaY > 0 ? 1 : -1;
        const curr = sections.find(s => {
          const r = s.getBoundingClientRect();
          return r.top >= 0 && r.top < innerHeight;
        });
        let idx = sections.indexOf(curr) + dir;
        idx = Math.max(0, Math.min(idx, sections.length - 1));
        sections[idx].scrollIntoView({ behavior: "smooth" });
        setTimeout(() => ticking = false, 1000);
      }
      e.preventDefault();
    }, { passive:false });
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

    /* ---------- Login modal ---------- */
const loginModal   = document.getElementById("loginModal"),
      openLoginBtn = document.getElementById("openLogin"),
      closeLoginBtn= document.getElementById("closeModal");

const pwdInput    = document.getElementById("loginPwd"),
      showPwdChk  = document.getElementById("showPwd");

function showLogin() {
  loginModal.style.display = "flex";
  document.body.style.overflow = "hidden";
}
function hideLogin() {
  loginModal.style.display = "none";
  document.body.style.overflow = "";
}

if (openLoginBtn) {
  openLoginBtn.onclick = e => { e.preventDefault(); showLogin(); };
}
closeLoginBtn.onclick = hideLogin;
loginModal.onclick = e => { if (e.target === loginModal) hideLogin(); };

/* ✅ Show/hide password (design stays the same) */
showPwdChk.onchange = () => {
  pwdInput.type = showPwdChk.checked ? "text" : "password";
};
    /* ---------- Cart sidebar & gating logic ---------- */
    document.addEventListener("DOMContentLoaded", () => {
      const cartSidebar = document.getElementById("cartSidebar"),
            cartOverlay = document.getElementById("cartOverlay"),
            closeCartBtn= document.getElementById("closeCart"),
            openCartBtn = document.getElementById("openCartBtn"),
            pageContent = document.getElementById("pageContent");
      function openCart(){ cartSidebar.classList.add("open"); cartOverlay.classList.add("active"); pageContent.classList.add("blur"); }
      function closeCart(){ cartSidebar.classList.remove("open"); cartOverlay.classList.remove("active"); pageContent.classList.remove("blur"); }
      openCartBtn.onclick = e => { e.preventDefault(); showLogin(); };
      closeCartBtn.onclick= e => { e.preventDefault(); closeCart(); };
      cartOverlay.onclick = e => { if(!cartSidebar.contains(e.target)) closeCart(); };
      document.onkeydown  = e => { if(e.key==="Escape" && cartSidebar.classList.contains("open")) closeCart(); };

      // Gate bottom-nav & look-links behind login
      document.querySelectorAll(".bottom-nav .bn-btn, .look-link").forEach(el=>{
        el.addEventListener("click", e => { e.preventDefault(); showLogin(); });
      });
    });
  </script>
</body>
</html>
