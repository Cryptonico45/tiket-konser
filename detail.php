<?php
// detail.php
require_once 'config/database.php';
require_once 'config/session.php';

$id = $_GET['id'] ?? null;
if (!$id) { redirect('index.php'); }

$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
$stmt->execute([$id]);
$concert = $stmt->fetch();

if (!$concert) { redirect('index.php'); }

$stmt = $pdo->prepare("SELECT * FROM ticket_categories WHERE concert_id = ? ORDER BY price ASC");
$stmt->execute([$id]);
$categories = $stmt->fetchAll();

// Get Reviews & Rating (Wrapped in try-catch to avoid 500 error if table not created yet)
$reviews = [];
$avg_rating = 0;
$review_count = 0;

try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name 
        FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.concert_id = ? 
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$id]);
    $reviews = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews WHERE concert_id = ?");
    $stmt->execute([$id]);
    $rating_data = $stmt->fetch();
    $avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
    $review_count = $rating_data['count'];

    // Check if in wishlist
    $is_in_wishlist = false;
    if (isLoggedIn()) {
        $stmt_w = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND concert_id = ?");
        $stmt_w->execute([$_SESSION['user_id'], $id]);
        $is_in_wishlist = (bool)$stmt_w->fetch();
    }
} catch (PDOException $e) {
    // Gracefully handle missing table
}

// Handle Booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $category_id = $_POST['category_id'];
    $quantity = $_POST['quantity'];
    
    $stmt = $pdo->prepare("SELECT price, stock FROM ticket_categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $cat = $stmt->fetch();

    if ($cat && $cat['stock'] >= $quantity) {
        $total_price = $cat['price'] * $quantity;
        $user_id = $_SESSION['user_id'];

        $pdo->beginTransaction();
        try {
            // Set expiration to 24 hours from now
            $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            $stmt = $pdo->prepare("INSERT INTO bookings (user_id, total_price, status, expires_at) VALUES (?, ?, 'pending', ?)");
            $stmt->execute([$user_id, $total_price, $expires_at]);
            $booking_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO booking_details (booking_id, category_id, quantity, price_per_unit) VALUES (?, ?, ?, ?)");
            $stmt->execute([$booking_id, $category_id, $quantity, $cat['price']]);

            $stmt = $pdo->prepare("UPDATE ticket_categories SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$quantity, $category_id]);

            $pdo->commit();
            redirect("checkout.php?booking_id=$booking_id");
        } catch (Exception $e) { $pdo->rollBack(); $error = "Gagal memproses pesanan: " . $e->getMessage(); }
    } else { $error = "Stok tiket tidak mencukupi!"; }
}

include 'includes/header.php'; 
?>

<div class="container py-5">
    <div class="row g-5">
        <div class="col-md-5">
            <div class="position-sticky" style="top: 120px;">
                <div class="event-poster-wrapper position-relative">
                    <img src="uploads/concert_posters/<?php echo $concert['image']; ?>" class="w-100 rounded-5 shadow-lg mb-4" style="height: 600px; object-fit: cover;">
                    <div class="poster-overlay"></div>
                </div>
                <div class="glass-card shadow-lg p-4 border-glass mb-4">
                    <div class="row g-4">
                        <div class="col-6 border-end">
                            <small class="text-muted d-block fw-bold small text-uppercase ls-tight mb-1">Tanggal</small>
                            <span class="fw-800 text-main"><?php echo date('d F Y', strtotime($concert['date_start'])); ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block fw-bold small text-uppercase ls-tight mb-1">Waktu</small>
                            <span class="fw-800 text-main"><?php echo htmlspecialchars($concert['time_range'] ?? '-'); ?> WIB</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="mb-5">
                <span class="badge bg-primary bg-opacity-20 text-primary fw-800 px-3 py-2 rounded-pill mb-3 ls-tight">TIKET TERSEDIA</span>
                <h1 class="display-3 fw-800 text-main mb-3 ls-tight"><?php echo htmlspecialchars($concert['title']); ?></h1>
                
                <div class="d-flex flex-wrap align-items-center gap-4 text-muted mb-5">
                    <div class="d-flex align-items-center gap-2"><i class="bi bi-person-circle text-primary"></i> <span class="fw-bold text-main opacity-75"><?php echo htmlspecialchars($concert['artist']); ?></span></div>
                    <?php if (!empty($concert['genre'])): ?>
                        <div class="d-flex align-items-center gap-2"><i class="bi bi-music-note-beamed text-accent"></i> <span class="fw-bold text-main opacity-75"><?php echo htmlspecialchars($concert['genre']); ?></span></div>
                    <?php endif; ?>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-star-fill text-warning"></i> 
                        <span class="fw-bold text-main opacity-75"><?php echo $avg_rating; ?> (<?php echo $review_count; ?> ulasan)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2"><i class="bi bi-geo-alt-fill text-secondary"></i> <span class="fw-bold text-main opacity-75"><?php echo htmlspecialchars($concert['location']); ?></span></div>
                </div>

                <div class="glass-card shadow-sm p-4 mb-5 border-glass">
                    <h6 class="fw-800 text-uppercase small text-primary mb-3 ls-tight">Deskripsi Konser</h6>
                    <p class="lead text-main mb-0" style="font-size: 1.1rem; line-height: 1.8;"><?php echo nl2br(htmlspecialchars($concert['description'])); ?></p>
                </div>
            </div>

            <h5 class="fw-800 mb-4 text-main text-uppercase ls-tight">Kategori Tiket</h5>
            <form method="POST">
                <div class="row g-3 mb-5">
                    <?php foreach ($categories as $cat): ?>
                    <div class="col-12">
                        <label class="w-100">
                            <input type="radio" name="category_id" value="<?php echo $cat['id']; ?>" class="btn-check" required <?php echo $cat['stock'] <= 0 ? 'disabled' : ''; ?>>
                            <div class="glass-card p-4 border shadow-sm w-100 d-flex justify-content-between align-items-center category-selector">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="fw-800 text-main mb-0 fs-5"><?php echo htmlspecialchars($cat['category_name']); ?></h6>
                                        <?php if($cat['stock'] < 20 && $cat['stock'] > 0): ?>
                                            <span class="badge bg-rose-light text-accent x-small fw-800 px-2 py-1 rounded-pill" style="font-size: 0.6rem;">STOK TERBATAS</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted fw-700"><?php echo $cat['stock'] > 0 ? $cat['stock'] . ' Tiket Tersedia' : 'HABIS TERJUAL'; ?></small>
                                </div>
                                <div class="text-end">
                                    <h4 class="fw-800 text-gradient-primary mb-0">IDR <?php echo number_format($cat['price'], 0, ',', '.'); ?></h4>
                                </div>
                            </div>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="glass-card shadow-lg p-4 border-0">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <label class="small fw-800 text-primary opacity-75 mb-2 d-block ls-tight">JUMLAH TIKET</label>
                            <input type="number" name="quantity" class="form-control form-control-lg bg-light border-0 text-main rounded-4 fw-800" value="1" min="1" required>
                        </div>
                        <div class="col-md-8 text-end">
                            <div class="d-flex gap-2 justify-content-end align-items-center">
                                <?php if (isLoggedIn()): ?>
                                    <button type="submit" class="btn btn-sonic-primary btn-lg px-5 py-3 mt-md-0 mt-3 flex-grow-1">Pesan Tiket Sekarang</button>
                                    <button type="button" class="btn btn-sonic-outline btn-lg px-3 py-3 mt-md-0 mt-3 wishlist-btn-detail <?php echo (isset($is_in_wishlist) && $is_in_wishlist) ? 'active' : ''; ?>" onclick="toggleWishlistDetail(<?php echo $id; ?>, this)">
                                        <i class="bi <?php echo (isset($is_in_wishlist) && $is_in_wishlist) ? 'bi-heart-fill text-danger' : 'bi-heart'; ?>"></i>
                                    </button>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-sonic-outline btn-lg px-5 py-3 mt-md-0 mt-3 w-100 w-md-auto">Login untuk Melanjutkan</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <?php if (!empty($reviews)): ?>
            <div class="mt-5 pt-5">
                <h5 class="fw-800 mb-4 text-main text-uppercase ls-tight">Ulasan Penonton</h5>
                <?php foreach ($reviews as $rv): ?>
                <div class="glass-card p-4 border-0 mb-3 shadow-sm">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar bg-indigo-light text-primary rounded-circle text-center fw-bold" style="width: 32px; height: 32px; line-height: 32px; font-size: 0.75rem;">
                                <?php echo strtoupper(substr($rv['user_name'] ?? 'U', 0, 1)); ?>
                            </div>
                            <span class="fw-800 text-main small"><?php echo htmlspecialchars($rv['user_name']); ?></span>
                        </div>
                        <div class="text-warning small" style="font-size: 0.7rem;">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <i class="bi <?php echo $i <= $rv['rating'] ? 'bi-star-fill' : 'bi-star'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <p class="text-main small mb-2 fw-600 lh-base">"<?php echo nl2br(htmlspecialchars($rv['comment'])); ?>"</p>
                    <small class="text-muted x-small d-block mb-3"><?php echo date('d M Y', strtotime($rv['created_at'])); ?></small>

                    <?php if (!empty($rv['admin_reply'])): ?>
                        <div class="admin-reply-box bg-light p-3 rounded-4 mt-2 border-start border-primary border-4">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="bi bi-reply-fill text-primary"></i>
                                <span class="fw-800 text-primary small" style="font-size: 0.7rem;">BALASAN ADMIN</span>
                            </div>
                            <p class="text-main x-small mb-1 fw-bold"><?php echo nl2br(htmlspecialchars($rv['admin_reply'])); ?></p>
                            <small class="text-muted x-small"><?php echo date('d M Y', strtotime($rv['replied_at'])); ?></small>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.category-selector { transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1); cursor: pointer; background: rgba(255,255,255,0.02); }
