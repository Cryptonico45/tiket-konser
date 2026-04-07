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
    <title>The Sonic Pulse | Premium Music Experience</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo $basePath; ?>assets/css/style.css">
</head>
<body>

<?php if ($isLoginPage): ?>
    <!-- No Navbar/Sidebar for Auth Pages -->
<?php elseif (isLoggedIn()): ?>
    <?php if ($isAdminNav): ?>
        <!-- Admin App Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-brand d-flex align-items-center gap-2 text-white mb-5">
                <div class="bg-primary rounded-3 p-1 px-2 d-inline-block"><i class="bi bi-music-note-list"></i></div>
                <span class="fw-800 fs-5 ls-tight">Sonic Pulse</span>
            </div>
            
            <nav class="nav flex-column mb-5">
                <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php"><i class="bi bi-grid-3x3-gap-fill"></i> Dashboard</a>
                <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'concerts.php' ? 'active' : ''; ?>" href="concerts.php"><i class="bi bi-calendar2-event"></i> Event Konser</a>
                <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'validations.php' ? 'active' : ''; ?>" href="validations.php"><i class="bi bi-shield-check"></i> Validasi</a>
                <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>" href="bookings.php"><i class="bi bi-journal-text"></i> Riwayat Pesanan</a>
                <a class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" href="users.php"><i class="bi bi-people"></i> Manajemen User</a>
            </nav>

            <div class="mt-auto pt-4 border-top border-secondary opacity-75">
                <a class="btn btn-outline-danger w-100 rounded-pill fw-bold border-0 text-start d-flex align-items-center gap-3 py-2 px-3" href="<?php echo $basePath; ?>logout.php">
                    <i class="bi bi-box-arrow-left"></i> Keluar
                </a>
            </div>
        </aside>
        <main class="admin-main">
    <?php else: ?>
        <!-- User Landing Top-Nav (Per Image) -->
        <nav class="navbar navbar-expand-lg navbar-dark navbar-sonic sticky-top">
            <div class="container">
                <a class="navbar-brand fw-800 ls-tight text-white fs-4" href="index.php">The Sonic Pulse</a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <div class="collapse navbar-collapse" id="navContent">
                    <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="index.php">Artists</a></li>
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="index.php">Venues</a></li>
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="index.php">Schedule</a></li>
                        <li class="nav-item"><a class="nav-link nav-link-sonic" href="history.php">My Tickets</a></li>
                    </ul>
                    
                    <div class="d-flex align-items-center gap-4">
                        <div class="position-relative d-none d-lg-block">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                            <input type="text" class="form-control rounded-pill border-0 bg-white bg-opacity-10 text-white ps-5 py-2" placeholder="Find your pulse..." style="width: 240px; font-size: 0.85rem;">
                        </div>
                        <div class="dropdown">
                            <a href="#" class="btn btn-sonic btn-sonic-primary dropdown-toggle px-4 py-2" data-bs-toggle="dropdown">
                                <?php echo explode(' ', $_SESSION['name'])[0]; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end glass-card border-0 shadow-lg mt-3">
                                <li class="p-3 pb-2 text-center">
                                    <div class="fw-800 text-white small"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                                    <div class="text-muted small opacity-50" style="font-size: 0.7rem;"><?php echo $_SESSION['role']; ?></div>
                                </li>
                                <li><hr class="dropdown-divider opacity-10"></li>
                                <li><a class="dropdown-item text-white py-2 px-4" href="history.php">History Pesanan</a></li>
                                <?php if(isAdmin()): ?> <li><a class="dropdown-item text-white py-2 px-4" href="admin/dashboard.php">Admin Panel</a></li> <?php endif; ?>
                                <li><a class="dropdown-item text-danger py-2 px-4 fw-bold" href="logout.php">Keluar</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
        <main class="container-fluid p-0">
    <?php endif; ?>
<?php else: ?>
    <!-- Guest Top-Nav (Per Image) -->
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
                <div class="position-relative d-none d-lg-block">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" class="form-control rounded-pill border-0 bg-white bg-opacity-10 text-white ps-5 py-2" placeholder="Find your pulse..." style="width: 240px; font-size: 0.85rem;">
                </div>
                <a href="login.php" class="btn btn-sonic btn-sonic-primary px-4 py-2">Sign In</a>
            </div>
        </div>
    </nav>
    <main class="container-fluid p-0">
<?php endif; ?>
