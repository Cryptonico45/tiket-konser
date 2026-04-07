<?php
// login.php
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$show_blocked_modal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'blocked') {
            $show_blocked_modal = true;
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        }
    } else { $error = 'Email atau password salah!'; }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Masuk | TiketHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-wrapper { height: 100vh; background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%); display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .auth-card { width: 100%; max-width: 450px; background: rgba(255,255,255,0.95); backdrop-filter: blur(20px); border-radius: 40px; padding: 50px; box-shadow: 0 40px 60px -15px rgba(0,0,0,0.3); z-index: 2; position: relative; }
        .auth-bg-blob { position: absolute; border-radius: 50%; filter: blur(80px); z-index: 1; opacity: 0.5; }
    </style>
</head>
<body class="auth-wrapper">

<div class="auth-bg-blob bg-primary" style="width: 400px; height: 400px; top: -100px; left: -100px;"></div>
<div class="auth-bg-blob bg-indigo-light" style="width: 300px; height: 300px; bottom: -50px; right: -50px;"></div>

<div class="auth-card">
    <div class="text-center mb-5">
        <div class="bg-primary d-inline-block p-2 rounded-4 text-white mb-3 shadow-lg"><i class="bi bi-music-note-beamed fs-2"></i></div>
        <h2 class="fw-800 text-slate-800">TiketHub</h2>
        <p class="text-muted small">Silakan masuk ke akun Anda.</p>
    </div>

    <?php if ($error): ?> <div class="alert alert-danger border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"> <i class="bi bi-exclamation-circle-fill me-1"></i> <?php echo $error; ?> </div> <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-bold text-slate-500 small">Email</label>
            <input type="email" name="email" class="form-control rounded-4 py-3 border-light bg-light px-4" placeholder="nama@email.com" required>
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold text-slate-500 small">Password</label>
            <input type="password" name="password" class="form-control rounded-4 py-3 border-light bg-light px-4" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
        </div>
        <button type="submit" class="btn btn-premium btn-premium-primary w-100 py-3 mb-4">Masuk</button>
        <p class="text-center text-muted small mb-0">Belum punya akun? <a href="register.php" class="fw-800 text-primary text-decoration-none">Daftar</a></p>
    </form>
</div>

<!-- Blocked Modal -->
<div class="modal fade" id="blockedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-body p-5 text-center">
                <div class="stat-icon-wrapper bg-rose-light mx-auto mb-4" style="width: 90px; height: 90px; border-radius: 50%;">
                    <i class="bi bi-shield-lock-fill display-4 text-danger"></i>
                </div>
                <h3 class="fw-800 mb-3 text-slate-800">Akun Dinonaktifkan</h3>
                <p class="text-muted px-3 mb-5">Mohon maaf, akses akun Anda telah ditangguhkan sementara oleh administrator. Jika Anda merasa ini adalah kesalahan, silakan hubungi tim dukungan kami di <b>support@tikethub.id</b> atau kunjungi pusat bantuan.</p>
                <div class="d-flex flex-column gap-3">
                    <button type="button" class="btn btn-premium btn-premium-primary py-3" data-bs-dismiss="modal">Saya Mengerti</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($show_blocked_modal): ?>
<script>
    const blockedModal = new bootstrap.Modal(document.getElementById('blockedModal'));
    blockedModal.show();
</script>
<?php endif; ?>

</body>
</html>
