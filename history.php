<?php
// history.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get Bookings
$stmt = $pdo->prepare("
    SELECT b.*, c.title as concert_title, c.image, tc.category_name, bd.quantity
    FROM bookings b
    JOIN booking_details bd ON b.id = bd.booking_id
    JOIN ticket_categories tc ON bd.category_id = tc.id
    JOIN concerts c ON tc.concert_id = c.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>

<?php
include 'includes/header.php';
?>

<div class="mb-5 text-center">
    <h1 class="fw-800 mb-2">Tiket & Aktivitas Anda</h1>
    <p class="text-muted">Pantau status pesanan dan unduh e-ticket Anda di sini.</p>
</div>

<div class="row g-4 justify-content-center">
    <div class="col-lg-10">
        <?php foreach ($bookings as $b): ?>
        <div class="glass-card p-4 mb-4 border-0 shadow-sm overflow-hidden position-relative bg-white">
            <div class="row align-items-center g-4">
                <div class="col-md-2 text-center">
                    <img src="uploads/concert_posters/<?php echo $b['image']; ?>" class="rounded-4 shadow-sm w-100" style="height: 120px; object-fit: cover;">
                </div>
                <div class="col-md-5">
                    <div class="small fw-bold text-muted opacity-75 mb-1">PESANAN #<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></div>
                    <h4 class="fw-800 text-slate-800 mb-1"><?php echo htmlspecialchars($b['concert_title']); ?></h4>
                    <div class="d-flex align-items-center gap-3 mt-2">
                        <span class="badge bg-indigo-light text-primary fw-bold px-3 py-2 rounded-pill"><?php echo htmlspecialchars($b['category_name']); ?> x <?php echo $b['quantity']; ?></span>
                        <span class="text-muted small"><i class="bi bi-calendar3 me-1"></i> <?php echo date('d M Y', strtotime($b['created_at'])); ?></span>
                    </div>
                </div>
                <div class="col-md-5 text-end">
                    <div class="mb-3">
                        <?php if ($b['status'] === 'paid'): ?>
                            <span class="badge-soft badge-soft-success fw-800 px-4 py-2"><i class="bi bi-check-circle-fill me-2 text-success"></i>Lunas</span>
                        <?php elseif ($b['status'] === 'pending'): ?>
                            <span class="badge-soft badge-soft-warning fw-800 px-4 py-2"><i class="bi bi-hourglass-split me-2 text-warning"></i>Menunggu Bayar</span>
                        <?php elseif ($b['status'] === 'waiting_validation'): ?>
                            <span class="badge-soft badge-soft-primary fw-800 px-4 py-2"><i class="bi bi-clock me-2 text-primary"></i>Dalam Validasi</span>
                        <?php else: ?>
                            <span class="badge-soft badge-soft-danger fw-800 px-4 py-2"><?php echo strtoupper($b['status']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <?php if ($b['status'] === 'paid'): ?>
                            <a href="eticket.php?id=<?php echo $b['id']; ?>" class="btn btn-premium btn-premium-primary" target="_blank"><i class="bi bi-ticket-perforated me-2"></i> ETiket</a>
                        <?php elseif ($b['status'] === 'pending'): ?>
                            <a href="checkout.php?booking_id=<?php echo $b['id']; ?>" class="btn btn-premium btn-premium-primary px-4">Bayar</a>
                        <?php endif; ?>

                        <?php if (in_array($b['status'], ['pending', 'waiting_validation', 'paid'])): ?>
                            <button class="btn btn-premium btn-outline-danger px-4" onclick="confirmCancellation(<?php echo $b['id']; ?>, '<?php echo $b['status']; ?>')">Batal</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($bookings)): ?>
        <div class="text-center py-5">
            <i class="bi bi-ticket display-1 opacity-10 d-block mb-3"></i>
            <h4 class="fw-800 text-muted">Belum ada tiket terdaftar.</h4>
            <a href="index.php" class="btn btn-premium btn-premium-primary px-5 mt-3">Cari Konser</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cancellation Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-body p-5 text-center">
                <div class="stat-icon-wrapper bg-rose-light mx-auto mb-4" style="width: 80px; height: 80px; border-radius: 50%;">
                    <i class="bi bi-exclamation-triangle-fill display-5"></i>
                </div>
                <h3 class="fw-800 mb-3">Batalkan Pesanan?</h3>
                <p class="text-muted px-3" id="cancelMsg">Apakah Anda yakin ingin membatalkan pesanan ini? Aksi ini tidak dapat dibatalkan.</p>
                <div class="alert alert-info border-0 rounded-4 py-3 small text-start mb-4 d-none" id="refundAlert">
                    <i class="bi bi-info-circle-fill me-2 text-primary"></i> <b>Informasi Refund:</b> Karena pesanan sudah dibayar, dana akan dikembalikan ke saldo/rekening Anda dalam 3-5 hari kerja (Potongan biaya admin 5%).
                </div>
                <form action="cancel_booking.php" method="POST">
                    <input type="hidden" name="booking_id" id="cancelBookingId">
                    <div class="d-flex flex-column gap-3">
                        <button type="submit" class="btn btn-premium btn-danger w-100 py-3">Ya, Konfirmasi Pembatalan</button>
                        <button type="button" class="btn btn-light rounded-pill fw-bold py-3" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cancelModal = new bootstrap.Modal(document.getElementById('cancelModal'));
    window.confirmCancellation = function(id, status) {
        document.getElementById('cancelBookingId').value = id;
        const refundAlert = document.getElementById('refundAlert');
        if (status === 'paid') {
            refundAlert.classList.remove('d-none');
        } else {
            refundAlert.classList.add('d-none');
        }
        cancelModal.show();
    }
});
</script>
