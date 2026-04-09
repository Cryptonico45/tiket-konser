<?php
// admin/promos.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM promos WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: promos.php?success=" . urlencode('Kode promo telah dihapus!'));
        exit;
    } catch (PDOException $e) {
        $error = "Gagal menghapus: " . $e->getMessage();
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = $_POST['id'] ?? '';
        $code = strtoupper(trim($_POST['code']));
        $discount_type = $_POST['discount_type'];
        $discount_value = $_POST['discount_value'];
        $max_usage = !empty($_POST['max_usage']) ? $_POST['max_usage'] : null;
        $expires_at = $_POST['expires_at'];

        if ($id) {
            $stmt = $pdo->prepare("UPDATE promos SET code=?, discount_type=?, discount_value=?, max_usage=?, expires_at=? WHERE id=?");
            $stmt->execute([$code, $discount_type, $discount_value, $max_usage, $expires_at, $id]);
            $promo_id = $id;
            $msg = 'Promo berhasil diperbarui!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO promos (code, discount_type, discount_value, max_usage, expires_at) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$code, $discount_type, $discount_value, $max_usage, $expires_at]);
            $promo_id = $pdo->lastInsertId();
            $msg = 'Promo baru berhasil ditambahkan!';
        }

        // Handle Concert Restrictions
        $pdo->prepare("DELETE FROM promo_concerts WHERE promo_id = ?")->execute([$promo_id]);
        if (isset($_POST['target_type']) && $_POST['target_type'] === 'specific' && !empty($_POST['concert_ids'])) {
            $stmt = $pdo->prepare("INSERT INTO promo_concerts (promo_id, concert_id) VALUES (?, ?)");
            foreach ($_POST['concert_ids'] as $cid) {
                $stmt->execute([$promo_id, $cid]);
            }
        }
        
        header("Location: promos.php?success=" . urlencode($msg));
        exit;
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}

$edit_data = null;
// Get Edit Data
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM promos WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch();
}

// Get restricted concerts
try {
    if (isset($_GET['edit']) && $edit_data) {
        $stmt = $pdo->prepare("SELECT concert_id FROM promo_concerts WHERE promo_id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_data['concert_ids'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($edit_data) {
        $edit_data['concert_ids'] = [];
    }
} catch (PDOException $e) {}

// Get All Concerts for targeting
$all_concerts = [];
try {
    $stmt = $pdo->query("SELECT id, title FROM concerts WHERE status != 'expired' ORDER BY title ASC");
    $all_concerts = $stmt->fetchAll();
} catch (PDOException $e) {}

$promos = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, 
        (SELECT COUNT(*) FROM promo_concerts pc WHERE pc.promo_id = p.id) as restricted_count
        FROM promos p 
        ORDER BY p.created_at DESC
    ");
    $promos = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fallback if promo_concerts table missing
    try {
        $stmt = $pdo->query("SELECT *, 0 as restricted_count FROM promos ORDER BY created_at DESC");
        $promos = $stmt->fetchAll();
    } catch (PDOException $e2) {}
}

// Get all concerts for the picker
try {
    $stmt = $pdo->query("SELECT id, title, artist, image FROM concerts WHERE status != 'expired' ORDER BY title ASC");
    $picker_concerts = $stmt->fetchAll();
} catch (PDOException $e) { $picker_concerts = []; }

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="fw-800 mb-1 text-main text-uppercase ls-tight">Manajemen Promo</h2>
        <p class="text-muted mb-0 small fw-600">Buat dan kelola voucher diskon untuk pelanggan.</p>
    </div>
    <button class="btn btn-premium btn-premium-primary" data-bs-toggle="modal" data-bs-target="#promoModal">
        <i class="bi bi-tag-fill me-2"></i> Tambah Promo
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

