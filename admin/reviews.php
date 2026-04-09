<?php
// admin/reviews.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) { redirect('../login.php'); }

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Handle Admin Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_review'])) {
    $review_id = $_POST['review_id'];
    $reply = trim($_POST['reply_text']);
    
    try {
        $stmt = $pdo->prepare("UPDATE reviews SET admin_reply = ?, replied_at = NOW() WHERE id = ?");
        $stmt->execute([$reply, $review_id]);
        header("Location: reviews.php?success=" . urlencode('Balasan berhasil dikirim!'));
        exit;
    } catch (PDOException $e) {
        $error = "Gagal membalas: " . $e->getMessage();
    }
}

// Get All Reviews
$reviews = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, u.name as user_name, c.title as concert_title, c.image
        FROM reviews r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN concerts c ON r.concert_id = c.id
        ORDER BY r.created_at DESC
    ");
    $reviews = $stmt->fetchAll();
} catch (PDOException $e) {}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="fw-800 mb-1 text-main text-uppercase ls-tight">Ulasan Penonton</h2>
        <p class="text-muted mb-0 small fw-600">Dengarkan apa kata penggemar tentang event Anda.</p>
    </div>
</div>

<?php if ($success): ?> <div class="alert bg-emerald-light text-success border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"><i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?></div> <?php endif; ?>
<?php if ($error): ?> <div class="alert bg-rose-light text-danger border-0 rounded-4 px-4 py-3 mb-4 small fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?></div> <?php endif; ?>

<div class="row g-4">
    <?php foreach ($reviews as $r): ?>
    <div class="col-md-6 col-lg-4">
        <div class="glass-card h-100 border-0 shadow-sm p-4 d-flex flex-column">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="avatar bg-indigo-light text-primary rounded-circle text-center fw-bold" style="width: 45px; height: 45px; line-height: 45px;">
                    <?php echo strtoupper(substr($r['user_name'] ?? 'U', 0, 1)); ?>
                </div>
                <div>
                    <h6 class="fw-800 mb-0 small"><?php echo htmlspecialchars($r['user_name'] ?? 'Guest'); ?></h6>
                    <small class="text-muted mb-0" style="font-size: 0.7rem;"><?php echo date('d M Y, H:i', strtotime($r['created_at'])); ?></small>
                </div>
            </div>

            <div class="mb-3">
                <div class="text-warning mb-1" style="font-size: 0.8rem;">
                    <?php for($i=1; $i<=5; $i++): ?>
                        <i class="bi bi-star<?php echo $i <= $r['rating'] ? '-fill' : ''; ?>"></i>
                    <?php endfor; ?>
                </div>
                <p class="text-main small mb-3 italic">"<?php echo htmlspecialchars($r['comment']); ?>"</p>
                
                <div class="d-flex align-items-center gap-2 bg-light p-2 rounded-3">
                    <img src="../uploads/concert_posters/<?php echo $r['image']; ?>" style="width: 30px; height: 30px;" class="rounded object-fit-cover">
                    <span class="x-small fw-800 text-muted text-truncate"><?php echo htmlspecialchars($r['concert_title']); ?></span>
                </div>
            </div>

            <div class="mt-auto">
                <hr class="opacity-10 mb-3">
                <?php if ($r['admin_reply']): ?>
                    <div class="bg-indigo-light p-3 rounded-4 position-relative">
                        <small class="fw-800 text-primary d-block mb-1" style="font-size: 0.65rem;">BALASAN ADMIN:</small>
                        <p class="x-small text-main mb-0 lh-base"><?php echo htmlspecialchars($r['admin_reply']); ?></p>
                        <small class="text-muted d-block mt-1" style="font-size: 0.6rem;"><?php echo date('d M Y', strtotime($r['replied_at'])); ?></small>
                        <button class="btn btn-sm p-0 position-absolute top-0 end-0 m-3 text-muted" onclick="openReplyModal(<?php echo $r['id']; ?>, '<?php echo addslashes($r['admin_reply']); ?>')"><i class="bi bi-pencil-square"></i></button>
                    </div>
                <?php else: ?>
                    <button class="btn btn-primary w-100 rounded-pill py-2 small fw-bold" onclick="openReplyModal(<?php echo $r['id']; ?>)">
                        <i class="bi bi-reply-fill me-1"></i> Balas Ulasan
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($reviews)): ?>
        <div class="col-12 text-center py-5">
            <div class="text-muted opacity-25 mb-3"><i class="bi bi-chat-left-dots display-1"></i></div>
            <h5 class="fw-800 text-muted">Belum ada ulasan masuk.</h5>
        </div>
    <?php endif; ?>
</div>

<!-- Reply Modal -->
<div class="modal fade" id="replyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-body p-5">
                <h4 class="fw-800 mb-4 ls-tight">Balas Ulasan</h4>
                <input type="hidden" name="review_id" id="replyReviewId">
                <div class="mb-4">
                    <label class="form-label small fw-bold text-uppercase ls-tight">Pesan Balasan</label>
                    <textarea name="reply_text" id="replyText" class="form-control rounded-4 p-3 bg-light border-0" rows="4" placeholder="Tulis balasan Anda di sini..." required></textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light w-100 py-3 rounded-pill fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="reply_review" class="btn btn-primary w-100 py-3 rounded-pill fw-bold">Kirim Balasan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openReplyModal(id, currentReply = '') {
    document.getElementById('replyReviewId').value = id;
    document.getElementById('replyText').value = currentReply;
    new bootstrap.Modal(document.getElementById('replyModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
