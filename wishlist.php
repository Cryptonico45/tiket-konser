<?php
// wishlist.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$isDashboard = true;
$pageTitle = "Wishlist Saya";

$stmt = $pdo->prepare("
    SELECT c.* 
    FROM wishlist w 
    JOIN concerts c ON w.concert_id = c.id 
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$user_id]);
$wishlist = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4 animate-up">
    <?php if (empty($wishlist)): ?>
        <div class="col-12 text-center py-5">
            <div class="bg-indigo-light text-primary mx-auto mb-4 rounded-circle d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                <i class="bi bi-heart display-6"></i>
            </div>
            <h4 class="fw-800 text-main">Wishlist Kosong</h4>
            <p class="text-muted">Simpan konser yang ingin Anda tonton ke sini.</p>
            <a href="explore.php" class="btn btn-sonic-primary px-5 py-3 mt-3">Jelajahi Konser</a>
        </div>
    <?php else: ?>
        <?php foreach($wishlist as $c): ?>
        <div class="col-md-4 col-lg-3">
            <div class="glass-card border-0 shadow-sm overflow-hidden h-100 position-relative">
                <button class="btn btn-white rounded-circle p-0 position-absolute top-0 end-0 m-3 shadow-sm" 
                        style="width: 32px; height: 32px; z-index: 2;" 
                        onclick="removeFromWishlist(<?php echo $c['id']; ?>, this)">
                    <i class="bi bi-heart-fill text-danger"></i>
                </button>
                <div class="position-relative" style="height: 180px;">
                    <img src="uploads/concert_posters/<?php echo $c['image']; ?>" class="w-100 h-100 object-fit-cover">
                </div>
                <div class="p-4 d-flex flex-column h-100">
                    <h5 class="fw-800 mb-2 text-main" style="font-size: 1rem;"><?php echo htmlspecialchars($c['title']); ?></h5>
                    <div class="small text-muted mb-4"><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?php echo htmlspecialchars($c['location']); ?></div>
                    <div class="mt-auto">
                        <a href="detail.php?id=<?php echo $c['id']; ?>" class="btn btn-sonic-primary w-100 py-2 small">Detail Konser</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function removeFromWishlist(concertId, btn) {
    if(!confirm('Hapus dari wishlist?')) return;
    
    const formData = new FormData();
    formData.append('concert_id', concertId);
    
    fetch('wishlist_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success' && data.action === 'removed') {
            btn.closest('.col-md-4').remove();
            if(document.querySelectorAll('.col-md-4').length === 0) {
                location.reload();
            }
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
