<?php
// admin/tickets.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$concert_id = $_GET['concert_id'] ?? null;
if (!$concert_id) { redirect('concerts.php'); }

$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();
if (!$concert) { redirect('concerts.php'); }

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $category_name = $_POST['category_name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;

    if ($id) {
        $stmt = $pdo->prepare("UPDATE ticket_categories SET category_name=?, price=?, stock=? WHERE id=?");
        $stmt->execute([$category_name, $price, $stock, $id]);
        $msg = 'Kategori tiket diperbarui!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO ticket_categories (concert_id, category_name, price, stock) VALUES (?, ?, ?, ?)");
        $stmt->execute([$concert_id, $category_name, $price, $stock]);
        $msg = 'Kategori tiket baru ditambahkan!';
    }
    header("Location: tickets.php?concert_id=$concert_id&success=" . urlencode($msg));
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM ticket_categories WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: tickets.php?concert_id=$concert_id&success=" . urlencode('Kategori tiket dihapus!'));
    exit;
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM ticket_categories WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch();
}

$stmt = $pdo->prepare("SELECT * FROM ticket_categories WHERE concert_id = ? ORDER BY price DESC");
$stmt->execute([$concert_id]);
$categories = $stmt->fetchAll();
?>

<?php
include '../includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="concerts.php" class="text-decoration-none text-primary">Events</a></li>
        <li class="breadcrumb-item active fw-bold text-white"><?php echo htmlspecialchars($concert['title']); ?></li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="fw-800 mb-1 text-white text-uppercase ls-tight">Tiket & Inventori</h2>
        <p class="text-muted mb-0 small fw-600">Atur kategori, harga, dan ketersediaan stok tiket.</p>
    </div>
    <button class="btn btn-premium btn-premium-primary" data-bs-toggle="modal" data-bs-target="#ticketModal">
        <i class="bi bi-plus-lg me-2"></i> Tambah Kategori
    </button>
</div>

<!-- Notif Modal -->
<div class="modal fade" id="notifModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-body p-5 text-center">
                <?php if ($success): ?>
                    <div class="stat-icon-wrapper bg-emerald-light mx-auto mb-4" style="width: 80px; height: 80px;">
                        <i class="bi bi-check-lg display-6 text-success"></i>
                    </div>
                    <h4 class="fw-800 text-main mb-2">Berhasil!</h4>
                    <p class="text-muted small mb-4"><?php echo htmlspecialchars($success); ?></p>
                <?php elseif ($error): ?>
                    <div class="stat-icon-wrapper bg-rose-light mx-auto mb-4" style="width: 80px; height: 80px;">
                        <i class="bi bi-exclamation-triangle display-6 text-danger"></i>
                    </div>
                    <h4 class="fw-800 text-main mb-2">Opss!</h4>
                    <p class="text-muted small mb-4"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <button type="button" class="btn btn-primary w-100 py-3 rounded-pill fw-bold" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <?php foreach ($categories as $cat): ?>
    <div class="col-md-4">
        <div class="glass-card p-4 h-100 d-flex flex-column border-glass">
            <div class="mb-3">
                <h5 class="fw-800 mb-1"><?php echo htmlspecialchars($cat['category_name']); ?></h5>
                <div class="h4 fw-800 text-primary mb-0">Rp <?php echo number_format($cat['price'], 0, ',', '.'); ?></div>
            </div>
            <div class="d-flex align-items-center gap-3 mb-4 bg-white bg-opacity-5 p-3 rounded-4 border-glass">
                <div class="stat-icon-wrapper bg-indigo-light"><i class="bi bi-box-seam"></i></div>
                <div>
                    <small class="text-muted d-block lh-1">Stok Tersedia</small>
                    <span class="fw-bold fs-5"><?php echo $cat['stock']; ?></span>
                </div>
            </div>
            <div class="mt-auto pt-3 border-top border-white border-opacity-10 d-flex gap-2">
                <a href="tickets.php?concert_id=<?php echo $concert_id; ?>&edit=<?php echo $cat['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline flex-fill py-2 fw-bold">Edit Detail</a>
                <a href="tickets.php?concert_id=<?php echo $concert_id; ?>&delete=<?php echo $cat['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline text-danger border-danger border-opacity-25 px-3" onclick="return confirm('Hapus kategori ini?')"><i class="bi bi-trash"></i></a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="modal fade" id="ticketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg" style="border-radius: 24px;" method="POST">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-800 mb-0">Konfigurasi Tiket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="id" value="<?php echo $edit_data['id'] ?? ''; ?>">
                <div class="mb-3"><label class="form-label fw-bold small">Nama Kategori</label><input type="text" name="category_name" class="form-control rounded-3 py-2" value="<?php echo $edit_data['category_name'] ?? ''; ?>" required placeholder="VIP, Regular, etc."></div>
                <div class="mb-3"><label class="form-label fw-bold small">Harga Tiket (Rp)</label><input type="number" name="price" class="form-control rounded-3 py-2" value="<?php echo $edit_data['price'] ?? ''; ?>" required></div>
                <div class="mb-3"><label class="form-label fw-bold small">Kapasitas / Stok</label><input type="number" name="stock" class="form-control rounded-3 py-2" value="<?php echo $edit_data['stock'] ?? ''; ?>" required></div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-light px-4 rounded-pill fw-bold" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-5 rounded-pill fw-bold">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<?php if ($success || $error): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('notifModal')); 
    modal.show(); 
});
</script>
<?php endif; ?>

<?php if ($edit_data): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('ticketModal')); 
    modal.show(); 
});
</script>
<?php endif; ?>


