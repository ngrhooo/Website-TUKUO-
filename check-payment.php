<?php
require_once "config.php";
ensure_session();
if (!isset($_SESSION["user_id"])) { header("Location: login.php"); exit; }

$id = (int)($_GET["id"] ?? $_POST["order_id"] ?? 0);
$stmt = db()->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->execute([$id, $_SESSION["user_id"]]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); exit("Pesanan tidak ditemukan."); }

if (empty($order["midtrans_order_id"]) && empty($order["snap_token"])) {
    header("Location: payment.php?id=" . $id);
    exit;
}

if (midtrans_is_configured()) {
    try {
        $status = midtrans_fetch_status($order);
        midtrans_sync_order($order, $status);
    } catch (Throwable $exception) {
        $_SESSION["payment_notice"] = "Status pembayaran belum dapat diperbarui: " . $exception->getMessage();
    }
}

header("Location: receipt.php?id=" . $id);
exit;
