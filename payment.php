<?php
require_once "config.php";
ensure_session();
if (!isset($_SESSION["user_id"])) { header("Location: login.php"); exit; }

$id = (int)($_GET["id"] ?? 0);
$stmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->execute([$id, $_SESSION["user_id"]]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); exit("Pesanan tidak ditemukan."); }
if ($order["status"] !== "Menunggu pembayaran") { header("Location: receipt.php?id=" . $id); exit; }

$itemsStmt = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$error = "";
$snapToken = (string)($order["snap_token"] ?? "");
$orderAge = strtotime((string)($order["created_at"] ?? "now"));
$needsNewTransaction = $snapToken === "" || $orderAge < time() - 86400 || isset($_GET["refresh"]);

if (!midtrans_is_configured()) {
    $error = "Midtrans belum dikonfigurasi. Isi MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY di config.local.php.";
} elseif ($needsNewTransaction) {
    try {
        // order_id Midtrans harus unik; akhiran acak memungkinkan percobaan ulang.
        $midtransOrderId = $order["order_code"] . "-" . strtoupper(bin2hex(random_bytes(4)));
        $orderForMidtrans = $order;
        $orderForMidtrans["midtrans_order_id"] = $midtransOrderId;

        $snap = midtrans_create_snap_transaction($orderForMidtrans, $items, (string)($_SESSION["user_email"] ?? ""));
        $snapToken = (string)($snap["token"] ?? "");
        $paymentUrl = (string)($snap["redirect_url"] ?? "");
        if ($snapToken === "") throw new RuntimeException("Token pembayaran Midtrans tidak diterima.");

        $update = db()->prepare("UPDATE orders SET midtrans_order_id = ?, snap_token = ?, payment_url = ?, midtrans_status = 'pending' WHERE id = ?");
        $update->execute([$midtransOrderId, $snapToken, $paymentUrl, $id]);

        $order["midtrans_order_id"] = $midtransOrderId;
        $order["snap_token"] = $snapToken;
        $order["payment_url"] = $paymentUrl;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$paymentUrl = (string)($order["payment_url"] ?? "");
$money = fn(float $value): string => "Rp" . number_format($value, 0, ",", ".");
?>
<!doctype html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pembayaran — TUKUO!</title><link rel="stylesheet" href="style.css?v=<?= ASSET_VERSION ?>">
</head>
<body class="shop-flow-page">
<header class="flow-header"><a class="flow-brand" href="index.php">TUKUO!<small>EST. 2026</small></a><a class="flow-back" href="index.php">← Kembali ke toko</a></header>
<main class="flow-main">
<h1 class="flow-title">Pembayaran</h1>
<p class="flow-lead">Selesaikan pembayaran pesanan <strong><?= e($order["order_code"]) ?></strong> melalui Midtrans.</p>
<?php if ($error): ?>
  <section class="flow-card">
    <h2>Pembayaran belum dapat diproses</h2>
    <div id="pay-error" class="flow-alert"><?= e($error) ?></div>
    <p class="flow-small">Periksa konfigurasi Midtrans, lalu coba lagi. Pesanan tetap tersimpan dan stok sudah dicadangkan.</p>
    <a class="flow-button" href="payment.php?id=<?= $id ?>&refresh=1">Coba Lagi</a>
    <a class="auth-back" href="receipt.php?id=<?= $id ?>">Lihat detail pesanan</a>
  </section>
<?php else: ?>
  <div class="flow-grid">
    <section class="flow-card">
      <h2>Metode Pembayaran</h2>
      <p class="flow-small">Pilih QRIS, transfer bank, GoPay, ShopeePay, atau metode lain di halaman Midtrans. Pembayaran diverifikasi otomatis.</p>
      <div id="pay-error" class="flow-alert" hidden></div>
      <button class="flow-button" id="pay-button" type="button">Bayar Sekarang — <?= e($money((float)$order["total"])) ?></button>
      <?php if ($paymentUrl !== ""): ?>
        <p class="flow-small">Jika tombol tidak muncul, <a href="<?= e($paymentUrl) ?>" target="_blank" rel="noopener">buka halaman pembayaran Midtrans</a>.</p>
      <?php endif; ?>
      <p class="flow-small">Setelah membayar, kamu akan diarahkan ke halaman status pesanan. Status pembayaran juga diperbarui otomatis oleh notifikasi Midtrans.</p>
      <a class="auth-back" href="check-payment.php?id=<?= $id ?>">Saya sudah membayar / cek status</a>
    </section>
    <aside class="flow-card">
      <h2>Ringkasan Pesanan</h2>
      <?php foreach ($items as $item): ?>
        <div class="flow-total"><span><?= e($item["product_name"]) ?> × <?= (int)$item["quantity"] ?></span><strong><?= e($money((float)$item["line_total"])) ?></strong></div>
      <?php endforeach; ?>
      <div class="flow-total grand"><span>Total</span><strong><?= e($money((float)$order["total"])) ?></strong></div>
      <p class="flow-small">Nama penerima: <?= e($order["recipient_name"]) ?><br>Alamat: <?= e($order["full_address"]) ?>, <?= e($order["district"]) ?>, <?= e($order["city"]) ?>, <?= e($order["province"]) ?> <?= e($order["postal_code"]) ?></p>
    </aside>
  </div>
  <script src="<?= e(midtrans_snap_js_url()) ?>" data-client-key="<?= e(MIDTRANS_CLIENT_KEY) ?>"></script>
  <script>
    (function () {
      const button = document.getElementById("pay-button");
      const errorBox = document.getElementById("pay-error");
      if (!button) return;
      button.addEventListener("click", function () {
        if (typeof window.snap === "undefined") {
          errorBox.hidden = false;
          errorBox.textContent = "Komponen pembayaran Midtrans gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.";
          return;
        }
        button.disabled = true;
        window.snap.pay(<?= json_encode($snapToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>, {
          onSuccess: function () { window.location.href = "check-payment.php?id=<?= $id ?>"; },
          onPending: function () { window.location.href = "check-payment.php?id=<?= $id ?>"; },
          onError: function () {
            button.disabled = false;
            errorBox.hidden = false;
            errorBox.textContent = "Pembayaran gagal diproses. Silakan coba lagi.";
          },
          onClose: function () {
            button.disabled = false;
            errorBox.hidden = false;
            errorBox.textContent = "Jendela pembayaran ditutup. Klik Bayar Sekarang untuk melanjutkan.";
          }
        });
      });
    })();
  </script>
<?php endif; ?>
</main>
</body></html>
