<?php
// register.php
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) { redirect('dashboard.php'); }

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join the Pulse | The Sonic Pulse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: radial-gradient(circle at bottom left, #1e1b4b 0%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 0;
        }
        .auth-card {
            width: 100%;
            max-width: 500px;
            padding: 60px;
            position: relative;
            z-index: 2;
        }
        .auth-bg-glow {
            position: fixed;
            width: 600px;
            height: 600px;
            background: var(--secondary);
            filter: blur(150px);
            opacity: 0.1;
            border-radius: 50%;
            z-index: 1;
            bottom: -200px;
            right: -200px;
        }
        .form-control-sonic {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            color: white;
            padding: 12px 20px;
            transition: var(--transition);
        }
        .form-control-sonic:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(6, 182, 212, 0.2);
            color: white;
        }
        .form-label-sonic {
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
    </style>
</head>
<body>

<div class="auth-bg-glow"></div>

<div class="glass-card auth-card">
    <div class="text-center mb-5">
        <h2 class="fw-800 ls-tight text-white mb-2">Create Account</h2>
        <p class="text-muted small fw-600">Sync with the rhythm of the city.</p>
    </div>

    <?php if ($error): ?> 
        <div class="alert bg-danger bg-opacity-10 text-danger border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"> 
            <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?> 
        </div> 
    <?php endif; ?>
    
    <?php if ($success): ?> 
        <div class="alert bg-success bg-opacity-10 text-success border-0 rounded-4 px-4 py-3 mb-4 small fw-bold text-center"> 
            <i class="bi bi-check-circle-fill d-block fs-3 mb-2"></i>
            <div><?php echo $success; ?></div>
            <a href="login.php" class="btn btn-sm btn-sonic btn-sonic-cyan mt-3">Sign In Now</a>
        </div> 
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label-sonic">Full Identity</label>
            <input type="text" name="name" class="form-control form-control-sonic" placeholder="Electronic Soul" required>
        </div>
        <div class="mb-3">
            <label class="form-label-sonic">Email Address</label>
            <input type="email" name="email" class="form-control form-control-sonic" placeholder="pulse@sonic.id" required>
        </div>
        <div class="mb-4">
            <label class="form-label-sonic">Secure Password</label>
            <input type="password" name="password" class="form-control form-control-sonic" placeholder="Min. 8 characters" required>
        </div>
        
        <button type="submit" class="btn btn-sonic btn-sonic-primary w-100 mb-4 py-3 fs-6">Initialize Account</button>
        
        <p class="text-center text-muted small mb-0 fw-600">
            Already in the loop? <a href="login.php" class="text-primary fw-800 text-decoration-none">Sign In</a>
        </p>
    </form>
    <?php endif; ?>
</div>

</body>
</html>

