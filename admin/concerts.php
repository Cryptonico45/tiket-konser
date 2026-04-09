<?php
// admin/concerts.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Auto-update statuses based on current date
$current_date = date('Y-m-d');
$pdo->query("UPDATE concerts SET status = 'expired' WHERE DATE(date_start) < '$current_date' AND status != 'expired'");
$pdo->query("UPDATE concerts SET status = 'available' WHERE DATE(date_start) = '$current_date' AND status = 'upcoming'");

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT image FROM concerts WHERE id = ?");
    $stmt->execute([$id]);
    $concert = $stmt->fetch();
    if ($concert && $concert['image'] && file_exists('../uploads/concert_posters/' . $concert['image'])) {
        unlink('../uploads/concert_posters/' . $concert['image']);
    }
    $stmt = $pdo->prepare("DELETE FROM concerts WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success = 'Konser berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus konser.';
    }
}

// Handle Close Concert (Manual Expire)
if (isset($_GET['close'])) {
    $id = $_GET['close'];
    try {
        // Cek Pembayaran Pending
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM bookings b 
            JOIN booking_details bd ON b.id = bd.booking_id 
            JOIN ticket_categories tc ON bd.category_id = tc.id 
            WHERE tc.concert_id = ? AND b.status = 'waiting_validation'
        ");
        $stmt->execute([$id]);
        $pending = $stmt->fetchColumn();

        if ($pending > 0) {
            header("Location: concerts.php?error=" . urlencode("Gagal menutup! Masih ada $pending pembayaran yang perlu divalidasi lebih dulu."));
            exit;
        }

        $stmt = $pdo->prepare("UPDATE concerts SET status = 'expired' WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: concerts.php?success=" . urlencode('Konser telah ditutup!'));
        exit;
    } catch (PDOException $e) {
        $error = "Gagal menutup konser: " . $e->getMessage();
    }
}

// Handle Open Concert (Reactivate)
if (isset($_GET['open'])) {
    $id = $_GET['open'];
    try {
        $stmt = $pdo->prepare("SELECT date_start FROM concerts WHERE id = ?");
        $stmt->execute([$id]);
        $c = $stmt->fetch();
        
        if ($c) {
            $today = date('Y-m-d');
            $selected_date = date('Y-m-d', strtotime($c['date_start']));
            $status = ($selected_date < $today) ? 'expired' : (($selected_date == $today) ? 'available' : 'upcoming');
            
            $stmt = $pdo->prepare("UPDATE concerts SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            header("Location: concerts.php?success=" . urlencode('Konser telah diaktifkan kembali!'));
            exit;
        }
    } catch (PDOException $e) {
        $error = "Gagal mengaktifkan kembali: " . $e->getMessage();
    }
}

// Handle Add/Edit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $id = $_POST['id'] ?? '';
            $title = $_POST['title'] ?? '';
            $artist = $_POST['artist'] ?? '';
            $location = $_POST['location'] ?? '';
            $date_start = $_POST['date_start'] ?? '';
            $description = $_POST['description'] ?? '';
            $genre = $_POST['genre'] ?? '';
            $time_range = $_POST['time_range'] ?? '';
            $image_name = $_POST['existing_image'] ?? '';

            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                $filename = $_FILES['image']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                if (in_array($ext, $allowed)) {
                    $new_name = uniqid() . '.' . $ext;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/concert_posters/' . $new_name)) {
                        if ($image_name && file_exists('../uploads/concert_posters/' . $image_name)) {
                            unlink('../uploads/concert_posters/' . $image_name);
                        }
                        $image_name = $new_name;
                    }
                }
            }

            // Auto determine status based on date_start
            $today = date('Y-m-d');
            $selected_date = date('Y-m-d', strtotime($date_start));
            
            if ($selected_date < $today) {
                $status = 'expired';
            } elseif ($selected_date == $today) {
                $status = 'available';
            } else {
                $status = 'upcoming';
            }

            if ($id) {
                $stmt = $pdo->prepare("UPDATE concerts SET title=?, artist=?, location=?, date_start=?, image=?, description=?, genre=?, time_range=?, status=? WHERE id=?");
                $stmt->execute([$title, $artist, $location, $date_start, $image_name, $description, $genre, $time_range, $status, $id]);
                $success_msg = 'Konser berhasil diperbarui!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO concerts (title, artist, location, date_start, image, description, genre, time_range, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $artist, $location, $date_start, $image_name, $description, $genre, $time_range, $status]);
                $success_msg = 'Konser berhasil ditambahkan!';
            }
            
            header("Location: concerts.php?success=" . urlencode($success_msg));
            exit;
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }

$edit_data = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch();
}

$stmt = $pdo->query("SELECT * FROM concerts ORDER BY date_start DESC");
$concerts = $stmt->fetchAll();
?>

