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

include 'includes/header.php'; 
?>

<div class="container py-5">
    <div class="row g-4 justify-content-center">
        <div class="col-md-7">
            <h1 class="display-5 fw-800 text-main mb-4 ls-tight">Konfirmasi Pembayaran</h1>

            <?php if ($success): ?>
                <div class="glass-card shadow-lg p-5 text-center mb-4 border-0">
                    <div class="stat-icon-wrapper bg-emerald-light mx-auto mb-4" style="width: 100px; height: 100px;"><i class="bi bi-check-lg display-4"></i></div>
                    <h2 class="fw-800 text-main mb-3 ls-tight">PEMBAYARAN DITERIMA!</h2>
                    <p class="text-muted mb-5 px-lg-5">Terima kasih. Kami akan memverifikasi bukti transfer Anda dalam waktu maksimal 24 jam. E-tiket akan muncul di menu History setelah divalidasi.</p>
                    <a href="history.php" class="btn btn-sonic-primary px-5 py-3">Lihat Riwayat Pesanan</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?> <div class="alert bg-danger bg-opacity-10 text-danger border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"> <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?> </div> <?php endif; ?>

                <div class="glass-card shadow-lg p-4 p-md-5 border-0 mb-4 h-100">
                    <h5 class="fw-800 text-main mb-4 text-uppercase ls-tight">Metode Pembayaran (Transfer Bank)</h5>
                    <div class="payment-method-card active p-4 mb-5 rounded-4 border-primary border" style="background-color: #f8fafc;">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h6 class="fw-800 text-primary mb-0">BANK CENTRAL ASIA (BCA)</h6>
                            <img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg" height="20">
                        </div>
                        <div class="bg-white p-4 rounded-4 mb-4 border shadow-sm">
                            <small class="text-muted d-block small fw-bold text-uppercase ls-tight mb-2">NOMOR REKENING</small>
                            <h2 class="fw-800 text-main mb-1 ls-tight">829 0182 311 0</h2>
                            <small class="fw-bold text-primary opacity-75">A/N TIKET PULSE INDONESIA</small>
                        </div>
                        <p class="small text-muted mb-0 fw-600"><i class="bi bi-info-circle-fill text-primary me-2"></i> Pastikan jumlah transfer sesuai dengan total tagihan untuk validasi otomatis.</p>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <label class="form-label mb-3">Upload Bukti Transfer</label>
                        <div class="upload-area mb-4 d-flex flex-column align-items-center justify-content-center p-5 rounded-5 border border-2 border-dashed" onclick="document.getElementById('fileInput').click()">
                            <i class="bi bi-cloud-arrow-up display-3 text-primary mb-3 opacity-25"></i>
                            <h6 class="fw-800 text-main">Klik untuk Memilih File</h6>
                            <p class="small text-muted mb-0">Format: JPG, PNG, atau PDF (Maks. 5MB)</p>
                            <input type="file" name="proof" id="fileInput" class="d-none" required onchange="updateFileName(this)">
                        </div>
                        <div id="file-name" class="alert bg-indigo-light text-primary p-3 rounded-4 small mb-4 d-none text-center fw-800"></div>
                        
                        <button type="submit" class="btn btn-sonic-primary w-100 py-3 mb-4 fs-6">Konfirmasi Pembayaran</button>
                    </form>
                    <button class="btn btn-sonic-outline w-100 py-3 text-danger border-danger border-opacity-25" onclick="confirmCancel()">Batalkan Pesanan</button>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-5">
            <div class="glass-card shadow-lg p-4 border-0">
                <h5 class="fw-800 text-main mb-4 text-uppercase ls-tight">Ringkasan Pesanan</h5>
                <div class="d-flex gap-4 mb-5 bg-light p-3 rounded-4 align-items-center">
                    <div class="bg-primary rounded-4 p-3 text-center text-white" style="min-width: 100px;">
                        <small class="text-uppercase fw-800 opacity-50 d-block" style="font-size: 0.6rem;">BOOKING ID</small>
                        <span class="fw-800 fs-5">#<?php echo str_pad($booking['id'], 3, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div>
                        <h6 class="fw-800 text-main mb-2 fs-5 ls-tight"><?php echo htmlspecialchars($booking['concert_title']); ?></h6>
                        <span class="badge bg-indigo-light text-primary fw-800 px-3 py-2 rounded-pill" style="font-size: 0.7rem;"><?php echo htmlspecialchars($booking['category_name']); ?> x <?php echo $booking['quantity']; ?></span>
                    </div>
                </div>
                <hr class="mb-5">
                <div class="bg-primary text-white p-4 rounded-4 d-flex justify-content-between align-items-center shadow-lg">
                    <span class="fw-800 text-uppercase ls-tight opacity-75">TOTAL TAGIHAN</span>
                    <h3 class="fw-800 mb-0">IDR <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.upload-area { transition: var(--transition); background: rgba(255,255,255,0.01); }
.upload-area:hover { background: rgba(255,255,255,0.05); border-color: var(--primary) !important; transform: scale(1.02); }
.border-dashed { border-style: dashed !important; border-width: 2px !important; }
.cursor-pointer { cursor: pointer; }
.form-label-sonic { font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); }
.animate-fade-in { animation: fadeIn 0.6s ease-out both; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>

<script>
function updateFileName(input) {
    const fn = document.getElementById('file-name');
    if (input.files.length > 0) {
        fn.innerText = 'TRANSMISSION READY: ' + input.files[0].name;
        fn.classList.remove('d-none');
    }
}
function confirmCancel() {
    if(confirm('Abort this transmission? All booking progress will be lost.')) {
        window.location.href = 'cancel_booking.php?booking_id=<?php echo $booking_id; ?>';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
