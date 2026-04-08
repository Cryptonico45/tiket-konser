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
                <div class="glass-card shadow-lg p-4 border-glass">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-indigo-light p-3 rounded-4"><i class="bi bi-calendar3 fs-4 text-primary"></i></div>
                        <div>
                            <small class="text-muted d-block fw-bold small text-uppercase ls-tight">Jadwal Event</small>
                            <span class="fw-800 text-main fs-5"><?php echo date('d F Y, H:i', strtotime($concert['date_start'])); ?> WIB</span>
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
                            <?php if (isLoggedIn()): ?>
                                <button type="submit" class="btn btn-sonic-primary btn-lg px-5 py-3 mt-md-0 mt-3 w-100 w-md-auto">Pesan Tiket Sekarang</button>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-sonic-outline btn-lg px-5 py-3 mt-md-0 mt-3 w-100 w-md-auto">Login untuk Melanjutkan</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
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
</style>

<?php include 'includes/footer.php'; ?>
