<?php
// dashboard.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if (isAdmin()) {
    redirect('admin/dashboard.php');
}

$user_id = $_SESSION['user_id'];
$isDashboard = true;
$pageTitle = "Beranda";

// Statistics for User
try {
    // Total Paid Tickets
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status = 'paid'");
    $stmt->execute([$user_id]);
    $total_tickets = $stmt->fetch()['total'] ?? 0;

    // Total Spent
    $stmt = $pdo->prepare("SELECT SUM(total_price) as total FROM bookings WHERE user_id = ? AND status = 'paid'");
    $stmt->execute([$user_id]);
    $total_spent = $stmt->fetch()['total'] ?? 0;

    // Upcoming Concerts (from bookings)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM bookings b 
        JOIN booking_details bd ON b.id = bd.booking_id 
        JOIN ticket_categories tc ON bd.category_id = tc.id 
        JOIN concerts c ON tc.concert_id = c.id 
        WHERE b.user_id = ? AND b.status = 'paid' AND c.date_start >= CURDATE()
    ");
    $stmt->execute([$user_id]);
    $upcoming_concerts_count = $stmt->fetch()['total'] ?? 0;

    // Recommended/Available Concerts
    $stmt = $pdo->query("SELECT * FROM concerts WHERE status IN ('available', 'upcoming') ORDER BY date_start ASC LIMIT 3");
    $recommended = $stmt->fetchAll();

    // Recent Bookings
    $stmt = $pdo->prepare("
        SELECT b.*, c.title as concert_title, c.image as concert_image
        FROM bookings b 
        JOIN booking_details bd ON b.id = bd.booking_id 
        JOIN ticket_categories tc ON bd.category_id = tc.id 
        JOIN concerts c ON tc.concert_id = c.id 
        WHERE b.user_id = ? 
        ORDER BY b.created_at DESC 
        LIMIT 4
    ");
    $stmt->execute([$user_id]);
    $recent_bookings = $stmt->fetchAll();

} catch (PDOException $e) {
    // Handle error
}

include 'includes/header.php';
?>

<div class="row g-4 mb-5 animate-up">
    <!-- Stat Cards -->
    <div class="col-md-4">
        <div class="glass-card p-4 border-0 shadow-sm h-100 bg-indigo-light bg-opacity-10 position-relative overflow-hidden">
            <div class="stat-icon-wrapper bg-primary text-white mb-3 shadow"><i class="bi bi-ticket-detailed"></i></div>
            <div class="text-muted small fw-600">Total Tiket Saya</div>
            <h3 class="fw-800 mb-0 mt-1"><?php echo $total_tickets; ?> <span class="fs-6 fw-bold text-muted">Tiket</span></h3>
            <a href="history.php" class="small text-primary mt-2 fw-bold text-decoration-none d-block"><i class="bi bi-arrow-right-short"></i> Lihat Riwayat</a>
            <div class="position-absolute end-0 bottom-0 opacity-10 mb-n3 me-n3"><i class="bi bi-ticket-perforated" style="font-size: 8rem;"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card p-4 border-0 shadow-sm h-100 bg-emerald-light bg-opacity-10 position-relative overflow-hidden" style="animation-delay: 0.1s;">
            <div class="stat-icon-wrapper bg-success text-white mb-3 shadow"><i class="bi bi-calendar2-check"></i></div>
            <div class="text-muted small fw-600">Konser Mendatang</div>
            <h3 class="fw-800 mb-0 mt-1"><?php echo $upcoming_concerts_count; ?> <span class="fs-6 fw-bold text-muted">Event</span></h3>
            <p class="small text-muted mt-2 mb-0">Jangan lewatkan euforianya!</p>
            <div class="position-absolute end-0 bottom-0 opacity-10 mb-n3 me-n3"><i class="bi bi-calendar-event" style="font-size: 8rem;"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card p-4 border-0 shadow-sm h-100 bg-amber-light bg-opacity-10 position-relative overflow-hidden" style="animation-delay: 0.2s;">
            <div class="stat-icon-wrapper bg-warning text-white mb-3 shadow"><i class="bi bi-wallet2"></i></div>
            <div class="text-muted small fw-600">Total Transaksi</div>
            <h3 class="fw-800 mb-0 mt-1">Rp <?php echo number_format($total_spent, 0, ',', '.'); ?></h3>
            <p class="small text-muted mt-2 mb-0">Investasi untuk kebahagiaan.</p>
            <div class="position-absolute end-0 bottom-0 opacity-10 mb-n3 me-n3"><i class="bi bi-currency-dollar" style="font-size: 8rem;"></i></div>
        </div>
    </div>
</div>

<div class="row g-4 animate-up" style="animation-delay: 0.3s;">
    <!-- Left Column: Recommended Concerts -->
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <h4 class="fw-800 mb-0">Rekomendasi Konten Untukmu</h4>
            <a href="explore.php" class="text-primary fw-bold text-decoration-none small">Lihat Semua <i class="bi bi-arrow-right"></i></a>
        </div>
        
        <div class="row g-4">
            <?php foreach($recommended as $c): ?>
            <div class="col-md-4">
                <div class="glass-card border-0 shadow-sm overflow-hidden h-100">
                    <div class="position-relative" style="height: 160px;">
                        <img src="uploads/concert_posters/<?php echo $c['image']; ?>" class="w-100 h-100 object-fit-cover">
                        <div class="position-absolute top-0 end-0 m-3">
                            <span class="badge bg-white text-primary border-0 rounded-pill px-3 py-2 fw-800 shadow-sm small" style="font-size: 0.6rem;"><?php echo strtoupper($c['status']); ?></span>
                        </div>
                    </div>
                    <div class="p-3">
                        <h6 class="text-primary fw-800 mb-1 small text-uppercase ls-tight" style="font-size: 0.65rem;"><?php echo htmlspecialchars($c['artist']); ?></h6>
                        <h5 class="fw-800 mb-2 text-main text-truncate" style="font-size: 0.9rem;"><?php echo htmlspecialchars($c['title']); ?></h5>
                        <div class="d-flex align-items-center gap-2 text-muted small mb-3" style="font-size: 0.75rem;">
                            <i class="bi bi-geo-alt-fill text-danger"></i> <?php echo htmlspecialchars($c['location']); ?>
                        </div>
                        <a href="detail.php?id=<?php echo $c['id']; ?>" class="btn btn-sonic-primary w-100 py-2 small" style="font-size: 0.75rem;">Pesan Tiket</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right Column: Recent Activity & Calendar -->
    <div class="col-lg-4">
        <div class="glass-card p-4 border-0 shadow-sm mb-4">
            <h5 class="fw-800 mb-4 text-main">Pesanan Terakhir</h5>
            <div class="recent-list">
                <?php if(empty($recent_bookings)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-ticket-perforated text-muted display-4 opacity-25"></i>
                        <p class="text-muted small mt-2">Belum ada pesanan terbaru.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($recent_bookings as $rb): ?>
                    <div class="d-flex align-items-center gap-3 mb-4 last-child-mb-0">
                        <img src="uploads/concert_posters/<?php echo $rb['concert_image']; ?>" class="rounded-3 shadow-sm" width="50" height="50" style="object-fit: cover;">
                        <div class="flex-grow-1 overflow-hidden">
                            <h6 class="fw-800 text-main mb-0 text-truncate"><?php echo htmlspecialchars($rb['concert_title']); ?></h6>
                            <small class="text-muted d-block small"><?php echo date('d M Y', strtotime($rb['created_at'])); ?></small>
                        </div>
                        <div>
                            <?php 
                            $status_class = [
                                'paid' => 'bg-emerald-light text-success',
                                'pending' => 'bg-amber-light text-warning',
                                'waiting_validation' => 'bg-indigo-light text-primary',
                                'cancelled' => 'bg-rose-light text-danger'
                            ][$rb['status']] ?? 'bg-light text-muted';
                            ?>
                            <span class="badge <?php echo $status_class; ?> rounded-pill small" style="font-size: 0.6rem;">
                                <?php echo strtoupper(str_replace('_', ' ', $rb['status'])); ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <a href="history.php" class="btn btn-sonic-outline w-100 py-3 border-0 mt-3 text-primary fw-bold">Semua Pesanan</a>
        </div>

        <!-- Mini Info Card -->
        <div class="glass-card p-4 border-0 shadow-sm bg-primary text-white position-relative overflow-hidden">
            <div class="position-relative z-index-2">
                <h5 class="fw-800 mb-2 ls-tight">Member VIP Sonic</h5>
                <p class="small opacity-75 mb-4">Dapatkan akses prioritas dan promo eksklusif untuk member VIP.</p>
                <button class="btn btn-light text-primary border-0 rounded-pill px-4 py-2 fw-800 small">Upgrade Sekarang</button>
            </div>
            <div class="position-absolute top-50 start-100 translate-middle opacity-10"><i class="bi bi-stars" style="font-size: 10rem;"></i></div>
        </div>
    </div>
</div>

<style>
.last-child-mb-0:last-child { margin-bottom: 0 !important; }
.z-index-2 { z-index: 2; }
</style>

<?php include 'includes/footer.php'; ?>
