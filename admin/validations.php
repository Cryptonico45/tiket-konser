<?php
// admin/validations.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$success = '';
$error = '';

if (isset($_POST['action'])) {
    $booking_id = $_POST['booking_id'];
    if ($_POST['action'] === 'approve') {
        $qr_code_data = 'TKT-' . strtoupper(bin2hex(random_bytes(8)));
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'paid', qr_code_data = ? WHERE id = ?");
        if ($stmt->execute([$qr_code_data, $booking_id])) { $success = 'Pembayaran disetujui!'; }
    } elseif ($_POST['action'] === 'reject') {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT bd.category_id, bd.quantity FROM booking_details bd WHERE bd.booking_id = ?");
            $stmt->execute([$booking_id]);
            $details = $stmt->fetch();
            if ($details) {
                $stmt = $pdo->prepare("UPDATE ticket_categories SET stock = stock + ? WHERE id = ?");
                $stmt->execute([$details['quantity'], $details['category_id']]);
            }
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$booking_id]);
            $pdo->commit();
            $success = 'Pembayaran ditolak & stok dikembalikan.';
        } catch (Exception $e) { $pdo->rollBack(); $error = 'Gagal menolak.'; }
    }
}

$stmt = $pdo->query("
    SELECT b.*, u.name as user_name, u.email as user_email, p.proof_file, c.title as concert_title, tc.category_name, bd.quantity
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN payments p ON b.id = p.booking_id
    JOIN booking_details bd ON b.id = bd.booking_id
    JOIN ticket_categories tc ON bd.category_id = tc.id
    JOIN concerts c ON tc.concert_id = c.id
    WHERE b.status = 'waiting_validation'
    ORDER BY p.uploaded_at ASC
");
$validations = $stmt->fetchAll();
?>

<?php
include '../includes/header.php';
?>
    <div class="mb-4">
        <h2 class="fw-800 mb-1 text-main text-uppercase ls-tight">Validasi Pembayaran</h2>
        <p class="text-muted mb-0 small fw-600">Verifikasi bukti transfer dari pembeli tiket.</p>
    </div>

    <?php if ($success): ?> <div class="alert alert-success border-0 shadow-sm rounded-4 px-4 py-3 mb-4"><i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?></div> <?php endif; ?>

    <div class="table-custom-wrapper">
        <table class="table table-custom mb-0 align-middle">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Detail Pesanan</th>
                    <th>Total</th>
                    <th>Bukti</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($validations as $v): ?>
                <tr>
                    <td>
                        <div class="fw-bold text-main"><?php echo htmlspecialchars($v['user_name']); ?></div>
                        <small class="text-muted small fw-bold x-small text-uppercase ls-tight"><?php echo htmlspecialchars($v['user_email']); ?></small>
                    </td>
                    <td>
                        <div class="small fw-bold text-main"><?php echo htmlspecialchars($v['concert_title']); ?></div>
                        <span class="badge bg-light text-primary small text-uppercase" style="font-size: 0.65rem;"><?php echo htmlspecialchars($v['category_name']); ?> x <?php echo $v['quantity']; ?></span>
                    </td>
                    <td><div class="fw-800 text-primary">Rp <?php echo number_format($v['total_price'], 0, ',', '.'); ?></div></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-sonic btn-sonic-outline border-0 fw-bold px-3 py-2" onclick="showProofModal(<?php echo htmlspecialchars(json_encode($v)); ?>)">
                            <i class="bi bi-image me-1"></i> Lihat
                        </button>
                    </td>
                    <td class="text-end">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="booking_id" value="<?php echo $v['id']; ?>">
                            <button type="submit" name="action" value="approve" class="btn btn-sm btn-sonic btn-sonic-primary rounded-pill px-4 fw-bold">Approve</button>
                            <button type="submit" name="action" value="reject" class="btn btn-sm btn-sonic btn-sonic-outline text-danger border-danger border-opacity-25 rounded-pill px-4 ms-1" onclick="return confirm('Tolak pembayaran ini?')">Reject</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($validations)): ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted"><i class="bi bi-check-circle-fill display-5 d-block mb-3 text-success opacity-50"></i><span class="fw-800 text-uppercase ls-tight">All payments validated.</span></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Unified Modal -->
<div class="modal fade" id="proofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-800 mb-0" id="modalTitle">Verifikasi Bukti Transfer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-7 text-center">
                        <div class="bg-light rounded-4 p-2 d-flex align-items-center justify-content-center" style="min-height: 400px; border: 2px dashed #cbd5e1;">
                            <a id="modalImgLink" href="#" target="_blank"><img id="modalImg" src="" class="img-fluid rounded-4 shadow-sm border" style="max-height: 500px; cursor: zoom-in;"></a>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="glass-card p-4 h-100">
                            <h6 class="fw-800 mb-4 text-muted small text-uppercase ls-tight">Informasi Transaksi</h6>
                            <div class="mb-3"><small class="text-muted d-block lh-1 mb-1 fw-bold x-small uppercase">Pelanggan</small><span id="modalUser" class="fw-bold text-main fs-5"></span></div>
                            <div class="mb-3"><small class="text-muted d-block lh-1 mb-1 fw-bold x-small uppercase">Konser</small><span id="modalConcert" class="fw-bold text-main fs-5"></span></div>
                            <div class="mb-3"><small class="text-muted d-block lh-1 mb-1 fw-bold x-small uppercase">Tiket</small><span id="modalTicket" class="fw-bold text-main fs-5"></span></div>
                            <hr class="my-4 opacity-10">
                            <div class="mb-0"><small class="text-muted d-block lh-1 mb-1">Total Pembayaran</small><h3 id="modalPrice" class="fw-800 text-primary mb-0"></h3></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showProofModal(data) {
    document.getElementById('modalTitle').innerText = 'Bukti Transfer - #' + (data.id).toString().padStart(5, '0');
    document.getElementById('modalImg').src = '../uploads/bukti_transfer/' + data.proof_file;
    document.getElementById('modalImgLink').href = '../uploads/bukti_transfer/' + data.proof_file;
    document.getElementById('modalUser').innerText = data.user_name;
    document.getElementById('modalConcert').innerText = data.concert_title;
    document.getElementById('modalTicket').innerText = data.category_name + ' x ' + data.quantity;
    document.getElementById('modalPrice').innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(data.total_price);
    new bootstrap.Modal(document.getElementById('proofModal')).show();
}
</script>
</body>
</html>
