<?php
// index.php
require_once 'config/database.php';
require_once 'config/session.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

include 'includes/header.php';

// Auto-update statuses based on current date
$current_date = date('Y-m-d');
$pdo->query("UPDATE concerts SET status = 'expired' WHERE DATE(date_start) < '$current_date' AND status != 'expired'");
$pdo->query("UPDATE concerts SET status = 'available' WHERE DATE(date_start) = '$current_date' AND status = 'upcoming'");

// Get Active Concerts (With Wishlist check)
$user_id = isLoggedIn() ? $_SESSION['user_id'] : 0;
$stmt = $pdo->prepare("
    SELECT c.*, w.id as wishlist_id 
    FROM concerts c 
    LEFT JOIN wishlist w ON c.id = w.concert_id AND w.user_id = ?
    WHERE c.status = 'available' OR c.status = 'upcoming' 
    ORDER BY c.date_start ASC
");
$stmt->execute([$user_id]);
$concerts = $stmt->fetchAll();

// Get Recommended (limit 1 for big hero, next 3 for Vibe Check)
$stmt = $pdo->prepare("
    SELECT c.*, w.id as wishlist_id 
    FROM concerts c 
    LEFT JOIN wishlist w ON c.id = w.concert_id AND w.user_id = ?
    WHERE c.status = 'available' 
    ORDER BY c.created_at DESC LIMIT 4
");
$stmt->execute([$user_id]);
$featured = $stmt->fetchAll();
$hero = $featured[0] ?? null;
$vibe_check = array_slice($featured, 1);
?>

<!-- Hero Section: FEEL THE ELECTRIC BASS (Per Image) -->
<?php if ($hero): ?>
<div class="position-relative overflow-hidden" style="height: 90vh; background: linear-gradient(rgba(15, 23, 42, 0.4), rgba(15, 23, 42, 1)), url('uploads/concert_posters/<?php echo $hero['image']; ?>'); background-size: cover; background-position: center;">
    <div class="container h-100">
        <div class="d-flex flex-column justify-content-center h-100 p-lg-5 text-white animate-fade-in" style="max-width: 650px;">
            <span class="badge bg-accent bg-opacity-20 text-accent px-3 py-2 rounded-pill fw-800 mb-4 ls-tight" style="width: fit-content; font-size: 0.75rem;">NOW TOURING</span>
            <h1 class="display-1 fw-800 mb-4 ls-tight lh-1">FEEL THE <br><span class="text-primary text-uppercase">ELECTRIC</span> BASS</h1>
            <p class="lead mb-5 opacity-75 fw-500">Experience live music like never before. From underground warehouse raves to stadium anthems, get closer to the artists you love.</p>
            <div class="d-flex gap-4">
                <a href="detail.php?id=<?php echo $hero['id']; ?>" class="btn btn-sonic btn-sonic-primary px-5 py-3">Explore Tours</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- VIBE CHECK (Featured Gird per Image) -->
<section class="container py-5 my-5">
    <div class="d-flex justify-content-between align-items-center mb-5 px-lg-5">
        <div>
            <h2 class="fw-800 mb-1 ls-tight display-5 text-uppercase">VIBE CHECK</h2>
            <p class="text-muted mb-0 fw-600">The artists defining the season.</p>
        </div>
        <a href="#" class="text-cyan fw-800 text-decoration-none">View All Artists <i class="bi bi-arrow-right-short ms-1"></i></a>
    </div>

    <div class="row g-4 px-lg-5">
        <?php foreach ($vibe_check as $i => $v): ?>
            <?php if ($i == 0): ?> <!-- Main Large Card -->
            <div class="col-lg-7">
                <div class="event-grid-card h-100" style="background-image: url('uploads/concert_posters/<?php echo $v['image']; ?>');">
                    <div class="event-grid-content p-5">
                        <span class="badge bg-cyan text-deep px-3 py-2 rounded-pill fw-800 mb-3" style="font-size: 0.65rem;">HEADLINER</span>
                        <h2 class="display-4 fw-800 mb-2 ls-tight"><?php echo htmlspecialchars($v['title']); ?></h2>
                        <p class="mb-4 opacity-75">The "<?php echo htmlspecialchars($v['artist']); ?>" tour hits <?php echo htmlspecialchars($v['location']); ?> this weekend.</p>
                        <a href="detail.php?id=<?php echo $v['id']; ?>" class="btn btn-sonic btn-sonic-cyan px-4 py-2">Get Tickets</a>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="col-lg-5 <?php echo $i == 2 ? 'mt-4' : ''; ?>">
                <div class="event-grid-card h-auto" style="height: 230px; background-image: url('uploads/concert_posters/<?php echo $v['image']; ?>');">
                    <div class="event-grid-content p-4">
                        <h4 class="fw-800 mb-1 ls-tight"><?php echo htmlspecialchars($v['title']); ?></h4>
                        <p class="small opacity-50 mb-0"><?php echo htmlspecialchars($v['artist']); ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</section>

<!-- Promotional Banner (Summer Pass per Image) -->
<section class="container py-5">
    <div class="glass-card mb-5 overflow-hidden p-0 border-0" style="background: linear-gradient(135deg, #312e81 0%, #1e1b4b 100%);">
        <div class="row align-items-center g-0">
            <div class="col-lg-6 p-5 p-lg-5 text-white">
                <small class="text-uppercase fw-800 opacity-50 ls-tight mb-3 d-block">Limited Time Offer</small>
                <h1 class="display-4 fw-800 mb-4 ls-tight">EARLY BIRD SUMMER PASS</h1>
                <p class="lead mb-5 opacity-75">Unlock priority access to all Summer Fest val dates and save up to 30%. Exclusive VIP lounge access included for the first 500 members.</p>
                <a href="#" class="btn btn-sonic btn-pink-gradient px-5 py-3">Claim Your Pass</a>
            </div>
            <div class="col-lg-6 text-center d-none d-lg-block">
                <div class="position-relative py-5">
                    <div class="pulse-sphere"></div>
                    <div class="display-1 fw-800 ls-tight mb-0 position-relative z-index-2">30% <span class="d-block fs-3 opacity-50">OFF TODAY</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- UPCOMING GIGS (List View per Image) -->
<section class="container py-5 my-5 pb-5 px-lg-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h2 class="fw-800 ls-tight text-uppercase mb-0">UPCOMING GIGS</h2>
        <div class="d-flex gap-2 flex-wrap justify-content-end">
            <a href="explore.php" class="btn btn-sonic btn-sm btn-sonic-cyan py-2">All Genres</a>
            <?php
            $stmt_genres = $pdo->query("SELECT DISTINCT genre FROM concerts WHERE genre IS NOT NULL AND genre != '' LIMIT 5");
            while($g = $stmt_genres->fetch()) {
                echo '<a href="explore.php?genre='.urlencode($g['genre']).'" class="btn btn-sonic btn-sm btn-sonic-outline py-2">'.htmlspecialchars($g['genre']).'</a>';
            }
            ?>
            <a href="explore.php" class="btn btn-sonic btn-sm btn-sonic-outline py-2 border-0"><i class="bi bi-funnel-fill"></i> Filter</a>
        </div>
    </div>

    <div class="gig-list">
        <?php foreach ($concerts as $c): ?>
        <div class="gig-row px-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-4 flex-grow-1">
                <div class="date-chip border shadow-sm">
                    <div class="month text-muted"><?php echo date('M', strtotime($c['date_start'])); ?></div>
                    <div class="day text-main"><?php echo date('d', strtotime($c['date_start'])); ?></div>
                </div>
                <img src="uploads/concert_posters/<?php echo $c['image']; ?>" class="rounded-3 d-none d-md-block" width="60" height="60" style="object-fit: cover;">
                <div>
                    <h5 class="fw-800 mb-1 ls-tight text-main"><?php echo htmlspecialchars($c['title']); ?></h5>
                    <div class="d-flex gap-3">
                        <small class="text-muted fw-600"><i class="bi bi-geo-alt-fill text-primary"></i> <?php echo htmlspecialchars($c['location']); ?></small>
                        <small class="text-primary fw-700"><i class="bi bi-clock-fill"></i> <?php echo htmlspecialchars($c['time_range'] ?? '-'); ?></small>
                    </div>
                </div>
            </div>
            
            <div class="text-end d-none d-md-block px-4">
                <?php if($c['status'] == 'available'): ?>
                    <span class="text-uppercase fw-800 text-accent small d-block mb-1 opacity-75">LOW AVAILABILITY</span>
                    <h5 class="fw-800 text-main mb-0">From Rp <?php echo number_format(500000, 0, ',', '.'); ?></h5>
                <?php else: ?>
                    <span class="text-uppercase fw-800 text-muted small d-block mb-1 opacity-50">SOLD OUT</span>
                    <h5 class="fw-800 text-muted mb-0">Rp --</h5>
                <?php endif; ?>
            </div>

            <div>
            <div class="d-flex gap-2">
                <?php if($c['status'] == 'available'): ?>
                    <a href="detail.php?id=<?php echo $c['id']; ?>" class="btn btn-sonic btn-sonic-outline py-2 px-4">Book Now</a>
                    <button class="btn btn-sonic btn-sonic-outline py-2 px-3 wishlist-btn <?php echo (isLoggedIn() && isset($c['wishlist_id']) && $c['wishlist_id']) ? 'active' : ''; ?>" 
                            onclick="toggleWishlist(<?php echo $c['id']; ?>, this)">
                        <i class="bi <?php echo (isLoggedIn() && isset($c['wishlist_id']) && $c['wishlist_id']) ? 'bi-heart-fill text-danger' : 'bi-heart'; ?>"></i>
                    </button>
                <?php else: ?>
                    <button class="btn btn-sonic btn-sonic-outline disabled py-2 px-4">Wait List</button>
                <?php endif; ?>
            </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="text-center mt-5">
        <button class="btn btn-sonic btn-sonic-outline px-5 py-3 text-muted border-0">LOAD MORE EVENTS <i class="bi bi-chevron-down ms-2"></i></button>
    </div>
</section>

<style>
.animate-fade-in { animation: fadeIn 1s ease-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.bg-cyan { background: var(--secondary); }
.text-deep { color: var(--bg-deep); }
.bg-accent { background: var(--accent); }
.btn-pink-gradient { background: linear-gradient(135deg, #ec4899 0%, #db2715 100%); color: white; }
.pulse-sphere { position: absolute; top: 50%; left: 50%; translate: -50% -50%; width: 250px; height: 250px; background: var(--primary); border-radius: 50%; filter: blur(60px); opacity: 0.3; animation: pulse 3s infinite alternate; }
@keyframes pulse { from { scale: 0.8; opacity: 0.2; } to { scale: 1.2; opacity: 0.4; } }
</style>

<script>
function toggleWishlist(concertId, btn) {
    if (!<?php echo isLoggedIn() ? 'true' : 'false'; ?>) { window.location.href = 'login.php'; return; }
    const formData = new FormData();
    formData.append('concert_id', concertId);
    fetch('wishlist_action.php', { method: 'POST', body: formData })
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
        } else { alert(data.message); }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
