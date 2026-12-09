<?php
/**
 * Endpoint notifikasi (webhook) Midtrans.
 * Atur URL ini di Midtrans Dashboard > Settings > Payment Notification URL:
 * https://domain-kamu/midtrans-notification.php
 */
require_once "config.php";

header("Content-Type: application/json; charset=utf-8");

function midtrans_notification_response(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    midtrans_notification_response(405, ["status" => "error", "message" => "Method not allowed."]);
}

if (!midtrans_is_configured()) {
    midtrans_notification_response(503, ["status" => "error", "message" => "Midtrans is not configured."]);
}

$raw = file_get_contents("php://input");
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    midtrans_notification_response(400, ["status" => "error", "message" => "Invalid JSON."]);
}

$orderId = (string)($data["order_id"] ?? "");
$statusCode = (string)($data["status_code"] ?? "");
$grossAmount = (string)($data["gross_amount"] ?? "");
$signature = (string)($data["signature_key"] ?? "");
$transactionStatus = (string)($data["transaction_status"] ?? "");

if ($orderId === "" || $statusCode === "" || $grossAmount === "" || $signature === "") {
    midtrans_notification_response(400, ["status" => "error", "message" => "Incomplete notification."]);
}

$expectedSignature = hash("sha512", $orderId . $statusCode . $grossAmount . MIDTRANS_SERVER_KEY);
if (!hash_equals($expectedSignature, $signature)) {
    midtrans_notification_response(401, ["status" => "error", "message" => "Invalid signature."]);
}

$isStaleTransaction = false;
$stmt = db()->prepare("SELECT * FROM orders WHERE midtrans_order_id = ? LIMIT 1");
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    $stmt = db()->prepare("SELECT * FROM orders WHERE order_code = ? LIMIT 1");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
}
if (!$order) {
    // Transaksi lama yang order_id Midtrans-nya memakai akhiran acak.
    $baseOrderId = preg_replace('/-[0-9A-F]{8}$/', '', $orderId);
    if ($baseOrderId !== $orderId) {
        $stmt = db()->prepare("SELECT * FROM orders WHERE order_code = ? LIMIT 1");
        $stmt->execute([$baseOrderId]);
        $order = $stmt->fetch();
        if ($order) $isStaleTransaction = true;
    }
}
if (!$order) {
    midtrans_notification_response(404, ["status" => "error", "message" => "Order not found."]);
}
if ($isStaleTransaction && in_array($transactionStatus, ["expire", "cancel", "deny", "failure"], true)) {
    midtrans_notification_response(200, ["status" => "ok", "message" => "Stale transaction ignored."]);
}

if ((int)round((float)$grossAmount) !== (int)round((float)$order["total"])) {
    midtrans_notification_response(400, ["status" => "error", "message" => "Amount mismatch."]);
}

try {
    midtrans_sync_order($order, $data);
} catch (Throwable $exception) {
    error_log("Midtrans notification error: " . $exception->getMessage());
    midtrans_notification_response(500, ["status" => "error", "message" => "Failed to update order."]);
}

midtrans_notification_response(200, ["status" => "ok", "transaction_status" => $transactionStatus]);