<div class="table-custom-wrapper">
    <table class="table table-custom mb-0 align-middle">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tipe Diskon</th>
                <th>Nilai</th>
                <th>Target</th>
                <th>Penggunaan</th>
                <th>Kadaluarsa</th>
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($promos as $p): ?>
            <tr>
                <td><span class="badge bg-indigo-light text-primary fw-800 px-3 py-2 fs-6"><?php echo htmlspecialchars($p['code']); ?></span></td>
                <td><span class="text-capitalize fw-bold"><?php echo $p['discount_type']; ?></span></td>
                <td class="fw-800 text-main">
                    <?php echo $p['discount_type'] === 'percentage' ? $p['discount_value'].'%' : 'Rp '.number_format($p['discount_value'], 0, ',', '.'); ?>
                </td>
                <td>
                    <?php if ($p['restricted_count'] > 0): ?>
                        <span class="badge bg-amber-light text-warning fw-800 px-2 py-1" style="font-size: 0.65rem;">
                            <i class="bi bi-geo-fill"></i> <?php echo $p['restricted_count']; ?> KONSER
                        </span>
                    <?php else: ?>
                        <span class="badge bg-emerald-light text-success fw-800 px-2 py-1" style="font-size: 0.65rem;">
                            <i class="bi bi-globe"></i> GLOBAL
                        </span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="small fw-bold"><?php echo $p['used_count']; ?> / <?php echo $p['max_usage'] ?? '∞'; ?></div>
                    <div class="progress mt-1" style="height: 4px; width: 100px;">
                        <?php 
                        $pct = $p['max_usage'] ? ($p['used_count'] / $p['max_usage']) * 100 : 0;
                        ?>
                        <div class="progress-bar bg-primary" style="width: <?php echo $pct; ?>%"></div>
                    </div>
                </td>
                <td>
                    <div class="small fw-600 <?php echo strtotime($p['expires_at']) < time() ? 'text-danger' : 'text-muted'; ?>">
                        <?php echo date('d M Y', strtotime($p['expires_at'])); ?>
                    </div>
                </td>
                <td class="text-end">
                    <div class="d-flex justify-content-end gap-2">
                        <a href="promos.php?edit=<?php echo $p['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-primary"><i class="bi bi-pencil-square"></i></a>
                        <a href="promos.php?delete=<?php echo $p['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-danger" onclick="return confirm('Hapus promo ini?')"><i class="bi bi-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Promo Modal (Dynamic Side-by-Side) -->
