<?php
// admin/dashboard.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

// Ambil statistik
try {
    $stmt = $pdo->query("SELECT SUM(total_price) as total FROM bookings WHERE status = 'paid'");
    $total_revenue = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("SELECT SUM(quantity) as total FROM booking_details bd JOIN bookings b ON bd.booking_id = b.id WHERE b.status = 'paid'");
    $total_tickets = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings WHERE status = 'waiting_validation'");
    $waiting_validation = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("SELECT SUM(used_count) as total FROM promos");
    $total_promos_used = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM concerts WHERE status = 'available'");
    $active_concerts = $stmt->fetch()['total'] ?? 0;

    // Data Chart Pendapatan 7 Hari Terakhir
    $stmt = $pdo->query("
        SELECT DATE(p.uploaded_at) as date, SUM(b.total_price) as total 
        FROM bookings b 
        JOIN payments p ON b.id = p.booking_id 
        WHERE b.status = 'paid' 
        AND p.uploaded_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(p.uploaded_at)
        ORDER BY date ASC
    ");
    $chart_revenue = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Pastikan ada 7 hari di chart walaupun 0
    $chart_labels = [];
    $chart_data = [];
    for($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chart_labels[] = date('d M', strtotime($date));
        $chart_data[] = $chart_revenue[$date] ?? 0;
    }

    // Top Selling Concerts
    $stmt = $pdo->query("
        SELECT c.title, SUM(bd.quantity) as sold 
        FROM booking_details bd 
        JOIN bookings b ON bd.booking_id = b.id 
        JOIN ticket_categories tc ON bd.category_id = tc.id 
        JOIN concerts c ON tc.concert_id = c.id 
        WHERE b.status = 'paid' 
        GROUP BY c.id 
        ORDER BY sold DESC 
        LIMIT 5
    ");
    $top_concerts = $stmt->fetchAll();

    // Konser Mendatang (Terdekat)
    $stmt = $pdo->query("
        SELECT c.*, SUM(tc.stock) as total_stock 
        FROM concerts c 
        JOIN ticket_categories tc ON c.id = tc.concert_id 
        WHERE c.date_start >= CURDATE() AND c.status != 'expired'
        GROUP BY c.id 
        ORDER BY c.date_start ASC 
        LIMIT 3
    ");
    $upcoming_events = $stmt->fetchAll();

    // Transaksi Keuangan Terakhir (Untuk tabel kanan)
    $stmt = $pdo->query("
        SELECT b.*, u.name as user_name, c.title as concert_title 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN booking_details bd ON b.id = bd.booking_id 
        JOIN ticket_categories tc ON bd.category_id = tc.id 
        JOIN concerts c ON tc.concert_id = c.id 
        WHERE b.status = 'paid' 
        ORDER BY b.created_at DESC 
        LIMIT 4
    ");
    $recent_finances = $stmt->fetchAll();

} catch (PDOException $e) {
    $total_revenue = 0; $total_tickets = 0; $waiting_validation = 0; $active_concerts = 0;
}

include '../includes/header.php';
?>

<header class="header-top d-flex justify-content-between align-items-end mb-4">
</header>

<!-- Stat Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="glass-card p-4 border-0 shadow-sm h-100">
            <div class="stat-icon-wrapper bg-indigo-light mb-3"><i class="bi bi-coin"></i></div>
            <div class="text-muted small fw-600">Total Pendapatan</div>
            <h3 class="fw-800 mb-0 mt-1">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></h3>
            <div class="small text-success mt-2"><i class="bi bi-graph-up-arrow"></i> +12% MoM</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="glass-card p-4 border-0 shadow-sm h-100">
            <div class="stat-icon-wrapper bg-emerald-light mb-3"><i class="bi bi-ticket-detailed text-success"></i></div>
            <div class="text-muted small fw-600">Terjual</div>
            <h3 class="fw-800 mb-0 mt-1"><?php echo number_format($total_tickets, 0, ',', '.'); ?> <span class="fs-6 fw-bold text-muted">Tiket</span></h3>
            <div class="small text-success mt-2"><i class="bi bi-graph-up-arrow"></i> +8.4%</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="glass-card p-4 border-0 shadow-sm h-100">
            <div class="stat-icon-wrapper bg-amber-light mb-3"><i class="bi bi-clock-history text-warning"></i></div>
            <div class="text-muted small fw-600">Menunggu Validasi</div>
            <h3 class="fw-800 mb-0 mt-1"><?php echo $waiting_validation; ?> <span class="fs-6 fw-bold text-muted">Aksi</span></h3>
            <div class="small text-danger mt-2"><i class="bi bi-activity"></i> Urgent action</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="glass-card p-4 border-0 shadow-sm h-100">
            <div class="stat-icon-wrapper bg-rose-light mb-3"><i class="bi bi-tags text-danger"></i></div>
            <div class="text-muted small fw-600">Promo Digunakan</div>
            <h3 class="fw-800 mb-0 mt-1"><?php echo $total_promos_used; ?> <span class="fs-6 fw-bold text-muted">Kali</span></h3>
            <div class="small text-muted mt-2"><i class="bi bi-ticket-perforated"></i> Voucher active</div>
        </div>
    </div>
</div>

<!-- Main Grid -->
<div class="row g-4">
    <div class="col-md-8">
        <div class="glass-card p-4 border-0 shadow-sm h-100 pb-5">
            <div class="d-flex justify-content-between align-items-center mb-5">
                <h5 class="fw-800 mb-0 text-main text-uppercase ls-tight">Tren Pendapatan</h5>
                <div class="badge bg-indigo-light text-primary px-3 py-2 rounded-pill small fw-800">7 Hari Terakhir</div>
            </div>
            <div style="height: 480px;"><canvas id="revenueChart"></canvas></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="glass-card p-4 border-0 shadow-sm">
            <h5 class="fw-800 mb-4 text-main text-uppercase ls-tight">Penjualan Terbaik</h5>
            <div style="height: 220px;" class="mb-4"><canvas id="concertPieChart"></canvas></div>
            
            <hr class="opacity-10 my-4">
            <h6 class="fw-800 text-main small mb-3 text-uppercase opacity-75">Pembelian Terbaru</h6>
            <div class="mini-transaction-list">
                <?php foreach($recent_finances as $rf): ?>
                <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom border-light">
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar bg-soft-primary rounded-circle small text-center fw-bold" style="width: 32px; height: 32px; line-height: 32px; font-size: 0.7rem; background: #eef2ff; color: #6366f1;">
                            <?php echo strtoupper(substr($rf['user_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <div class="fw-bold text-main" style="font-size: 0.75rem;"><?php echo htmlspecialchars($rf['user_name']); ?></div>
                            <div class="text-muted text-truncate" style="font-size: 0.65rem; max-width: 130px;"><?php echo htmlspecialchars($rf['concert_title']); ?></div>
                        </div>
                    </div>
                    <div class="text-end text-primary fw-800" style="font-size: 0.8rem;">
                        Rp <?php echo number_format($rf['total_price'], 0, ',', '.'); ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <a href="bookings.php" class="btn btn-indigo-light w-100 py-2 small fw-bold mt-2" style="background: rgba(99, 102, 241, 0.1); color: #6366f1; border-radius: 12px; font-size: 0.75rem;">Lihat Semua Transaksi</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const revCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Revenue',
                data: <?php echo json_encode($chart_data); ?>,
                borderColor: '#6366f1',
                backgroundColor: (context) => {
                    const ctx = context.chart.ctx;
                    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
                    gradient.addColorStop(0, 'rgba(99, 102, 241, 0.2)');
                    gradient.addColorStop(1, 'rgba(99, 102, 241, 0)');
                    return gradient;
                },
                borderWidth: 4,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#6366f1',
                pointBorderWidth: 3,
                fill: true, tension: 0.4
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { display: false }, x: { grid: { display: false } } }
        }
    });

    const pieCtx = document.getElementById('concertPieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($top_concerts, 'title')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($top_concerts, 'sold')); ?>,
                backgroundColor: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                borderWidth: 5, borderColor: '#fff'
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { padding: 20, font: { weight: '600' } } } },
            cutout: '70%'
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
