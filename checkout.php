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
    SELECT b.*, c.title as concert_title, tc.category_name, bd.quantity, tc.concert_id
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

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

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
                $pdo->exec("UPDATE bookings SET status = 'waiting_validation' WHERE id = '$booking_id'");
                $show_payment_modal = true;
            }
        }
    } else { $error = 'Gagal mengunggah file bukti.'; }
}

// Handle Promo Code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_promo'])) {
    $promo_code = strtoupper(trim($_POST['promo_code']));
    $stmt = $pdo->prepare("SELECT * FROM promos WHERE code = ? AND expires_at > NOW() AND (max_usage IS NULL OR used_count < max_usage)");
    $stmt->execute([$promo_code]);
    $promo = $stmt->fetch();

    if ($promo) {
        $allowed = true;
        // Check if promo has concert restrictions
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM promo_concerts WHERE promo_id = ?");
        $stmt->execute([$promo['id']]);
        if ($stmt->fetchColumn() > 0) {
            // Check if current booking's concert is in the allowed list
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM promo_concerts WHERE promo_id = ? AND concert_id = ?");
            $stmt->execute([$promo['id'], $booking['concert_id']]);
            if ($stmt->fetchColumn() == 0) {
                $allowed = false;
            }
        }

        if (!$allowed) {
            $error = 'Maaf, kode promo ini tidak berlaku untuk konser ini.';
        } elseif ($booking['promo_id']) {
            $error = 'Promo sudah diterapkan pada pesanan ini.';
        } else {
            $discount = 0;
            if ($promo['discount_type'] === 'percentage') {
                $discount = ($promo['discount_value'] / 100) * $booking['total_price'];
            } else {
                $discount = $promo['discount_value'];
            }
            
            $new_total = $booking['total_price'] - $discount;
            if ($new_total < 0) $new_total = 0;

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE bookings SET total_price = ?, promo_id = ? WHERE id = ?");
                $stmt->execute([$new_total, $promo['id'], $booking_id]);
                
                $stmt = $pdo->prepare("UPDATE promos SET used_count = used_count + 1 WHERE id = ?");
                $stmt->execute([$promo['id']]);
                
                $pdo->commit();
                
                // Redirect to self to refresh data and prevent resubmission
                header("Location: checkout.php?booking_id=$booking_id&success=" . urlencode('Promo berhasil digunakan!'));
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Gagal menerapkan promo.';
            }
        }
    } else {
        $error = 'Kode promo tidak valid atau sudah kadaluarsa.';
    }
}

// Handle Remove Promo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_promo'])) {
    $pdo->beginTransaction();
    try {
        // Calculate original price from details
        $stmt = $pdo->prepare("SELECT SUM(quantity * price_per_unit) FROM booking_details WHERE booking_id = ?");
        $stmt->execute([$booking_id]);
        $original_price = $stmt->fetchColumn();

        // Decrement used count of the promo being removed
        $stmt = $pdo->prepare("UPDATE promos SET used_count = used_count - 1 WHERE id = ?");
        $stmt->execute([$booking['promo_id']]);

        // Reset booking
        $stmt = $pdo->prepare("UPDATE bookings SET total_price = ?, promo_id = NULL WHERE id = ?");
        $stmt->execute([$original_price, $booking_id]);

        $pdo->commit();
        header("Location: checkout.php?booking_id=$booking_id&success=" . urlencode('Promo berhasil dihapus.'));
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Gagal menghapus promo.';
    }
}

// Get Available Promos for this user and this concert
$available_promos = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.* 
        FROM promos p
        WHERE 
            (
                NOT EXISTS (SELECT 1 FROM promo_concerts pc2 WHERE pc2.promo_id = p.id)
                OR
                EXISTS (SELECT 1 FROM promo_concerts pc3 WHERE pc3.promo_id = p.id AND pc3.concert_id = ?)
            )
            AND p.expires_at > NOW()
            AND (p.max_usage IS NULL OR p.used_count < p.max_usage)
        ORDER BY p.discount_value DESC
    ");
    $stmt->execute([$booking['concert_id']]);
    $available_promos = $stmt->fetchAll();
} catch (PDOException $e) {}

include 'includes/header.php'; 
?>

