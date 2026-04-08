<?php
// admin/concerts.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$success = '';
$error = '';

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

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $title = $_POST['title'] ?? '';
    $artist = $_POST['artist'] ?? '';
    $location = $_POST['location'] ?? '';
    $date_start = $_POST['date_start'] ?? '';
    $description = $_POST['description'] ?? '';
    $status = $_POST['status'] ?? 'upcoming';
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

    if ($id) {
        $stmt = $pdo->prepare("UPDATE concerts SET title=?, artist=?, location=?, date_start=?, image=?, description=?, status=? WHERE id=?");
        if ($stmt->execute([$title, $artist, $location, $date_start, $image_name, $description, $status, $id])) {
            $success = 'Konser berhasil diperbarui!';
        }
    } else {
        $stmt = $pdo->prepare("INSERT INTO concerts (title, artist, location, date_start, image, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $artist, $location, $date_start, $image_name, $description, $status])) {
            $success = 'Konser berhasil ditambahkan!';
        }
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

<?php if ($success): ?> 
    <div class="alert alert-success border-0 shadow-sm rounded-4 px-4 py-3 mb-4">
        <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
        <button type="button" class="btn-close float-end" data-bs-dismiss="alert"></button>
    </div> 
<?php endif; ?>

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
                            <small class="text-muted fw-bold x-small text-uppercase ls-tight"><?php echo htmlspecialchars($c['artist']); ?></small>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="small fw-600"><?php echo htmlspecialchars($c['location']); ?></div>
                    <div class="small text-muted"><i class="bi bi-calendar3 me-1"></i> <?php echo date('d M Y, H:i', strtotime($c['date_start'])); ?></div>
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
                    <div class="col-md-6"><label class="form-label fw-bold small">Lokasi</label><input type="text" name="location" class="form-control rounded-3 py-2" value="<?php echo $edit_data['location'] ?? ''; ?>" required></div>
                    <div class="col-md-6"><label class="form-label fw-bold small">Waktu Mulai</label><input type="datetime-local" name="date_start" class="form-control rounded-3 py-2" value="<?php echo $edit_data['date_start'] ? date('Y-m-d\TH:i', strtotime($edit_data['date_start'])) : ''; ?>" required></div>
                    <div class="col-md-12"><label class="form-label fw-bold small">Poster Konser</label><input type="file" name="image" class="form-control rounded-3 py-2" accept="image/*"></div>
                    <div class="col-md-12"><label class="form-label fw-bold small">Deskripsi</label><textarea name="description" class="form-control rounded-3" rows="3"><?php echo $edit_data['description'] ?? ''; ?></textarea></div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Status</label>
                        <select name="status" class="form-select rounded-3 py-2">
                            <option value="upcoming" <?php echo ($edit_data['status'] ?? '') === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                            <option value="available" <?php echo ($edit_data['status'] ?? '') === 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="expired" <?php echo ($edit_data['status'] ?? '') === 'expired' ? 'selected' : ''; ?>>Expired</option>
                        </select>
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

<?php if ($edit_data): ?>
<script> var modal = new bootstrap.Modal(document.getElementById('concertModal')); modal.show(); </script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