.category-selector:hover { background: rgba(255,255,255,0.05); transform: translateX(10px); }
.btn-check:checked + .category-selector { border-color: var(--primary); background: rgba(139, 92, 246, 0.1); box-shadow: 0 0 30px rgba(139, 92, 246, 0.2); }
.btn-check:disabled + .category-selector { opacity: 0.3; cursor: not-allowed; grayscale: 1; }
.event-poster-wrapper { overflow: hidden; border-radius: 40px; }
.poster-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15,23,42,0) 60%, rgba(15,23,42,0.8) 100%); pointer-events: none; }
.wishlist-btn-detail { width: 60px; height: 60px; border-radius: 20px !important; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; transition: all 0.3s; }
.wishlist-btn-detail:hover { transform: scale(1.05); }
.wishlist-btn-detail.active { background: rgba(225, 29, 72, 0.1); border-color: #e11d48; }
</style>

<script>
function toggleWishlistDetail(concertId, btn) {
    const formData = new FormData();
    formData.append('concert_id', concertId);
    
    fetch('wishlist_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            const icon = btn.querySelector('i');
            if (data.action === 'added') {
                icon.classList.remove('bi-heart');
                icon.classList.add('bi-heart-fill', 'text-danger');
                btn.classList.add('active');
            } else {
                icon.classList.remove('bi-heart-fill', 'text-danger');
                icon.classList.add('bi-heart');
                btn.classList.remove('active');
            }
        } else {
            alert(data.message);
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