<div class="container py-5">
    <div class="row g-4 justify-content-center">
        <div class="col-md-7">
            <h1 class="display-5 fw-800 text-main mb-4 ls-tight">Konfirmasi Pembayaran</h1>

            <?php if ($success): ?> <div class="alert bg-success bg-opacity-10 text-success border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"> <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?> </div> <?php endif; ?>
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
            <?php // endif removed to fix syntax ?>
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
                
                <?php if (!$booking['promo_id']): ?>
                <div class="mb-5">
                    <label class="small fw-700 text-muted mb-3 text-uppercase ls-tight d-block">Gunakan Voucher</label>
                    
                    <!-- Manual Input -->
                    <form method="POST" action="checkout.php?booking_id=<?php echo $booking_id; ?>" class="mb-4">
                        <div class="input-group">
                            <input type="text" name="promo_code" class="form-control rounded-start-4 py-3 bg-light border-0" placeholder="Masukkan kode promo manually">
                            <button type="submit" name="apply_promo" class="btn btn-sonic-primary px-4 rounded-end-4">Gunakan</button>
                        </div>
                    </form>

                    <!-- Available Promos List -->
                    <?php if (!empty($available_promos)): ?>
                        <div class="available-promos-scroll d-flex flex-column gap-3">
                            <?php foreach($available_promos as $ap): ?>
                                <div class="promo-item p-3 rounded-4 border-2 border-dashed d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="promo-icon bg-indigo-light text-primary rounded-circle text-center" style="width: 45px; height: 45px; line-height: 45px;">
                                            <i class="bi bi-tag-fill"></i>
                                        </div>
                                        <div>
                                            <div class="fw-800 text-main small text-uppercase ls-tight"><?php echo htmlspecialchars($ap['code']); ?></div>
                                            <div class="x-small text-muted fw-bold">Potongan <?php echo $ap['discount_type'] === 'percentage' ? $ap['discount_value'].'%' : 'Rp '.number_format($ap['discount_value'], 0, ',', '.'); ?></div>
                                        </div>
                                    </div>
                                    <form method="POST" action="checkout.php?booking_id=<?php echo $booking_id; ?>">
                                        <input type="hidden" name="promo_code" value="<?php echo htmlspecialchars($ap['code']); ?>">
                                        <button type="submit" name="apply_promo" class="btn btn-sm btn-sonic-outline border-0 fw-800 p-0 text-primary">KLIK PAKAI</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-4 rounded-4 bg-light text-center">
                            <i class="bi bi-info-circle text-muted mb-2 d-inline-block"></i>
                            <p class="x-small text-muted mb-0 fw-bold">Belum ada promo tersedia untukmu saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                    <?php 
                    // Get applied promo details
                    $stmt = $pdo->prepare("SELECT * FROM promos WHERE id = ?");
                    $stmt->execute([$booking['promo_id']]);
                    $applied_promo = $stmt->fetch();
                    ?>
                    <div class="alert bg-emerald-light text-success border-0 rounded-4 px-4 py-4 mb-4 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi bi-patch-check-fill fs-3"></i>
                            <div>
                                <div class="fw-800 small text-uppercase">Hemat Lebih Banyak!</div>
                                <div class="small fw-bold opacity-75">Voucher <b><?php echo htmlspecialchars($applied_promo['code']); ?></b> aktif.</div>
                            </div>
                        </div>
                        <form method="POST">
                            <button type="submit" name="remove_promo" class="btn btn-sm btn-link text-decoration-none text-success fw-800 p-0 border-0">HAPUS</button>
                        </form>
                    </div>
                    <p class="x-small text-muted fw-bold text-center mb-5"><i class="bi bi-info-circle me-1"></i> Anda bisa menghapus promo di atas untuk mencoba kode voucher lainnya.</p>
                <?php endif; ?>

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

.promo-item { background: #fff; transition: all 0.2s; border-color: #f1f5f9 !important; }
.promo-item:hover { transform: scale(1.02); border-color: var(--primary) !important; background: rgba(139, 92, 246, 0.02); }
.promo-item button:hover { letter-spacing: 1px; }
</style>

<!-- Success Payment Modal -->
<div class="modal fade" id="paymentSuccessModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-body p-5 text-center">
                <div class="stat-icon-wrapper bg-emerald-light mx-auto mb-4" style="width: 100px; height: 100px;">
                    <i class="bi bi-check-lg display-4 text-success"></i>
                </div>
                <h3 class="fw-800 text-main mb-3">PEMBAYARAN BERHASIL!</h3>
                <p class="text-muted mb-4 small fw-600 px-3">Terima kasih! Bukti transfer Anda telah kami terima dan sedang dalam antrean verifikasi oleh tim admin.</p>
                <button type="button" class="btn btn-primary w-100 py-3 rounded-pill fw-bold shadow-sm" onclick="window.location.href='history.php'">
                    Lihat Riwayat & E-Tiket <i class="bi bi-arrow-right ms-2"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
<?php if (isset($show_payment_modal) && $show_payment_modal): ?>
document.addEventListener('DOMContentLoaded', function() {
    var payModal = new bootstrap.Modal(document.getElementById('paymentSuccessModal'));
    payModal.show();
});
<?php endif; ?>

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
