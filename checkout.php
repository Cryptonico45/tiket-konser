<?php
// checkout.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$booking_id = $_GET['booking_id'] ?? null;
if (!$booking_id) { redirect('index.php'); }

$stmt = $pdo->prepare("
    SELECT b.*, c.title as concert_title, tc.category_name, bd.quantity
    FROM bookings b
    JOIN booking_details bd ON b.id = bd.booking_id
    JOIN ticket_categories tc ON bd.category_id = tc.id
    JOIN concerts c ON tc.concert_id = c.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) { redirect('index.php'); }

// Check if already paid
if ($booking['status'] === 'paid' || $booking['status'] === 'waiting_validation') {
    redirect('history.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['proof'])) {
    if ($_FILES['proof']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $filename = $_FILES['proof']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $new_name = uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['proof']['tmp_name'], 'uploads/bukti_transfer/' . $new_name)) {
                $stmt = $pdo->prepare("INSERT INTO payments (booking_id, proof_file) VALUES (?, ?)");
                $stmt->execute([$booking_id, $new_name]);
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'waiting_validation' WHERE id = ?");
                $stmt->execute([$booking_id]);
                $success = 'Bukti pembayaran berhasil diunggah! Mohon tunggu validasi admin.';
            }
        }
    } else { $error = 'Gagal mengunggah file bukti.'; }
}
?>

<?php
include 'includes/header.php';
?>

<div class="row g-4 justify-content-center">
    <div class="col-md-7">
        <h2 class="fw-800 mb-4">Pembayaran</h2>

        <?php if ($success): ?>
            <div class="glass-card p-5 text-center mb-4 border-0 bg-white shadow-sm">
                <div class="stat-icon-wrapper bg-emerald-light mx-auto mb-4" style="width: 80px; height: 80px; border-radius: 50%;"><i class="bi bi-check-lg display-5 text-success"></i></div>
                <h3 class="fw-800 text-slate-800 mb-3">Pesanan Anda Sedang Diproses!</h3>
                <p class="text-muted mb-5">Terima kasih telah mengunggah bukti pembayaran. Tim kami akan segera melakukan validasi dalam waktu maksimal 24 jam.</p>
                <a href="history.php" class="btn btn-premium btn-premium-primary px-5">Lihat Riwayat Pesanan</a>
            </div>
        <?php else: ?>
            <div class="glass-card p-4 p-md-5 border-0 mb-4 bg-white shadow-sm">
                <h5 class="fw-800 mb-4">Metode Pembayaran Transfer Bank</h5>
                <div class="payment-method-card active p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="fw-bold mb-0">BANK BCA (TRANSFER MANUAL)</h6>
                        <img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg" height="20">
                    </div>
                    <div class="bg-white p-3 rounded-4 mb-3 border">
                        <small class="text-muted d-block small">Nomor Rekening</small>
                        <h4 class="fw-800 text-dark mb-1">829 0182 311 0</h4>
                        <small class="fw-bold small opacity-75">a.n TIKET HUB CORPORATE</small>
                    </div>
                    <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i> Mohon transfer sesuai nominal total agar mempercepat proses validasi.</p>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <label class="form-label fw-800 small text-uppercase opacity-50 mb-3">Unggah Bukti Transfer</label>
                    <div class="upload-area mb-4 bg-light" onclick="document.getElementById('fileInput').click()">
                        <i class="bi bi-cloud-arrow-up display-4 text-primary mb-3"></i>
                        <h6 class="fw-bold text-dark">Klik untuk memilih file</h6>
                        <input type="file" name="proof" id="fileInput" class="d-none" required onchange="updateFileName(this)">
                    </div>
                    <div id="file-name" class="alert alert-indigo-light p-2 small mb-4 d-none text-center fw-bold"></div>
                    <button type="submit" class="btn btn-premium btn-premium-primary w-100 py-3 mb-3">Selesaikan Pembayaran</button>
                </form>
                <button class="btn btn-premium btn-outline-danger w-100 py-3" onclick="confirmCancel()">Batalkan Order</button>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-md-5">
        <div class="glass-card p-4 border-0 bg-white shadow-sm">
            <h5 class="fw-800 mb-4">Ringkasan Pesanan</h5>
            <div class="d-flex gap-3 mb-4">
                <div class="bg-indigo-light rounded-4 px-3 py-2 text-center h-fit">
                    <small class="text-uppercase fw-800 opacity-75 d-block" style="font-size: 0.6rem;">Booking</small>
                    <span class="fw-800 small">#<?php echo str_pad($booking['id'], 3, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div>
                    <h6 class="fw-800 mb-1"><?php echo htmlspecialchars($booking['concert_title']); ?></h6>
                    <span class="badge bg-light text-dark fw-bold px-2 py-1" style="font-size: 0.65rem;"><?php echo htmlspecialchars($booking['category_name']); ?> x <?php echo $booking['quantity']; ?></span>
                </div>
            </div>
            <hr class="opacity-10 mb-4">
            <div class="bg-slate-50 p-4 rounded-4 d-flex justify-content-between align-items-center">
                <span class="fw-800 text-slate-500">Total Tagihan</span>
                <h4 class="fw-800 text-primary mb-0">Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></h4>
            </div>
        </div>
    </div>
</div>

<script>
function updateFileName(input) {
    const fn = document.getElementById('file-name');
    if (input.files.length > 0) {
        fn.innerText = 'File dipilih: ' + input.files[0].name;
        fn.classList.remove('d-none');
    }
}
function confirmCancel() {
    if(confirm('Apakah Anda yakin ingin membatalkan order ini?')) {
        window.location.href = 'cancel_booking.php?booking_id=<?php echo $booking_id; ?>';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
