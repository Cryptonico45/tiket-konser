<?php
// history.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$isDashboard = true;
$pageTitle = "Tiket Saya";

// Get Bookings (With try-catch for reviews table)
try {
    $stmt = $pdo->prepare("
        SELECT b.*, c.title as concert_title, c.image, tc.category_name, bd.quantity, c.location, c.date_start,
               tc.concert_id,
               (SELECT id FROM reviews r WHERE r.booking_id = b.id LIMIT 1) as review_id
        FROM bookings b
        JOIN booking_details bd ON b.id = bd.booking_id
        JOIN ticket_categories tc ON bd.category_id = tc.id
        JOIN concerts c ON tc.concert_id = c.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fallback if reviews table doesn't exist
    $stmt = $pdo->prepare("
        SELECT b.*, c.title as concert_title, c.image, tc.category_name, bd.quantity, c.location, c.date_start,
               tc.concert_id,
               NULL as review_id
        FROM bookings b
        JOIN booking_details bd ON b.id = bd.booking_id
        JOIN ticket_categories tc ON bd.category_id = tc.id
        JOIN concerts c ON tc.concert_id = c.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
}

include 'includes/header.php';
?>

<div class="row g-4">
    <div class="col-12">
        <?php foreach ($bookings as $b): ?>
        <div class="glass-card mb-4 border-0 shadow-sm overflow-hidden animate-fade-in">
            <div class="row g-0">
                <div class="col-md-3">
                    <div class="h-100 position-relative">
                        <img src="uploads/concert_posters/<?php echo $b['image']; ?>" class="w-100 h-100 object-fit-cover" style="min-height: 200px;">
                        <div class="position-absolute top-0 start-0 m-3">
                            <span class="badge bg-white text-main shadow-sm rounded-pill px-3 py-2 fw-800 small">#<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-9">
                    <div class="p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h4 class="fw-800 text-main mb-1"><?php echo htmlspecialchars($b['concert_title']); ?></h4>
                                <div class="d-flex align-items-center gap-3 text-muted small">
                                    <span><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?php echo htmlspecialchars($b['location']); ?></span>
                                    <span><i class="bi bi-calendar-event-fill text-primary me-1"></i> <?php echo date('d M Y', strtotime($b['date_start'])); ?></span>
                                </div>
                            </div>
                            <div class="text-end">
                                <?php 
                                $status_badge = [
                                    'paid' => ['label' => 'TERKONFIRMASI', 'class' => 'bg-emerald-light text-success'],
                                    'pending' => ['label' => 'MENUNGGU BAYAR', 'class' => 'bg-amber-light text-warning'],
                                    'waiting_validation' => ['label' => 'SEDANG DIPROSES', 'class' => 'bg-indigo-light text-primary'],
                                    'cancelled' => ['label' => 'DIBATALKAN', 'class' => 'bg-rose-light text-danger']
                                ][$b['status']] ?? ['label' => strtoupper($b['status']), 'class' => 'bg-light text-muted'];
                                ?>
                                <span class="badge <?php echo $status_badge['class']; ?> rounded-pill px-3 py-2 fw-800 small" style="font-size: 0.65rem;">
                                    <?php echo $status_badge['label']; ?>
                                </span>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block mb-1">Kategori</small>
                                <div class="fw-800 text-main small"><?php echo htmlspecialchars($b['category_name']); ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block mb-1">Jumlah</small>
                                <div class="fw-800 text-main small"><?php echo $b['quantity']; ?> Tiket</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block mb-1">Total Bayar</small>
                                <div class="fw-800 text-primary small">Rp <?php echo number_format($b['total_price'], 0, ',', '.'); ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <small class="text-muted d-block mb-1">Tgl Pesan</small>
                                <div class="fw-800 text-main small"><?php echo date('d M Y', strtotime($b['created_at'])); ?></div>
                            </div>
                        </div>

                        <div class="mt-auto d-flex gap-2">
                            <?php if ($b['status'] === 'paid'): ?>
                                <a href="eticket.php?id=<?php echo $b['id']; ?>" class="btn btn-sonic-primary px-4" target="_blank"><i class="bi bi-qr-code me-2"></i> E-Ticket</a>
                                <?php if (!$b['review_id']): ?>
                                        <button class="btn btn-sonic-outline px-4 text-primary border-primary border-opacity-25" 
                                                onclick="openReviewModal(<?php echo $b['concert_id']; ?>, '<?php echo addslashes($b['concert_title']); ?>', <?php echo $b['id']; ?>)">
                                            <i class="bi bi-star-fill me-2"></i> Beri Ulasan
                                        </button>
                                <?php else: ?>
                                    <button class="btn btn-light px-4 text-success border-0" disabled>
                                        <i class="bi bi-check-circle-fill me-2"></i> Sudah Diulas
                                    </button>
                                <?php endif; ?>
                            <?php elseif ($b['status'] === 'pending'): ?>
                                <a href="checkout.php?booking_id=<?php echo $b['id']; ?>" class="btn btn-sonic-primary px-4">Bayar Sekarang</a>
                            <?php endif; ?>

                            <?php if (in_array($b['status'], ['pending', 'waiting_validation', 'paid'])): ?>
                                <button class="btn btn-sonic-outline px-4 text-danger border-0" onclick="confirmCancellation(<?php echo $b['id']; ?>, '<?php echo $b['status']; ?>')">Batalkan</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($bookings)): ?>
        <div class="glass-card shadow-sm p-5 text-center py-5 border-0 rounded-4">
            <div class="bg-indigo-light text-primary mx-auto mb-4 rounded-circle d-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                <i class="bi bi-ticket-perforated display-4"></i>
            </div>
            <h3 class="fw-800 text-main mb-3">Belum ada pesanan aktif.</h3>
            <p class="text-muted mb-4 px-lg-5">Panggung sedang menunggu Anda. Segera pesan tiket untuk event favoritmu!</p>
            <a href="index.php" class="btn btn-sonic-primary px-5 py-3">Cari Event</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cancellation Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body p-5 text-center">
                <div class="stat-icon-wrapper bg-rose-light mx-auto mb-4" style="width: 80px; height: 80px; font-size: 2rem;">
                    <i class="bi bi-exclamation-triangle-fill text-danger"></i>
                </div>
                <h3 class="fw-800 mb-3 text-main">Batalkan Pesanan?</h3>
                <p class="text-muted px-3" id="cancelMsg">Tindakan ini tidak dapat dibatalkan.</p>
                <div class="alert bg-rose-light border-0 rounded-4 py-3 small text-start mb-4 d-none" id="refundAlert" style="color: #b91c1c;">
                    <i class="bi bi-info-circle-fill me-2"></i> <b>Pengembalian Dana:</b> Pembayaran akan diproses dalam 3-5 hari kerja (potongan biaya admin 5%).
                </div>
                <form action="cancel_booking.php" method="POST">
                    <input type="hidden" name="booking_id" id="cancelBookingId">
                    <div class="d-flex flex-column gap-2">
                        <button type="submit" class="btn btn-sonic-primary bg-danger border-0 w-100 py-3">Ya, Batalkan Pesanan</button>
                        <button type="button" class="btn btn-link text-muted text-decoration-none fw-bold small mt-2" data-bs-dismiss="modal">Kembali</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="add_review.php" method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-800 mb-0">Beri Ulasan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-4">Bagaimana pengalaman Anda di <span id="reviewConcertTitle" class="fw-700 text-main"></span>?</p>
                <input type="hidden" name="concert_id" id="reviewConcertId">
                <input type="hidden" name="booking_id" id="reviewBookingId">
                <div class="mb-4 text-center">
                    <label class="form-label d-block fw-bold small text-uppercase ls-tight mb-3">Rating</label>
                    <div class="star-rating fs-3">
                        <input type="radio" name="rating" value="5" id="s5" required><label for="s5"><i class="bi bi-star"></i></label>
                        <input type="radio" name="rating" value="4" id="s4"><label for="s4"><i class="bi bi-star"></i></label>
                        <input type="radio" name="rating" value="3" id="s3"><label for="s3"><i class="bi bi-star"></i></label>
                        <input type="radio" name="rating" value="2" id="s2"><label for="s2"><i class="bi bi-star"></i></label>
                        <input type="radio" name="rating" value="1" id="s1"><label for="s1"><i class="bi bi-star"></i></label>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-uppercase ls-tight">Komentar</label>
                    <textarea name="comment" class="form-control rounded-4" rows="3" placeholder="Ceritakan pengalaman serumu..." required></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="submit" class="btn btn-sonic-primary w-100 py-3 rounded-pill fw-bold">Kirim Ulasan</button>
            </div>
        </form>
    </div>
</div>

<style>
    .star-rating { display: flex; flex-direction: row-reverse; justify-content: center; gap: 8px; }
    .star-rating input { display: none; }
    .star-rating label { color: #cbd5e1; cursor: pointer; transition: color 0.2s; }
    .star-rating label:hover, .star-rating label:hover ~ label,
    .star-rating input:checked ~ label { color: #f59e0b; }
    .star-rating input:checked ~ label i::before { content: "\f586"; } /* bi-star-fill icon */
    .animate-fade-in { animation: fadeIn 0.6s ease-out both; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>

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

    const reviewModal = new bootstrap.Modal(document.getElementById('reviewModal'));
    window.openReviewModal = function(concertId, title, bookingId) {
        document.getElementById('reviewConcertId').value = concertId;
        document.getElementById('reviewBookingId').value = bookingId;
        document.getElementById('reviewConcertTitle').innerText = title;
        reviewModal.show();
    }
});
</script>
