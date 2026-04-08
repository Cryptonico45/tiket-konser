<?php
// explore.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$isDashboard = true;
$pageTitle = "Jelajahi Konser";

$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';

// Get All Available Concerts with optional search and genre filter
$query = "SELECT * FROM concerts WHERE status = 'available' OR status = 'upcoming'";
$params = [];

if ($search) {
    $query .= " AND (title LIKE ? OR artist LIKE ? OR location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Note: If you have a genre column in concerts table, uncomment this
// if ($genre) {
//     $query .= " AND genre = ?";
//     $params[] = $genre;
// }

$query .= " ORDER BY date_start ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$concerts = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4 mb-5 animate-up">
    <div class="col-12">
        <div class="glass-card p-4 border-0 shadow-sm">
            <form action="explore.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                        <input type="text" name="search" class="form-control ps-5" placeholder="Cari artis, konser, atau lokasi..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="genre" class="form-select">
                        <option value="">Semua Genre</option>
                        <option value="Pop" <?php echo $genre == 'Pop' ? 'selected' : ''; ?>>Pop</option>
                        <option value="Rock" <?php echo $genre == 'Rock' ? 'selected' : ''; ?>>Rock</option>
                        <option value="Electronic" <?php echo $genre == 'Electronic' ? 'selected' : ''; ?>>Electronic</option>
                        <option value="Jazz" <?php echo $genre == 'Jazz' ? 'selected' : ''; ?>>Jazz</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sonic-primary w-100 py-2">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="explore.php" class="btn btn-link text-muted text-decoration-none small">Reset</a>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row g-4 animate-up" style="animation-delay: 0.1s;">
    <?php if (empty($concerts)): ?>
        <div class="col-12 text-center py-5">
            <div class="bg-indigo-light text-primary mx-auto mb-4 rounded-circle d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                <i class="bi bi-search display-6"></i>
            </div>
            <h4 class="fw-800 text-main">Konser Tidak Ditemukan</h4>
            <p class="text-muted">Coba gunakan kata kunci atau filter lain.</p>
        </div>
    <?php else: ?>
        <?php foreach($concerts as $c): ?>
        <div class="col-md-4 col-lg-3">
            <div class="glass-card border-0 shadow-sm overflow-hidden h-100">
                <div class="position-relative" style="height: 200px;">
                    <img src="uploads/concert_posters/<?php echo $c['image']; ?>" class="w-100 h-100 object-fit-cover">
                    <div class="position-absolute top-0 end-0 m-3">
                        <span class="badge bg-white text-primary border-0 rounded-pill px-3 py-2 fw-800 shadow-sm small" style="font-size: 0.65rem;"><?php echo strtoupper($c['status']); ?></span>
                    </div>
                </div>
                <div class="p-4 d-flex flex-column h-100">
                    <h6 class="text-primary fw-800 mb-1 small text-uppercase ls-tight"><?php echo htmlspecialchars($c['artist']); ?></h6>
                    <h5 class="fw-800 mb-3 text-main" style="font-size: 1rem;"><?php echo htmlspecialchars($c['title']); ?></h5>
                    <div class="d-flex align-items-center gap-2 text-muted small mb-4">
                        <i class="bi bi-geo-alt-fill text-danger"></i> <?php echo htmlspecialchars($c['location']); ?>
                    </div>
                    <div class="mt-auto">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted small">Tgl Event</span>
                            <span class="fw-700 text-main small"><?php echo date('d M Y', strtotime($c['date_start'])); ?></span>
                        </div>
                        <a href="detail.php?id=<?php echo $c['id']; ?>" class="btn btn-sonic-primary w-100 py-2 small">Pesan Tiket</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
