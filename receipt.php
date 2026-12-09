<?php
require_once "config.php";
ensure_session();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$id = (int)($_GET["id"] ?? 0);
$orderStmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
$orderStmt->execute([$id, $_SESSION["user_id"]]);
$order = $orderStmt->fetch();
if (!$order) {
    http_response_code(404);
    exit("Struk tidak ditemukan.");
}

$itemsStmt = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$notice = (string)($_SESSION["payment_notice"] ?? "");
unset($_SESSION["payment_notice"]);

$status = (string)$order["status"];
$paid = $status === "Dibayar";
$pending = $status === "Menunggu pembayaran";
$failed = in_array($status, ["Pembayaran gagal", "Pembayaran ditolak", "Kedaluwarsa", "Dibatalkan"], true);
$paymentType = trim((string)($order["payment_type"] ?? ""));

$wa = "62882005764682";
$message = "Halo Admin TUKUO!, saya ingin konfirmasi pesanan " . $order["order_code"]
    . ". Nama: " . $order["recipient_name"]
    . ". Total: Rp" . number_format((float)$order["total"], 0, ",", ".")
    . ". Status: " . $status . ".";
$waUrl = "https://wa.me/" . $wa . "?text=" . rawurlencode($message);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Struk Pesanan — TUKUO!</title>
  <link rel="stylesheet" href="style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="shop-flow-page">
  <header class="flow-header">
    <a class="flow-brand" href="index.php">TUKUO!<small>EST. 2026</small></a>
    <a class="flow-back" href="index.php">Kembali ke toko</a>
  </header>

  <main class="flow-main">
    <section class="flow-card order-success">
      <div class="success-mark"><?= $paid ? "✓" : ($failed ? "!" : "…") ?></div>
      <h1 class="flow-title"><?= $paid ? "Pembayaran Berhasil!" : ($failed ? "Pembayaran Belum Berhasil" : "Pesanan Berhasil Dibuat!") ?></h1>
      <p class="flow-lead"><?= $paid ? "Terima kasih, pembayaran pesananmu sudah diterima." : "Terima kasih sudah berbelanja di TUKUO!." ?></p>
      <p class="receipt-code"><?= e($order["order_code"]) ?></p>

      <?php if ($notice): ?><div class="flow-alert"><?= e($notice) ?></div><?php endif; ?>

      <div class="receipt-status">
        <?php if ($paid): ?>
          <strong>Pembayaran berhasil diterima.</strong><br>
          Admin akan memproses pesanan dan pengiriman melalui WhatsApp.
        <?php elseif ($pending): ?>
          <strong>Pesanan menunggu pembayaran.</strong><br>
          Selesaikan pembayaran melalui Midtrans agar pesanan dapat diproses.
          <div class="receipt-actions">
            <a class="flow-button" href="payment.php?id=<?= $id ?>">Lanjutkan Pembayaran</a>
            <a class="flow-button flow-button--outline" href="check-payment.php?id=<?= $id ?>">Cek Status Pembayaran</a>
          </div>
        <?php elseif ($status === "Menunggu konfirmasi admin"): ?>
          <strong>Pembayaran sedang diverifikasi.</strong><br>
          Status akan diperbarui otomatis setelah pembayaran dikonfirmasi.
          <div class="receipt-actions">
            <a class="flow-button" href="check-payment.php?id=<?= $id ?>">Cek Status Pembayaran</a>
          </div>
        <?php elseif ($failed): ?>
          <strong>Pembayaran tidak berhasil.</strong><br>
          Status: <?= e($status) ?>. Stok barang sudah dikembalikan. Silakan buat pesanan baru untuk mencoba lagi.
          <div class="receipt-actions">
            <a class="flow-button" href="index.php">Kembali ke Toko</a>
          </div>
        <?php else: ?>
          <strong>Status pesanan saat ini: <?= e($status) ?>.</strong><br>
          Admin akan mengonfirmasi pesanan dan pengiriman melalui WhatsApp.
        <?php endif; ?>
      </div>

      <div class="receipt-detail">
        <h2>Detail Struk</h2>
        <p>
          <strong>Nama:</strong> <?= e($order["recipient_name"]) ?><br>
          <strong>Nomor HP:</strong> <?= e($order["phone"]) ?><br>
          <strong>Alamat:</strong> <?= e($order["full_address"]) ?>, <?= e($order["district"]) ?>, <?= e($order["city"]) ?>, <?= e($order["province"]) ?> <?= e($order["postal_code"]) ?><br>
          <strong>Metode pembayaran:</strong> Midtrans<?= $paymentType !== "" ? " (" . e(strtoupper($paymentType)) . ")" : "" ?><br>
          <strong>Status pembayaran:</strong> <?= e($status) ?>
        </p>
        <?php foreach ($items as $item): ?>
          <div class="flow-total">
            <span><?= e($item["product_name"]) ?> × <?= (int)$item["quantity"] ?></span>
            <strong>Rp<?= number_format((float)$item["line_total"], 0, ",", ".") ?></strong>
          </div>
        <?php endforeach; ?>
        <div class="flow-total grand">
          <span>Total barang</span>
          <strong>Rp<?= number_format((float)$order["total"], 0, ",", ".") ?></strong>
        </div>
      </div>

      <p>Konfirmasi pesanan atau tanyakan status pengiriman kepada admin:</p>
      <p><strong>WhatsApp: 0882005764682</strong></p>
      <a class="whatsapp-button" href="<?= e($waUrl) ?>" target="_blank" rel="noopener">Konfirmasi melalui WhatsApp</a>
      <a class="auth-back" href="index.php">← Kembali ke TUKUO!</a>
    </section>
  </main>

  <script>localStorage.removeItem("tukuo_cart");</script>
</body>
</html>
