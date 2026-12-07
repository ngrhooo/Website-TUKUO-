<?php
require_once "config.php";
ensure_session();
$isLoggedIn = isset($_SESSION["user_id"]);
$userName = $_SESSION["user_name"] ?? "";
$products = db()->query("SELECT id,name,category,size,condition_label AS `condition`,description,price,stock,image FROM products WHERE stock > 0 ORDER BY id")->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="TUKUO! — pilihan pakaian dan sepatu second berkualitas.">
  <title>TUKUO! — Secondhand, First Choice.</title>
  <link rel="stylesheet" href="style.css?v=20261201k">
  <script>window.TUKUO_PRODUCTS = <?= json_encode($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
  <script src="script.js?v=20261201e" defer></script>
</head>
<body data-logged-in="<?= $isLoggedIn ? "1" : "0" ?>">
  <header class="site-header floating-nav">
    <a class="logo" href="#home" aria-label="TUKUO beranda">TUKUO<span>!</span></a>
    <nav class="main-nav" aria-label="Navigasi utama">
      <a href="#home">Beranda</a>
      <a href="#koleksi">Koleksi</a>
      <a href="#about-dialog" id="about-open" aria-haspopup="dialog" aria-controls="about-dialog">Tentang</a>
      <a href="#testimoni-dialog" id="testimoni-open" aria-haspopup="dialog" aria-controls="testimoni-dialog">Testimoni</a>
      <?php if (is_admin()): ?><a href="admin.php">Admin</a><?php endif; ?>
    </nav>
    <div class="account-area">
      <?php if ($isLoggedIn): ?>
        <span class="welcome-user">Hai, <?= htmlspecialchars($userName, ENT_QUOTES, "UTF-8") ?></span>
        <form action="logout.php" method="post" class="logout-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
          <button class="account-link" type="submit">Keluar</button>
        </form>
      <?php else: ?>
        <a class="account-link" href="login.php">Masuk</a>
        <a class="account-link account-link-primary" href="register.php">Daftar</a>
      <?php endif; ?>
    </div>
    <button class="cart-trigger" id="cart-toggle" type="button" aria-controls="cart-panel" aria-expanded="false">
      Keranjang <span class="cart-count" id="cart-count">0</span>
    </button>
  </header>

  <main>
    <section class="hero" id="home">
      <div class="hero-copy">
        <p class="eyebrow">PRE-LOVED GOODS · SELECTED WITH CARE</p>
        <h1>Gaya keren.<br><span>Harga lebih bersahabat.</span></h1>
        <p class="hero-description">Temukan pakaian dan sepatu second pilihan yang siap menemani gaya sehari-harimu.</p>
      </div>
      <div class="hero-art" role="img" aria-label="Pilihan pakaian secondhand bernuansa monokrom">
        <div class="hero-stamp">GOOD<br>FINDS<br>ONLY.</div>
        <span class="hero-index">EST. 2026 — TUKUO!</span>
      </div>
      <div class="hero-bottom"><span>QUALITY FINDS</span><span>LESS WASTE, MORE STYLE</span><span>001 — 006</span></div>
    </section>

    <section class="collection section-wrap" id="koleksi">
      <div class="section-heading">
        <div>
          <p class="eyebrow">THE CURRENT DROP</p>
          <h2>Temukan favoritmu<span>.</span></h2>
        </div>
        <p class="section-note">Barang pilihan, harga yang masuk akal.</p>
      </div>

      <div class="shop-tools">
        <div class="filters" role="group" aria-label="Filter kategori">
          <button class="filter-button is-active" type="button" data-category="Semua">Semua</button>
          <button class="filter-button" type="button" data-category="Pakaian">Pakaian</button>
          <button class="filter-button" type="button" data-category="Sepatu">Sepatu</button>
        </div>
        <label class="search-box">
          <span class="sr-only">Cari produk</span>
          <input id="search-input" type="search" placeholder="Cari barang..." autocomplete="off">
          <span aria-hidden="true">⌕</span>
        </label>
      </div>

      <div class="product-grid" id="product-grid" aria-live="polite"></div>
      <p class="empty-state" id="empty-state" hidden>Produk tidak ditemukan. Coba kata kunci lain.</p>
    </section>

    <dialog class="about-dialog" id="about-dialog" aria-labelledby="about-title">
      <img class="about-photo" src="https://i.pinimg.com/736x/e0/3c/c6/e03cc6c5b098c75f4146af21070e4e0c.jpg" alt="" aria-hidden="true">
      <button class="detail-close about-close" id="about-close" type="button" aria-label="Tutup tentang">×</button>
      <p class="eyebrow">WHY TUKUO!</p>
      <h2 id="about-title">Good style deserves<br>a second life<span>.</span></h2>
      <p class="about-copy">Kami percaya barang bagus masih punya banyak cerita. TUKUO! mengkurasi pakaian dan sepatu second agar kamu bisa tampil percaya diri sekaligus berbelanja lebih bijak.</p>
      <div class="about-contact">
        <a href="https://www.instagram.com/srma.casual/?hl=en" target="_blank" rel="noopener noreferrer">Instagram · @srma.casual</a>
        <a href="https://wa.me/62895375030803" target="_blank" rel="noopener noreferrer">WhatsApp · 0895375030803</a>
      </div>
    </dialog>

    <dialog class="about-dialog testimoni-dialog" id="testimoni-dialog" aria-labelledby="testimoni-title">
      <button class="detail-close about-close" id="testimoni-close" type="button" aria-label="Tutup testimoni">×</button>
      <p class="eyebrow">WHAT THEY SAY</p>
      <h2 id="testimoni-title">Cerita dari<br>pelanggan kami<span>.</span></h2>
      <div class="testimoni-gallery">
        <figure class="testimoni-item">
          <img src="aset_foto/479180311_17848916571406269_2595490806734041131_n..jpg" alt="Pelanggan TUKUO memegang sepatu pesanannya" loading="lazy">
        </figure>
        <figure class="testimoni-item">
          <img src="aset_foto/476514059_17847660777406269_2868043439412050239_n..webp" alt="Tangkapan layar testimoni pelanggan TUKUO" loading="lazy">
        </figure>
      </div>
    </dialog>
  </main>

  <footer class="site-footer">
    <a class="logo logo-footer" href="#home">TUKUO<span>!</span></a>
    <p>SECONDHAND, FIRST CHOICE.</p>
    <p>© 2026 TUKUO! — Made for good finds.</p>
  </footer>

  <dialog class="product-dialog" id="product-dialog" aria-labelledby="detail-name">
    <button class="detail-close" id="detail-close" type="button" aria-label="Tutup detail">×</button>
    <div class="detail-layout">
      <div class="detail-image-wrap"><img id="detail-image" src="" alt=""></div>
      <div class="detail-copy">
        <p class="eyebrow" id="detail-category"></p>
        <h2 id="detail-name"></h2>
        <p class="detail-price" id="detail-price"></p>
        <p class="detail-description" id="detail-description"></p>
        <dl class="detail-specs">
          <div><dt>Ukuran</dt><dd id="detail-size"></dd></div>
          <div><dt>Kondisi</dt><dd id="detail-condition"></dd></div>
          <div><dt>Kategori</dt><dd id="detail-type"></dd></div>
        </dl>
        <button class="button button-dark detail-add" id="detail-add" type="button">Tambah ke keranjang <span aria-hidden="true">→</span></button>
      </div>
    </div>
  </dialog>

  <div class="drawer-backdrop" id="drawer-backdrop" hidden></div>
  <aside class="cart-panel" id="cart-panel" aria-label="Keranjang belanja" aria-hidden="true" inert>
    <div class="cart-header">
      <div><p class="eyebrow">YOUR SELECTED ITEMS</p><h2>Keranjang<span>.</span></h2></div>
      <button class="close-cart" id="cart-close" type="button" aria-label="Tutup keranjang">×</button>
    </div>
    <div class="cart-items" id="cart-items"></div>
    <div class="cart-footer">
      <div class="subtotal-row"><span>Subtotal</span><strong id="cart-subtotal">Rp0</strong></div>
      <button class="button button-dark checkout-button" id="checkout-button" type="button">Lanjutkan <span aria-hidden="true">→</span></button>
      <p class="cart-caption">Lanjutkan untuk mengisi alamat dan memilih metode pembayaran.</p>
    </div>
  </aside>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
