<?php
// login.php
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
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
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'dashboard.php');
        }
    } else { $error = 'Email atau password salah!'; }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | The Sonic Pulse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: radial-gradient(circle at top right, #1e1b4b 0%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .auth-card {
            width: 100%;
            max-width: 480px;
            padding: 60px;
            position: relative;
            z-index: 2;
        }
        .auth-bg-glow {
            position: fixed;
            width: 600px;
            height: 600px;
            background: var(--primary);
            filter: blur(150px);
            opacity: 0.15;
            border-radius: 50%;
            z-index: 1;
            top: -200px;
            left: -200px;
        }
        .form-control-sonic {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            color: white;
            padding: 14px 20px;
            transition: var(--transition);
        }
        .form-control-sonic:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-glow);
            color: white;
        }
        .form-label-sonic {
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="auth-bg-glow"></div>

<div class="glass-card auth-card">
    <div class="text-center mb-5">
        <div class="d-inline-flex align-items-center justify-content-center bg-primary rounded-4 mb-4" style="width: 64px; height: 64px; box-shadow: 0 10px 20px var(--primary-glow);">
            <i class="bi bi-music-note-beamed fs-2 text-white"></i>
        </div>
        <h2 class="fw-800 ls-tight text-white mb-2">Welcome Back</h2>
        <p class="text-muted small fw-600">Enter your core to continue the pulse.</p>
    </div>

    <?php if ($error): ?> 
        <div class="alert bg-danger bg-opacity-10 text-danger border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"> 
            <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?> 
        </div> 
    <?php endif; ?>

    <form method="POST">
        <div class="mb-4">
            <label class="form-label-sonic">Email Address</label>
            <input type="email" name="email" class="form-control form-control-sonic" placeholder="name@email.com" required>
        </div>
        <div class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label-sonic mb-0">Password</label>
                <a href="#" class="text-primary small fw-700 text-decoration-none">Forgot Pwd?</a>
            </div>
            <input type="password" name="password" class="form-control form-control-sonic" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
        </div>
        
        <button type="submit" class="btn btn-sonic btn-sonic-primary w-100 mb-4 py-3 fs-6">Sign In Now</button>
        
        <p class="text-center text-muted small mb-0 fw-600">
            Don't have an account? <a href="register.php" class="text-secondary fw-800 text-decoration-none">Create One</a>
        </p>
    </form>
</div>

<!-- Blocked Modal -->
<div class="modal fade" id="blockedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border-glass p-2">
            <div class="modal-body p-5 text-center">
                <div class="stat-icon-wrapper bg-rose-light mx-auto mb-4" style="width: 90px; height: 90px; border-radius: 50%;">
                    <i class="bi bi-shield-lock-fill display-4 text-danger"></i>
                </div>
                <h3 class="fw-800 mb-3 text-white">Account Suspended</h3>
                <p class="text-muted px-3 mb-5">Your access has been temporarily restricted by administrators. Contact <b>pulsar@sonicpulse.id</b> for review.</p>
                <button type="button" class="btn btn-sonic btn-sonic-outline w-100 py-3" data-bs-dismiss="modal">Acknowledged</button>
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

