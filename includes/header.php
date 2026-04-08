<?php
// includes/header.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$isAdminNav = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
$isLoginPage = basename($_SERVER['PHP_SELF']) == 'login.php' || basename($_SERVER['PHP_SELF']) == 'register.php';
$basePath = $isAdminNav ? '../' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' : ''; ?>The Sonic Pulse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>assets/css/style.css">
</head>
<body>

<?php if ($isLoginPage): ?>
    <!-- No Navbar/Sidebar for Auth Pages -->
<?php elseif (isLoggedIn()): ?>
    <?php if ($isAdminNav || (isset($isDashboard) && $isDashboard)): ?>
        <!-- App Sidebar (Shared logic for Admin and User Dashboard) -->
        <aside class="admin-sidebar shadow-sm">
            <div class="sidebar-brand d-flex align-items-center gap-3 mb-5 px-3">
                <div class="stat-icon-wrapper bg-primary text-white shadow-lg"><i class="bi bi-music-note-list"></i></div>
                <span class="fw-800 fs-5 ls-tight text-main">Sonic Pulse</span>
            </div>
            
            <nav class="nav flex-column mb-5 px-2">
                <?php if ($isAdminNav): ?>
                    <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php"><i class="bi bi-grid-3x3-gap-fill"></i> Dashboard</a>
                    <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'concerts.php' ? 'active' : ''; ?>" href="concerts.php"><i class="bi bi-calendar2-event"></i> Event Konser</a>
                    <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'validations.php' ? 'active' : ''; ?>" href="validations.php"><i class="bi bi-shield-check"></i> Validasi</a>
                    <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>" href="bookings.php"><i class="bi bi-journal-text"></i> Riwayat Pesanan</a>
                    <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" href="users.php"><i class="bi bi-people"></i> Manajemen User</a>
                <?php else: ?>
                    <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php"><i class="bi bi-house-door-fill"></i> Beranda</a>
                    <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'history.php' ? 'active' : ''; ?>" href="history.php"><i class="bi bi-ticket-perforated-fill"></i> Tiket Saya</a>
                    <a class="sidebar-link" href="#"><i class="bi bi-person-fill"></i> Profil Saya</a>
                <?php endif; ?>
            </nav>

            <div class="mt-auto px-2">
                <div class="glass-card p-3 mb-3 border-0 bg-indigo-light bg-opacity-50">
                    <p class="small fw-bold mb-2">Butuh Bantuan?</p>
                    <a href="#" class="btn btn-sonic-primary btn-sm w-100 py-2" style="font-size: 0.7rem;">Hubungi CS</a>
                </div>
                <a class="btn btn-outline-danger w-100 rounded-pill fw-bold border-0 text-start d-flex align-items-center gap-3 py-2 px-3 mb-3" href="<?php echo $basePath; ?>logout.php">
                    <i class="bi bi-box-arrow-left"></i> Logout
                </a>
            </div>
        </aside>
        <main class="<?php echo ($isAdminNav || $isDashboard) ? 'admin-main' : 'container-fluid p-0'; ?>">
            <?php if ($isAdminNav || $isDashboard): ?>
            <!-- Modern Header for Dashboard -->
            <div class="header-dashboard d-flex justify-content-between align-items-center mb-5">
                <div>
                    <h5 class="text-muted fw-600 mb-1 small">Halo, <?php echo $_SESSION['name']; ?> 👋</h5>
                    <h2 class="fw-800 text-main mb-0"><?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?></h2>
                </div>
                <div class="d-flex align-items-center gap-4">
                    <div class="search-bar d-none d-lg-block position-relative">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                        <input type="text" class="form-control border-0 bg-white shadow-sm ps-5" placeholder="Cari konser..." style="width: 300px; border-radius: 12px;">
                    </div>
                    <div class="notification-bell glass-card p-2 px-3 border-0 shadow-sm position-relative">
                        <i class="bi bi-bell-fill text-muted"></i>
                        <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
    <?php else: ?>
        <!-- User Landing Top-Nav -->
        <nav class="navbar navbar-expand-lg navbar-light navbar-sonic sticky-top">
            <div class="container">
                <a class="navbar-brand fw-800 ls-tight text-main fs-4" href="index.php">The Sonic Pulse</a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <div class="collapse navbar-collapse" id="navContent">
                    <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="index.php">Artists</a></li>
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="index.php">Venues</a></li>
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="history.php">My Tickets</a></li>
                    </ul>
                    
                    <div class="d-flex align-items-center gap-4">
                        <div class="dropdown">
                            <a href="#" class="btn btn-sonic btn-sonic-primary dropdown-toggle px-4 py-2" data-bs-toggle="dropdown">
                                <?php echo explode(' ', $_SESSION['name'])[0]; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end glass-card border-0 shadow-lg mt-3">
                                <li class="p-3 pb-2 text-center">
                                    <div class="fw-800 text-white small"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                                    <div class="text-muted small opacity-50" style="font-size: 0.7rem;"><?php echo $_SESSION['role']; ?></div>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item py-2 px-4" href="dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item py-2 px-4" href="history.php">History Pesanan</a></li>
                                <?php if(isAdmin()): ?> <li><a class="dropdown-item py-2 px-4" href="admin/dashboard.php">Admin Panel</a></li> <?php endif; ?>
                                <li><a class="dropdown-item text-danger py-2 px-4 fw-bold border-top mt-2" href="logout.php">Keluar</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
        <main class="container-fluid p-0">
    <?php endif; ?>
<?php else: ?>
    <!-- Guest Top-Nav -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-sonic sticky-top">
        <div class="container px-4">
            <a class="navbar-brand fw-800 ls-tight text-white fs-4" href="index.php">The Sonic Pulse</a>
            <div class="collapse navbar-collapse d-none d-lg-block">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link nav-link-sonic" href="#">Artists</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-sonic" href="#">Venues</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-sonic" href="#">Behind-the-...</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-sonic" href="#">VIP</a></li>
                </ul>
            </div>
            <div class="d-flex align-items-center gap-4">
                <a href="login.php" class="btn btn-sonic btn-sonic-primary px-4 py-2">Sign In</a>
            </div>
        </div>
    </nav>
    <main class="container-fluid p-0">
<?php endif; ?>