<?php
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="fw-800 mb-1 text-main text-uppercase ls-tight">Manajemen Konser</h2>
        <p class="text-muted mb-0 small fw-600">Kelola daftar event, artis, dan jadwal konser Anda.</p>
    </div>
    <button class="btn btn-premium btn-premium-primary" data-bs-toggle="modal" data-bs-target="#concertModal">
        <i class="bi bi-plus-lg me-2"></i> Tambah Event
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
                <th>Event</th>
                <th>Lokasi & Jadwal</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($concerts as $c): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <img src="../uploads/concert_posters/<?php echo $c['image']; ?>" class="rounded-4 shadow-sm border" style="width: 50px; height: 50px; object-fit: cover;">
                        <div>
                            <div class="fw-bold text-main"><?php echo htmlspecialchars($c['title']); ?></div>
                            <div class="d-flex gap-2 align-items-center">
                                <small class="text-muted fw-bold x-small text-uppercase ls-tight"><?php echo htmlspecialchars($c['artist']); ?></small>
                                <span class="badge rounded-pill bg-light text-dark x-small fw-700 border"><?php echo htmlspecialchars($c['genre'] ?? 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="small fw-600"><?php echo htmlspecialchars($c['location']); ?></div>
                    <div class="small text-muted mb-1"><i class="bi bi-calendar3 me-1"></i> <?php echo date('d M Y', strtotime($c['date_start'])); ?></div>
                    <div class="small text-primary fw-600"><i class="bi bi-clock me-1"></i> <?php echo htmlspecialchars($c['time_range'] ?? '-'); ?></div>
                </td>
                <td>
                    <?php if ($c['status'] === 'available'): ?>
                        <span class="badge-soft badge-soft-success">Live</span>
                    <?php elseif ($c['status'] === 'upcoming'): ?>
                        <span class="badge-soft badge-soft-warning">Upcoming</span>
                    <?php else: ?>
                        <span class="badge-soft badge-soft-danger">Closed</span>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <div class="d-flex justify-content-end gap-2">
                        <a href="tickets.php?concert_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0" title="Kelola Tiket"><i class="bi bi-ticket-perforated"></i></a>
                        <?php if ($c['status'] !== 'expired'): ?>
                            <a href="concerts.php?close=<?php echo $c['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-warning" title="Tutup Konser" onclick="return confirm('Tutup/hentikan penjualan tiket untuk konser ini?')"><i class="bi bi-slash-circle"></i></a>
                        <?php else: ?>
                            <a href="concerts.php?open=<?php echo $c['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-success" title="Buka Kembali" onclick="return confirm('Aktifkan kembali konser ini?')"><i class="bi bi-play-circle"></i></a>
                        <?php endif; ?>
                        <a href="concerts.php?edit=<?php echo $c['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                        <a href="concerts.php?delete=<?php echo $c['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-danger" onclick="return confirm('Hapus konser ini?')"><i class="bi bi-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="concertModal" tabindex="-1" aria-hidden="true" <?php if ($edit_data) echo 'data-bs-show="true"'; ?>>
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg" style="border-radius: 24px;" method="POST" enctype="multipart/form-data">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-800 mb-0"><?php echo $edit_data ? 'Perbarui Event' : 'Tambah Event Baru'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="id" value="<?php echo $edit_data['id'] ?? ''; ?>">
                <input type="hidden" name="existing_image" value="<?php echo $edit_data['image'] ?? ''; ?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-bold small">Judul Konser</label><input type="text" name="title" class="form-control rounded-3 py-2" value="<?php echo $edit_data['title'] ?? ''; ?>" required></div>
                    <div class="col-md-6"><label class="form-label fw-bold small">Nama Artis</label><input type="text" name="artist" class="form-control rounded-3 py-2" value="<?php echo $edit_data['artist'] ?? ''; ?>" required></div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Genre</label>
                        <select name="genre" class="form-select rounded-3 py-2" required>
                            <option value="">Pilih Genre</option>
                            <?php 
                            $genres = ['Pop', 'Rock', 'Electronic', 'Jazz', 'Hip Hop', 'Indie', 'R&B', 'Metal', 'K-Pop', 'Dangdut'];
                            foreach($genres as $g): ?>
                                <option value="<?php echo $g; ?>" <?php echo ($edit_data['genre'] ?? '') == $g ? 'selected' : ''; ?>><?php echo $g; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label fw-bold small">Lokasi</label><input type="text" name="location" class="form-control rounded-3 py-2" value="<?php echo $edit_data['location'] ?? ''; ?>" required></div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Jam Operasional</label>
                        <input type="text" name="time_range" class="form-control rounded-3 py-2" placeholder="contoh: 19:00 - 22:00" value="<?php echo $edit_data['time_range'] ?? ''; ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Waktu Mulai (Tanggal)</label>
                        <input type="datetime-local" name="date_start" class="form-control rounded-3 py-2" 
                               <?php echo !$edit_data ? 'min="'.date('Y-m-d\TH:i').'"' : ''; ?> 
                               value="<?php echo $edit_data['date_start'] ? date('Y-m-d\TH:i', strtotime($edit_data['date_start'])) : ''; ?>" required>
                    </div>
                    <div class="col-md-12"><label class="form-label fw-bold small">Poster Konser</label><input type="file" name="image" class="form-control rounded-3 py-2" accept="image/*"></div>
                    <div class="col-md-12"><label class="form-label fw-bold small">Deskripsi</label><textarea name="description" class="form-control rounded-3" rows="3"><?php echo $edit_data['description'] ?? ''; ?></textarea></div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Status</label>
                        <input type="text" class="form-control rounded-3 py-2 bg-light text-muted" value="Ototmatis Berdasarkan Tanggal" readonly disabled>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-light px-4 rounded-pill fw-bold" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-5 rounded-pill fw-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<?php if ($edit_data): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('concertModal')); 
    modal.show(); 
});
</script>
<?php endif; ?>

<?php if ($success || $error): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('notifModal')); 
    modal.show(); 
});
</script>
<?php endif; ?>
