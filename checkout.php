<?php
require_once "config.php";
ensure_session();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
$name = $_SESSION["user_name"] ?? "";
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout — TUKUO!</title>
  <link rel="stylesheet" href="style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="shop-flow-page">
  <header class="flow-header">
    <a class="flow-brand" href="index.php">TUKUO!<small>EST. 2026</small></a>
    <a class="flow-back" href="index.php">← Kembali ke toko</a>
  </header>

  <main class="flow-main">
    <h1 class="flow-title">Checkout</h1>
    <p class="flow-lead">Lengkapi alamat pengiriman, lalu bayar dengan aman melalui Midtrans.</p>
    <div id="checkout-alert" class="flow-alert" hidden></div>

    <form id="checkout-form" action="create-order.php" method="post">
      <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
      <input type="hidden" name="cart_json" id="cart-json">

      <div class="flow-grid">
        <section class="flow-card">
          <h2>Informasi Penerima</h2>
          <div class="flow-fields">
            <div class="flow-field">
              <label for="recipient">Nama lengkap penerima</label>
              <input id="recipient" name="recipient_name" maxlength="120" required value="<?= e($name) ?>">
            </div>
            <div class="flow-field">
              <label for="phone">Nomor HP penerima</label>
              <input id="phone" name="phone" type="tel" maxlength="25" required placeholder="08xxxxxxxxxx">
            </div>
            <div class="flow-field">
              <label for="province">Provinsi</label>
              <input id="province" name="province" required maxlength="100">
            </div>
            <div class="flow-field">
              <label for="city">Kota/Kabupaten</label>
              <input id="city" name="city" required maxlength="100">
            </div>
            <div class="flow-field">
              <label for="district">Kecamatan</label>
              <input id="district" name="district" required maxlength="100">
            </div>
            <div class="flow-field">
              <label for="postal">Kode pos</label>
              <input id="postal" name="postal_code" required maxlength="12">
            </div>
            <div class="flow-field full">
              <label for="address">Alamat lengkap (nama jalan, nomor rumah, RT/RW, patokan)</label>
              <textarea id="address" name="full_address" required></textarea>
            </div>
          </div>

          <h2 class="flow-subtitle">Metode Pembayaran</h2>
          <div class="payment-options">
            <label class="payment-choice">
              <input type="radio" name="payment_method" value="Midtrans" checked>
              <span>
                <strong>Midtrans</strong>
                <span>QRIS, transfer bank, GoPay, ShopeePay, dan metode lain sesuai ketersediaan</span>
              </span>
            </label>
          </div>
          <p class="flow-small">Pembayaran diproses oleh Midtrans Sandbox. Kamu akan diarahkan ke halaman pembayaran yang aman setelah menekan tombol di bawah.</p>
          <button class="flow-button" id="checkout-submit" type="submit">Lanjutkan ke Pembayaran →</button>
        </section>

        <aside class="flow-card">
          <h2>Detail Barang</h2>
          <div id="checkout-items" class="flow-items"></div>
          <div class="flow-total"><span>Subtotal barang</span><strong id="checkout-subtotal">Rp0</strong></div>
          <div class="flow-total"><span>Ongkos kirim</span><strong>Dikonfirmasi admin</strong></div>
          <div class="flow-total grand"><span>Total barang</span><strong id="checkout-total">Rp0</strong></div>
          <p class="flow-small">Ongkos kirim akan dikonfirmasi oleh admin melalui WhatsApp. Total di atas merupakan subtotal barang.</p>
        </aside>
      </div>
    </form>
  </main>

  <script>
    const escapeHTML = (value) => String(value).replace(/[&<>"']/g, (char) => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;"
    }[char]));
    const money = (value) => new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      maximumFractionDigits: 0
    }).format(value);

    let items = [];
    try {
      items = JSON.parse(localStorage.getItem("tukuo_cart") || "[]");
    } catch (error) {
      items = [];
    }

    const alertBox = document.getElementById("checkout-alert");
    const submitButton = document.getElementById("checkout-submit");

    if (!Array.isArray(items) || !items.length) {
      alertBox.hidden = false;
      alertBox.textContent = "Keranjang kosong. Silakan pilih barang terlebih dahulu.";
      submitButton.disabled = true;
    } else {
      const total = items.reduce((sum, item) => sum + (Number(item.price) || 0) * (Number(item.quantity) || 0), 0);
      document.getElementById("checkout-items").innerHTML = items.map((item) => `
        <div class="flow-item">
          <img src="${escapeHTML(item.image)}" alt="">
          <div>
            <h3>${escapeHTML(item.name)}</h3>
            <p>${money(Number(item.price))} × ${Number(item.quantity)}</p>
          </div>
          <strong>${money(Number(item.price) * Number(item.quantity))}</strong>
        </div>
      `).join("");
      document.getElementById("checkout-subtotal").textContent = money(total);
      document.getElementById("checkout-total").textContent = money(total);
    }

    document.getElementById("checkout-form").addEventListener("submit", (event) => {
      if (!items.length) {
        event.preventDefault();
        return;
      }
      document.getElementById("cart-json").value = JSON.stringify(
        items.map((item) => ({ id: Number(item.id), quantity: Number(item.quantity) }))
      );
    });
  </script>
</body>
</html>
