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

<div class="row g-5">
    <div class="col-md-5">
        <div class="position-sticky" style="top: 100px;">
            <img src="uploads/concert_posters/<?php echo $concert['image']; ?>" class="w-100 rounded-5 shadow-lg mb-4" style="height: 600px; object-fit: cover;">
            <div class="glass-card p-4 border-0 bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-indigo-light p-3 rounded-4"><i class="bi bi-calendar3 fs-4 text-primary"></i></div>
                    <div>
                        <small class="text-muted d-block fw-bold small">WAKTU PERTUNJUKAN</small>
                        <span class="fw-800 text-dark"><?php echo date('d F Y, H:i', strtotime($concert['date_start'])); ?> WIB</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="mb-5">
            <span class="badge bg-indigo-light text-primary fw-800 px-3 py-2 rounded-pill mb-3">TICKET AVAILABLE</span>
            <h1 class="display-4 fw-800 text-slate-800 mb-3"><?php echo htmlspecialchars($concert['title']); ?></h1>
            <div class="d-flex align-items-center gap-4 text-muted mb-4">
                <div class="d-flex align-items-center gap-2"><i class="bi bi-person-circle"></i> <span class="fw-bold"><?php echo htmlspecialchars($concert['artist']); ?></span></div>
                <div class="d-flex align-items-center gap-2"><i class="bi bi-geo-alt-fill"></i> <span class="fw-bold"><?php echo htmlspecialchars($concert['location']); ?></span></div>
            </div>
            <p class="lead text-slate-500 mb-5"><?php echo nl2br(htmlspecialchars($concert['description'])); ?></p>
        </div>

        <h5 class="fw-800 mb-4">Pilih Kategori Tiket</h5>
        <form method="POST">
            <div class="row g-3 mb-5">
                <?php foreach ($categories as $cat): ?>
                <div class="col-12">
                    <label class="w-100">
                        <input type="radio" name="category_id" value="<?php echo $cat['id']; ?>" class="btn-check" required <?php echo $cat['stock'] <= 0 ? 'disabled' : ''; ?>>
                        <div class="glass-card p-4 border-2 shadow-none w-100 d-flex justify-content-between align-items-center category-selector bg-white">
                            <div>
                                <h6 class="fw-800 mb-1"><?php echo htmlspecialchars($cat['category_name']); ?></h6>
                                <small class="text-muted fw-bold"><?php echo $cat['stock']; ?> tiket tersedia</small>
                            </div>
                            <div class="text-end">
                                <h5 class="fw-800 text-primary mb-0">Rp <?php echo number_format($cat['price'], 0, ',', '.'); ?></h5>
                            </div>
                        </div>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="glass-card p-4 border-0 bg-dark text-white rounded-5 shadow-lg">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <label class="small fw-bold opacity-50 mb-2 d-block">JUMLAH TIKET</label>
                        <input type="number" name="quantity" class="form-control form-control-lg bg-white bg-opacity-10 border-0 text-white rounded-4" value="1" min="1" required>
                    </div>
                    <div class="col-md-8 text-end">
                        <?php if (isLoggedIn()): ?>
                            <button type="submit" class="btn btn-premium btn-premium-primary btn-lg px-5 py-3 mt-md-0 mt-3">Pesan Sekarang</button>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-premium btn-premium-primary btn-lg px-5 py-3 mt-md-0 mt-3">Login untuk Membeli</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.category-selector { transition: all 0.2s; border: 2px solid #f1f5f9; cursor: pointer; }
.btn-check:checked + .category-selector { border-color: var(--primary); background: #f5f3ff !important; }
.btn-check:disabled + .category-selector { opacity: 0.5; cursor: not-allowed; }
</style>

<?php include 'includes/footer.php'; ?>
