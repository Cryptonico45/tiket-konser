<?php
// admin/bookings.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$status_filter = $_GET['status'] ?? '';

$query = "
    SELECT b.*, u.name as user_name, u.email as user_email, c.title as concert_title, tc.category_name, bd.quantity
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN booking_details bd ON b.id = bd.booking_id
    JOIN ticket_categories tc ON bd.category_id = tc.id
    JOIN concerts c ON tc.concert_id = c.id
";

if ($status_filter) {
    if ($status_filter === 'cancelled_all') {
        $query .= " WHERE b.status IN ('cancelled', 'rejected')";
    } else {
        $query .= " WHERE b.status = " . $pdo->quote($status_filter);
    }
}

$query .= " ORDER BY b.created_at DESC";
$stmt = $pdo->query($query);
$bookings = $stmt->fetchAll();
?>

<?php
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="fw-800 mb-1 text-main text-uppercase ls-tight">Riwayat Pesanan</h2>
        <p class="text-muted mb-0 small fw-600">Pantau seluruh aktivitas transaksi tiket pada platform.</p>
    </div>
    <div class="d-flex gap-3 align-items-center">
        <div class="dropdown">
            <button class="btn btn-premium btn-premium-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-download me-2"></i> Ekspor Laporan
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 py-2 overflow-hidden" style="min-width: 220px;">
                <li><h6 class="dropdown-header small text-muted text-uppercase fw-bold p-3 pb-2 mt-0">Pilih Format File</h6></li>
                <li><a class="dropdown-item py-3 px-4" href="export_bookings.php?format=csv&status=<?php echo urlencode($status_filter); ?>"><i class="bi bi-filetype-csv me-3 text-success"></i> CSV (Generic)</a></li>
                <li><a class="dropdown-item py-3 px-4" href="export_bookings.php?format=excel&status=<?php echo urlencode($status_filter); ?>"><i class="bi bi-file-earmark-excel me-3 text-success"></i> Excel (.xls)</a></li>
                <li><a class="dropdown-item py-3 px-4" href="export_bookings.php?format=word&status=<?php echo urlencode($status_filter); ?>"><i class="bi bi-file-earmark-word me-3 text-primary"></i> Microsoft Word</a></li>
                <li><a class="dropdown-item py-3 px-4" href="export_bookings.php?format=json&status=<?php echo urlencode($status_filter); ?>"><i class="bi bi-filetype-json me-3 text-warning"></i> JSON Data</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item py-3 px-4 text-danger font-bold" href="export_bookings.php?format=pdf&status=<?php echo urlencode($status_filter); ?>" target="_blank"><i class="bi bi-file-earmark-pdf me-3"></i> PDF Siap Cetak</a></li>
            </ul>
        </div>
        
        <select class="form-select bg-white border shadow-sm px-4 rounded-pill" style="min-width: 200px; height: 50px; font-weight: 600;" onchange="window.location.href='?status=' + this.value">
            <option value="">Semua Status</option>
            <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Lunas / Berhasil</option>
            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Menunggu Bayar</option>
            <option value="waiting_validation" <?php echo $status_filter === 'waiting_validation' ? 'selected' : ''; ?>>Dalam Validasi</option>
            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan User</option>
            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Ditolak Admin</option>
        </select>
    </div>
</div>

<div class="table-custom-wrapper">
    <table class="table table-custom mb-0 align-middle">
        <thead>
            <tr>
                <th># ID</th>
                <th>Pelanggan</th>
                <th>Detail Tiket</th>
                <th>Status</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td><span class="text-muted font-monospace small">#<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></span></td>
                <td>
                    <div class="fw-bold text-main"><?php echo htmlspecialchars($b['user_name']); ?></div>
                    <small class="text-muted small"><?php echo htmlspecialchars($b['user_email']); ?></small>
                </td>
                <td>
                    <div class="fw-600 mb-1 text-main"><?php echo htmlspecialchars($b['concert_title']); ?></div>
                    <span class="badge bg-light text-primary fw-bold px-2 py-1" style="font-size: 0.65rem;"><?php echo htmlspecialchars($b['category_name']); ?> x <?php echo $b['quantity']; ?></span>
                </td>
                <td>
                    <?php if ($b['status'] === 'paid'): ?>
                        <span class="badge-soft badge-soft-success">Lunas</span>
                    <?php elseif ($b['status'] === 'pending'): ?>
                        <span class="badge-soft badge-soft-warning">Pending</span>
                    <?php elseif ($b['status'] === 'waiting_validation'): ?>
                        <span class="badge-soft badge-soft-primary">Validasi</span>
                    <?php else: ?>
                        <span class="badge-soft badge-soft-danger"><?php echo strtoupper($b['status']); ?></span>
                    <?php endif; ?>
                </td>
                <td class="text-end fw-800 text-main">Rp <?php echo number_format($b['total_price'], 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($bookings)): ?>
                <tr><td colspan="5" class="text-center py-5 text-muted">Data pesanan tidak ditemukan.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
