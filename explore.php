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

// Auto-update statuses based on current date
$current_date = date('Y-m-d');
$pdo->query("UPDATE concerts SET status = 'expired' WHERE DATE(date_start) < '$current_date' AND status != 'expired'");
$pdo->query("UPDATE concerts SET status = 'available' WHERE DATE(date_start) = '$current_date' AND status = 'upcoming'");

// Get All Available Concerts with optional search and genre filter
$query = "
    SELECT c.*, w.id as wishlist_id 
    FROM concerts c 
    LEFT JOIN wishlist w ON c.id = w.concert_id AND w.user_id = ?
    WHERE (c.status = 'available' OR c.status = 'upcoming')
";
$params = [$user_id];

if ($search) {
    $query .= " AND (title LIKE ? OR artist LIKE ? OR location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($genre) {
    $query .= " AND genre = ?";
    $params[] = $genre;
}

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
                        <?php
                        $stmt_genres = $pdo->query("SELECT DISTINCT genre FROM concerts WHERE genre IS NOT NULL AND genre != ''");
                        while($g = $stmt_genres->fetch()) {
                            $selected = ($genre == $g['genre']) ? 'selected' : '';
                            echo "<option value=\"".htmlspecialchars($g['genre'])."\" $selected>".htmlspecialchars($g['genre'])."</option>";
                        }
                        ?>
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
                    <div class="position-absolute top-0 end-0 m-3 d-flex flex-column gap-2">
                        <span class="badge bg-white text-primary border-0 rounded-pill px-3 py-2 fw-800 shadow-sm small" style="font-size: 0.65rem;"><?php echo strtoupper($c['status']); ?></span>
                        <button class="btn btn-white rounded-circle p-0 d-flex align-items-center justify-content-center shadow-sm wishlist-btn <?php echo $c['wishlist_id'] ? 'active' : ''; ?>" 
                                style="width: 32px; height: 32px;" 
                                onclick="toggleWishlist(<?php echo $c['id']; ?>, this)">
                            <i class="bi <?php echo $c['wishlist_id'] ? 'bi-heart-fill text-danger' : 'bi-heart'; ?>"></i>
                        </button>
                    </div>
                </div>
                <div class="p-4 d-flex flex-column h-100">
                    <h6 class="text-primary fw-800 mb-1 small text-uppercase ls-tight"><?php echo htmlspecialchars($c['artist']); ?></h6>
                    <h5 class="fw-800 mb-3 text-main" style="font-size: 1rem;"><?php echo htmlspecialchars($c['title']); ?></h5>
                    <div class="d-flex flex-column gap-1 text-muted small mb-4">
                        <div><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?php echo htmlspecialchars($c['location']); ?></div>
                        <div><i class="bi bi-clock-fill text-primary me-1"></i> <?php echo htmlspecialchars($c['time_range'] ?? '-'); ?></div>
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

<script>
function toggleWishlist(concertId, btn) {
    const formData = new FormData();
    formData.append('concert_id', concertId);
    
    fetch('wishlist_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            const icon = btn.querySelector('i');
            if (data.action === 'added') {
                icon.classList.remove('bi-heart');
                icon.classList.add('bi-heart-fill', 'text-danger');
            } else {
                icon.classList.remove('bi-heart-fill', 'text-danger');
                icon.classList.add('bi-heart');
            }
        } else {
            alert(data.message);
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
