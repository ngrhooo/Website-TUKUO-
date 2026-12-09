<?php
require_once "config.php";
ensure_session();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_is_valid()) {
    http_response_code(400);
    exit("Permintaan tidak valid.");
}
if (!midtrans_is_configured()) {
    http_response_code(503);
    exit("Pembayaran Midtrans belum dikonfigurasi. Hubungi admin toko.");
}

$recipient = trim($_POST["recipient_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$province = trim($_POST["province"] ?? "");
$city = trim($_POST["city"] ?? "");
$district = trim($_POST["district"] ?? "");
$postal = trim($_POST["postal_code"] ?? "");
$address = trim($_POST["full_address"] ?? "");
$cart = json_decode($_POST["cart_json"] ?? "", true);

// Form saat ini hanya mengirim "Midtrans". Nilai "QRIS" tetap diterima
// agar tautan/pesanan lama tidak rusak, lalu tetap diproses lewat Midtrans.
$requestedMethod = (string)($_POST["payment_method"] ?? "Midtrans");
if (!in_array($requestedMethod, ["Midtrans", "QRIS"], true)) {
    http_response_code(400);
    exit("Metode pembayaran ini belum tersedia.");
}
$method = "Midtrans";

if (
    !$recipient || !$phone || !$province || !$city || !$district || !$postal || !$address
    || !is_array($cart) || !count($cart)
) {
    http_response_code(422);
    exit("Lengkapi data penerima dan keranjang pesanan.");
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $items = [];
    $subtotal = 0;

    $productStmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ? FOR UPDATE");
    foreach ($cart as $line) {
        $id = (int)($line["id"] ?? 0);
        $quantity = (int)($line["quantity"] ?? 0);
        if ($quantity < 1 || $quantity > 99) {
            throw new RuntimeException("Jumlah barang tidak valid.");
        }

        $productStmt->execute([$id]);
        $product = $productStmt->fetch();
        if (!$product || (int)$product["stock"] < $quantity) {
            throw new RuntimeException("Produk tidak tersedia atau stok tidak mencukupi.");
        }

        $price = (int)$product["price"];
        $lineTotal = $price * $quantity;
        $subtotal += $lineTotal;
        $items[] = [
            "id" => $id,
            "name" => $product["name"],
            "price" => $price,
            "quantity" => $quantity,
            "total" => $lineTotal,
        ];
    }

    $orderCode = "TKO-" . date("ymd") . "-" . strtoupper(bin2hex(random_bytes(3)));
    $orderStmt = $pdo->prepare(
        "INSERT INTO orders (user_id, order_code, recipient_name, phone, province, city, district, postal_code, full_address, payment_method, subtotal, total, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $orderStmt->execute([
        $_SESSION["user_id"],
        $orderCode,
        $recipient,
        $phone,
        $province,
        $city,
        $district,
        $postal,
        $address,
        $method,
        $subtotal,
        $subtotal,
        "Menunggu pembayaran",
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        "INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
    foreach ($items as $item) {
        $itemStmt->execute([
            $orderId,
            $item["id"],
            $item["name"],
            $item["price"],
            $item["quantity"],
            $item["total"],
        ]);
        $stockStmt->execute([$item["quantity"], $item["id"], $item["quantity"]]);
        if ($stockStmt->rowCount() !== 1) {
            throw new RuntimeException("Stok berubah. Silakan coba kembali.");
        }
    }

    $pdo->commit();
    header("Location: payment.php?id=" . $orderId);
    exit;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code($exception instanceof RuntimeException ? 422 : 500);
    exit($exception instanceof RuntimeException
        ? $exception->getMessage()
        : "Pesanan belum dapat disimpan. Periksa koneksi database.");
}
