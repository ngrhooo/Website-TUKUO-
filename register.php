<?php
require_once "config.php";
ensure_session();
if (isset($_SESSION["user_id"])) { header("Location: index.php"); exit; }

$error = "";
$name = "";
$email = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if (!csrf_is_valid()) $error = "Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.";
    elseif ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = "Nama dan email harus diisi dengan benar.";
    elseif (strlen($password) < 8) $error = "Password minimal 8 karakter.";
    elseif ($password !== $confirm) $error = "Konfirmasi password tidak sama.";
    else {
        try {
            $stmt = db()->prepare("INSERT INTO users (name, email, password) VALUES (:name, :email, :password)");
            $stmt->execute([
                ":name" => $name,
                ":email" => $email,
                ":password" => password_hash($password, PASSWORD_DEFAULT),
            ]);
            header("Location: login.php?registered=1");
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === "23000") $error = "Email sudah terdaftar. Silakan login atau gunakan email lain.";
            else $error = "Registrasi gagal. Periksa koneksi database TUKUO.";
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — TUKUO!</title>
  <link rel="stylesheet" href="style.css?v=20261201k">
</head>
<body>
  <main class="auth-screen">
    <a class="auth-brand" href="index.php"><span class="auth-brand-name">TUKUO!</span><span class="auth-brand-est">EST. 2026</span></a>
    <section class="auth-card"><div class="auth-card-inner">
      <h1 class="auth-heading">Create Account</h1>
      <p class="auth-subheading">Register and be part of TUKUO!</p>
      <?php if ($error): ?><p class="auth-message"><?= e($error) ?></p><?php endif; ?>
      <form class="auth-form" action="register.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
        <label class="auth-field"><input type="text" name="name" placeholder="Full Name" maxlength="100" autocomplete="name" required value="<?= e($name) ?>"></label>
        <label class="auth-field"><input type="email" name="email" placeholder="Enter Email" maxlength="190" autocomplete="email" required value="<?= e($email) ?>"></label>
        <label class="auth-field"><input id="register-password" type="password" name="password" placeholder="Password (min. 8 characters)" minlength="8" autocomplete="new-password" required></label>
        <label class="auth-field"><input id="register-confirm" type="password" name="confirm_password" placeholder="Confirm Password" minlength="8" autocomplete="new-password" required></label>
        <button class="button auth-submit" type="submit">Sign Up</button>
      </form>
      <div class="auth-divider"><span>atau</span></div>
      <a class="auth-google" href="google-login.php">
        <svg class="auth-google-icon" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
          <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
          <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
          <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
          <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
        </svg>
        Continue with Google
      </a>
      <p class="auth-switch">Already have an account? <a href="login.php">Login</a></p>
    </div></section>
    <p class="auth-footer">EST. 2026 — TUKUO!</p>
  </main>
  <script src="auth.js"></script>
</body>
</html>