<div class="modal fade" id="promoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" id="promoModalDialog">
        <form class="modal-content border-0 shadow-lg" style="border-radius: 28px;" method="POST">
            <div class="row g-0">
                <!-- Left Side: Main Form -->
                <div class="col-lg-12" id="promoFormSide">
                    <div class="p-5">
                        <h4 class="fw-800 mb-4"><?php echo $edit_data ? 'Perbarui Promo' : 'Buat Promo Baru'; ?></h4>
                        <input type="hidden" name="id" value="<?php echo $edit_data['id'] ?? ''; ?>">
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-uppercase ls-tight">Kode Voucher</label>
                            <input type="text" name="code" class="form-control form-control-lg rounded-4 fw-800 text-uppercase bg-light border-0" placeholder="CONTOH: SONIC2024" value="<?php echo $edit_data['code'] ?? ''; ?>" required>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <label class="form-label fw-bold small">Tipe Diskon</label>
                                <select name="discount_type" class="form-select rounded-4 py-3 bg-light border-0 fw-600" required>
                                    <option value="percentage" <?php echo ($edit_data['discount_type'] ?? '') == 'percentage' ? 'selected' : ''; ?>>Persentase (%)</option>
                                    <option value="fixed" <?php echo ($edit_data['discount_type'] ?? '') == 'fixed' ? 'selected' : ''; ?>>Potongan (Rp)</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small">Nilai Diskon</label>
                                <input type="number" name="discount_value" class="form-control rounded-4 py-3 bg-light border-0 fw-800" value="<?php echo $edit_data['discount_value'] ?? ''; ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <label class="form-label fw-bold small">Kuota Pakai</label>
                                <input type="number" name="max_usage" class="form-control rounded-4 py-3 bg-light border-0 fw-800" placeholder="Unlimited" value="<?php echo $edit_data['max_usage'] ?? ''; ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small">Kadaluarsa</label>
                                <input type="date" name="expires_at" class="form-control rounded-4 py-3 bg-light border-0 fw-800" value="<?php echo isset($edit_data['expires_at']) ? date('Y-m-d', strtotime($edit_data['expires_at'])) : ''; ?>" required>
                            </div>
                        </div>

                        <div class="mb-4 pt-3 border-top">
                            <label class="form-label fw-bold small">Target Jangkauan</label>
                            <div class="d-flex flex-column gap-3 mt-2">
                                <label class="target-option-card p-3 rounded-4 border-2 d-block cursor-pointer">
                                    <input type="radio" name="target_type" value="all" id="targetAll" <?php echo empty($edit_data['concert_ids']) ? 'checked' : ''; ?> onchange="toggleConcertPanel()" class="d-none">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon bg-emerald-light rounded-circle text-center" style="width: 40px; height: 40px; line-height: 40px;"><i class="bi bi-globe"></i></div>
                                        <div>
                                            <div class="fw-800 text-main small">Semua Konser (Global)</div>
                                            <div class="x-small text-muted">Berlaku untuk seluruh inventori tiket.</div>
                                        </div>
                                    </div>
                                </label>
                                <label class="target-option-card p-3 rounded-4 border-2 d-block cursor-pointer">
                                    <input type="radio" name="target_type" value="specific" id="targetSpecific" <?php echo !empty($edit_data['concert_ids']) ? 'checked' : ''; ?> onchange="toggleConcertPanel()" class="d-none">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon bg-indigo-light rounded-circle text-center" style="width: 40px; height: 40px; line-height: 40px;"><i class="bi bi-geo-fill"></i></div>
                                        <div>
                                            <div class="fw-800 text-main small">Pilih Konser Spesifik</div>
                                            <div class="x-small text-muted">Batasi promo pada event pilihan Anda.</div>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-light w-100 py-3 rounded-pill fw-bold" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold">Simpan Promo</button>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Concert Picker -->
                <div class="col-lg-7 bg-light overflow-auto border-start" id="concertPickerSide" style="opacity: 0; display: none; transition: opacity 0.4s ease;">
                    <div class="p-5">
                        <h5 class="fw-800 mb-4 d-flex justify-content-between">
                            Katalog Target Konser
                            <span class="badge bg-primary rounded-pill small px-3 py-2 fw-800" id="selectedCountBadge">0 Terpilih</span>
                        </h5>
                        <div class="row g-3" id="concertPickerGrid">
                            <?php foreach($picker_concerts as $pc): ?>
                            <div class="col-md-6">
                                <div class="concert-pick-card p-2 rounded-4 border-2 bg-white" 
                                     data-id="<?php echo $pc['id']; ?>" 
                                     data-title="<?php echo htmlspecialchars($pc['title']); ?>"
                                     onclick="toggleConcertSelection(this)">
                                    <img src="../uploads/concert_posters/<?php echo $pc['image']; ?>" class="w-100 rounded-3 mb-2 object-fit-cover" style="height: 140px;">
                                    <div class="px-1">
                                        <h6 class="fw-800 small mb-0 text-truncate text-main"><?php echo htmlspecialchars($pc['title']); ?></h6>
                                        <p class="text-muted x-small mb-0 text-truncate"><?php echo htmlspecialchars($pc['artist']); ?></p>
                                    </div>
                                    <div class="selection-indicator bg-primary text-white"><i class="bi bi-check-lg"></i></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <!-- Hidden Inputs Area -->
                        <div id="hiddenConcertInputs">
                            <?php foreach($edit_data['concert_ids'] ?? [] as $cid): ?>
                                <input type="hidden" name="concert_ids[]" value="<?php echo $cid; ?>">
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
#promoModalDialog { transition: max-width 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
#promoFormSide { transition: all 0.4s ease; }
#concertPickerSide { transition: all 0.4s ease; }

