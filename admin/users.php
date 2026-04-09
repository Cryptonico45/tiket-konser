<?php
// admin/users.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$success = '';
$error = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = $_POST['user_id'] ?? '';
    
    // Prevent admin from blocking/deleting themselves
    if ($user_id == $_SESSION['user_id'] && in_array($action, ['toggle_status', 'delete', 'update'])) {
        $error = "Anda tidak dapat memodifikasi akun Anda sendiri melalui manajemen user!";
    } else {
        if ($action === 'create' || $action === 'update') {
            $name = $_POST['name'];
            $email = $_POST['email'];
            $role = $_POST['role'];
            $password = $_POST['password'] ?? '';

            if ($action === 'create') {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, 'active')");
                if ($stmt->execute([$name, $email, $hashed, $role])) { $success = "User berhasil ditambahkan!"; }
            } else {
                if (!empty($password)) {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, password=? WHERE id=?");
                    if ($stmt->execute([$name, $email, $role, $hashed, $user_id])) { $success = "User & Password diperbarui!"; }
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?");
                    if ($stmt->execute([$name, $email, $role, $user_id])) { $success = "User updated!"; }
                }
            }
        } elseif ($action === 'toggle_status') {
            $new_status = $_POST['new_status'];
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $user_id])) { $success = "Status user diperbarui!"; }
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$user_id])) { $success = "User berhasil dihapus!"; }
        }
    }
}

$edit_user = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_user = $stmt->fetch();
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="fw-800 mb-1 text-main text-uppercase ls-tight">Manajemen Pengguna</h2>
        <p class="text-muted mb-0 small fw-600">Kelola seluruh hak akses dan status keaktifan user dalam platform.</p>
    </div>
    <button class="btn btn-premium btn-premium-primary" data-bs-toggle="modal" data-bs-target="#userModal">
        <i class="bi bi-person-plus me-2"></i> Tambah User
    </button>
</div>

<?php if ($success): ?> <div class="alert alert-success border-0 shadow-sm rounded-4 px-4 py-3 mb-4"><?php echo $success; ?></div> <?php endif; ?>
<?php if ($error): ?> <div class="alert alert-danger border-0 shadow-sm rounded-4 px-4 py-3 mb-4"><?php echo $error; ?></div> <?php endif; ?>

<div class="table-custom-wrapper">
    <table class="table table-custom mb-0 align-middle">
        <thead>
            <tr>
                <th>Profile</th>
                <th>Role</th>
                <th>Status Akun</th>
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($u['name']); ?>&background=6366f1&color=fff" class="rounded-4 border shadow-sm" width="45">
                        <div>
                            <div class="fw-bold text-main"><?php echo htmlspecialchars($u['name']); ?></div>
                            <small class="text-muted small fw-bold x-small text-uppercase ls-tight"><?php echo htmlspecialchars($u['email']); ?></small>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="badge <?php echo $u['role'] === 'admin' ? 'bg-indigo-light text-primary' : 'bg-light text-muted'; ?> px-3 py-2 rounded-pill fw-bold" style="font-size: 0.65rem;">
                        <i class="bi bi-shield-fill me-1"></i> <?php echo strtoupper($u['role']); ?>
                    </span>
                </td>
                <td>
                    <?php if ($u['status'] === 'active'): ?>
                        <span class="badge-soft badge-soft-success">Active</span>
                    <?php else: ?>
                        <span class="badge-soft badge-soft-danger">Blocked</span>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <div class="d-flex justify-content-end gap-2">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <input type="hidden" name="action" value="toggle_status">
                            <?php if ($u['status'] === 'active'): ?>
                                <input type="hidden" name="new_status" value="blocked">
                                <button type="submit" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0" title="Blokir"><i class="bi bi-person-x-fill text-danger"></i></button>
                            <?php else: ?>
                                <input type="hidden" name="new_status" value="active">
                                <button type="submit" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0" title="Aktifkan"><i class="bi bi-person-check-fill text-success"></i></button>
                            <?php endif; ?>
                        </form>
                        <a href="users.php?edit=<?php echo $u['id']; ?>" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus user ini secara permanen?')">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-sm btn-sonic btn-sonic-outline p-2 px-3 border-0 text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Dynamic Modal for Create/Edit -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true" <?php if ($edit_user) echo 'data-bs-show="true"'; ?>>
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg" style="border-radius: 30px;" method="POST">
            <div class="modal-header border-0 px-4 pt-4">
                <h5 class="fw-800 mb-0"><?php echo $edit_user ? 'Perbarui Data User' : 'Daftarkan User Baru'; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="action" value="<?php echo $edit_user ? 'update' : 'create'; ?>">
                <input type="hidden" name="user_id" value="<?php echo $edit_user['id'] ?? ''; ?>">
                
                <div class="mb-3">
                    <label class="form-label fw-bold small">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control rounded-3 py-2" value="<?php echo $edit_user['name'] ?? ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Email</label>
                    <input type="email" name="email" class="form-control rounded-3 py-2" value="<?php echo $edit_user['email'] ?? ''; ?>" required>
                </div>
                <div class="row mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold small">Role</label>
                        <select name="role" class="form-select rounded-3 py-2">
                            <option value="user" <?php echo ($edit_user['role'] ?? '') === 'user' ? 'selected' : ''; ?>>User / Customer</option>
                            <option value="admin" <?php echo ($edit_user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold small">Password <?php echo $edit_user ? '<span class="text-muted fw-normal">(Kosongkan jika tidak ingin ganti)</span>' : ''; ?></label>
                    <input type="password" name="password" class="form-control rounded-3 py-2" <?php echo $edit_user ? '' : 'required'; ?> placeholder="••••••••">
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-light px-4 rounded-pill fw-bold" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-5 rounded-pill fw-bold">Simpan User</button>
            </div>
        </form>
    </div>
</div>

<?php if ($edit_user): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('userModal'));
    modal.show();
});
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
