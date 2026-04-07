<?php
// home.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

if (isAdmin()) {
    redirect('admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];
$search = $_GET['search'] ?? '';

// Ambil data konser
$query = "SELECT * FROM concerts WHERE status != 'expired'";
$params = [];
if ($search) {
    $query .= " AND (title LIKE ? OR artist LIKE ?)";
    $params = ["%$search%", "%$search%"];
}
$query .= " ORDER BY date_start ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$concerts = $stmt->fetchAll();

// Ambil statistik user singkat
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'paid'");
$stmt->execute([$user_id]);
$active_tickets = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$pending_payments = $stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - TiketKonser</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        .user-welcome {
            background: linear-gradient(135deg, #1e293b, #334155);
            border-radius: 24px;
            padding: 50px;
            color: white;
            margin-top: 100px;
        }
        .stat-badge-user {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .concert-grid-user { padding-top: 50px; }
        .section-title-user { font-weight: 800; color: #1e293b; margin-bottom: 30px; letter-spacing: -1px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg border-bottom border-light fixed-top bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-800 text-dark d-flex align-items-center gap-2" href="home.php">
            <i class="bi bi-ticket-perforated-fill text-primary"></i> TiketKonser
        </a>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item"><a class="nav-link px-3 fw-600 text-dark active" href="home.php">Home</a></li>
                <li class="nav-item"><a class="nav-link px-3 fw-600 text-dark" href="history.php">Riwayat Pesanan</a></li>
                <li class="nav-item dropdown ms-lg-2">
                    <a class="nav-link dropdown-toggle btn btn-light rounded-pill px-4 shadow-sm border" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i> <?php echo htmlspecialchars($_SESSION['name']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3 p-2 rounded-4">
                        <li><a class="dropdown-item rounded-3 py-2 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <!-- Welcome Section -->
    <div class="user-welcome">
        <div class="row align-items-center">
            <div class="col-md-8">
                <p class="text-primary fw-bold mb-2">SELAMAT DATANG KEMBALI,</p>
                <h1 class="display-5 fw-800 mb-4"><?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
                <div class="d-flex flex-wrap gap-3">
                    <div class="stat-badge-user">
                        <i class="bi bi-ticket-detailed text-primary fs-4"></i>
                        <div><strong class="d-block lh-1"><?php echo $active_tickets; ?></strong><small class="opacity-75">Tiket Aktif</small></div>
                    </div>
                    <div class="stat-badge-user">
                        <i class="bi bi-hourglass-split text-warning fs-4"></i>
                        <div><strong class="d-block lh-1"><?php echo $pending_payments; ?></strong><small class="opacity-75">Menunggu Bayar</small></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-end d-none d-md-block">
                <img src="https://illustrations.popsy.co/white/surreal-hourglass.svg" width="220">
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="concert-grid-user">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <h2 class="section-title-user">Jelajahi Konser Favoritmu</h2>
            <form action="home.php" method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control rounded-pill px-4 border-0 shadow-sm" placeholder="Cari artis..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary d-none">Cari</button>
            </form>
        </div>

        <div class="row g-4">
            <?php foreach ($concerts as $c): ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <div class="card card-custom h-100 border-0 shadow-sm">
                    <div class="position-relative overflow-hidden" style="height: 200px; border-radius: 12px 12px 0 0;">
                        <?php if ($c['image']): ?>
                            <img src="uploads/concert_posters/<?php echo $c['image']; ?>" class="w-100 h-100 object-fit-cover transition-all" alt="<?php echo htmlspecialchars($c['title']); ?>">
                        <?php else: ?>
                            <div class="bg-light w-100 h-100 d-flex align-items-center justify-content-center"><i class="bi bi-music-note-beamed fs-1 text-muted"></i></div>
                        <?php endif; ?>
                        <div class="position-absolute top-0 start-0 m-3"><span class="badge bg-white text-dark shadow-sm py-2 px-3 rounded-pill fw-700 small"><?php echo strtoupper($c['status']); ?></span></div>
                    </div>
                    <div class="card-body p-4">
                        <h6 class="text-primary fw-700 mb-1"><?php echo htmlspecialchars($c['artist']); ?></h6>
                        <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($c['title']); ?></h5>
                        <div class="d-flex align-items-center gap-2 mb-4 text-muted small">
                            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($c['location']); ?>
                        </div>
                        <a href="detail.php?id=<?php echo $c['id']; ?>" class="btn btn-dark w-100 rounded-pill py-2 fw-700">Pesan Tiket</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