.concert-pick-card { cursor: pointer; transition: all 0.2s; border: 2px solid transparent; position: relative; box-shadow: 0 4px 15px rgba(0,0,0,0.02); }
.concert-pick-card:hover { border-color: #cbd5e1; transform: translateY(-3px); }
.concert-pick-card.selected { border-color: var(--primary); background: rgba(139, 92, 246, 0.05) !important; box-shadow: 0 10px 20px rgba(139, 92, 246, 0.1); }
.selection-indicator { position: absolute; top: 12px; right: 12px; width: 24px; height: 24px; line-height: 24px; text-align: center; border-radius: 50%; opacity: 0; transform: scale(0.5); transition: all 0.2s; }
.concert-pick-card.selected .selection-indicator { opacity: 1; transform: scale(1); }

.target-option-card { border: 2px solid #f1f5f9; background: white; transition: all 0.2s; }
.target-option-card:hover { border-color: #e2e8f0; }
input[type="radio"]:checked + .icon + div .text-main,
input[type="radio"]:checked + div .text-main { color: var(--primary); }
.target-option-card:has(input:checked) { border-color: var(--primary); background: rgba(139, 92, 246, 0.02); }
</style>

<?php include '../includes/footer.php'; ?>

<script>
let selectedConcerts = <?php echo json_encode($edit_data['concert_ids'] ?? []); ?>;

document.addEventListener('DOMContentLoaded', function() {
    updateConcertUI();
    toggleConcertPanel(); // Set initial state
    
    <?php if ($success || $error): ?>
        var modalNotif = new bootstrap.Modal(document.getElementById('notifModal')); 
        modalNotif.show(); 
    <?php endif; ?>

    <?php if ($edit_data): ?>
        var modalPromo = new bootstrap.Modal(document.getElementById('promoModal')); 
        modalPromo.show(); 
    <?php endif; ?>

    // CLEAN URL (Remove ?success= or ?edit= after processing)
    if (window.history.replaceState) {
        const url = window.location.protocol + "//" + window.location.host + window.location.pathname;
        window.history.replaceState({path: url}, '', url);
    }
});

function toggleConcertSelection(card) {
    const id = card.getAttribute('data-id').toString();
    const index = selectedConcerts.indexOf(id);
    
    if (index === -1) {
        selectedConcerts.push(id);
    } else {
        selectedConcerts.splice(index, 1);
    }
    updateConcertUI();
}

function updateConcertUI() {
    // Update cards visual
    document.querySelectorAll('.concert-pick-card').forEach(card => {
        const id = card.getAttribute('data-id').toString();
        card.classList.toggle('selected', selectedConcerts.includes(id));
    });

    // Update hidden inputs and Badge
    const inputWrapper = document.getElementById('hiddenConcertInputs');
    const badge = document.getElementById('selectedCountBadge');
    
    inputWrapper.innerHTML = '';
    selectedConcerts.forEach(id => {
        inputWrapper.innerHTML += `<input type="hidden" name="concert_ids[]" value="${id}">`;
    });
    
    badge.innerText = `${selectedConcerts.length} Terpilih`;
}

function toggleConcertPanel() {
    const isSpecific = document.getElementById('targetSpecific').checked;
    const dialog = document.getElementById('promoModalDialog');
    const formSide = document.getElementById('promoFormSide');
    const sidePanel = document.getElementById('concertPickerSide');
    
    if (isSpecific) {
        dialog.classList.add('modal-xl');
        formSide.classList.remove('col-lg-12');
        formSide.classList.add('col-lg-5');
        
        // Match the animation timing
        sidePanel.style.display = 'block';
        setTimeout(() => {
            sidePanel.style.opacity = '1';
        }, 50);
    } else {
        sidePanel.style.opacity = '0';
        setTimeout(() => {
            sidePanel.style.display = 'none';
            dialog.classList.remove('modal-xl');
            formSide.classList.add('col-lg-12');
            formSide.classList.remove('col-lg-5');
        }, 300);
    }
}
</script>
