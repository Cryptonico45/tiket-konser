<?php
// register.php
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) { redirect('index.php'); }

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name']; $email = $_POST['email']; $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) { $error = 'Email sudah terdaftar!'; }
    else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
        if ($stmt->execute([$name, $email, $hashed])) { $success = 'Akun berhasil dibuat! Silakan masuk.'; }
        else { $error = 'Gagal mendaftar.'; }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Akun | TiketKonser</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-wrapper { height: 100vh; background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); display: flex; align-items: center; justify-content: center; }
        .auth-card { width: 100%; max-width: 450px; background: rgba(255,255,255,0.95); backdrop-filter: blur(20px); border-radius: 40px; padding: 50px; box-shadow: 0 40px 60px -15px rgba(0,0,0,0.3); }
    </style>
</head>
<body class="auth-wrapper">

<div class="auth-card">
    <div class="text-center mb-5">
        <h2 class="fw-800 text-slate-800">Buat Akun Baru</h2>
        <p class="text-muted small">Bergabunglah dengan ribuan pecinta musik lainnya.</p>
    </div>

    <?php if ($error): ?> <div class="alert alert-danger border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"> <i class="bi bi-exclamation-circle-fill me-1"></i> <?php echo $error; ?> </div> <?php endif; ?>
    <?php if ($success): ?> <div class="alert alert-success border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"> <i class="bi bi-check-circle-fill me-1"></i> <?php echo $success; ?> </div> <?php endif; ?>

    <form method="POST">
        <div class="mb-3"><label class="form-label fw-bold text-slate-500 small">Nama Lengkap</label><input type="text" name="name" class="form-control" placeholder="John Doe" required></div>
        <div class="mb-3"><label class="form-label fw-bold text-slate-500 small">Email Adress</label><input type="email" name="email" class="form-control" placeholder="nama@email.com" required></div>
        <div class="mb-4"><label class="form-label fw-bold text-slate-500 small">Password</label><input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required></div>
        <button type="submit" class="btn btn-premium btn-premium-primary w-100 py-3 mb-4">Daftar Akun</button>
        <p class="text-center text-muted small mb-0">Sudah punya akun? <a href="login.php" class="fw-800 text-primary text-decoration-none">Masuk</a></p>
    </form>
</div>

</body>
</html>
