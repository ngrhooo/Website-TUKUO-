<?php
// Kompatibilitas tautan lama: konfirmasi manual diganti pengecekan status Midtrans.
require_once "config.php";
ensure_session();
if (!isset($_SESSION["user_id"])) { header("Location: login.php"); exit; }

$id = (int)($_POST["order_id"] ?? $_GET["id"] ?? 0);
header("Location: check-payment.php?id=" . $id);
exit;
