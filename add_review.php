<?php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('history.php');
}

$user_id = $_SESSION['user_id'];
$concert_id = $_POST['concert_id'];
$booking_id = $_POST['booking_id'];
$rating = $_POST['rating'];
$comment = trim($_POST['comment']);

try {
    // Check if this specific booking exists and belongs to the user
    $stmt = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ? AND status = 'paid'");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();

    if ($booking) {
        $booking_id = $booking['id'];
        
        // Insert review
        $stmt = $pdo->prepare("INSERT INTO reviews (user_id, concert_id, booking_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $concert_id, $booking_id, $rating, $comment]);
        
        header("Location: history.php?success=" . urlencode('Ulasan Anda berhasil dikirim!'));
    } else {
        header("Location: history.php?error=" . urlencode('Anda belum bisa memberi ulasan untuk konser ini.'));
    }
} catch (PDOException $e) {
    if ($e->getCode() == 23000) { // Duplicate entry for booking_id
        header("Location: history.php?error=" . urlencode('Anda sudah memberikan ulasan untuk pesanan ini.'));
    } else {
        header("Location: history.php?error=" . urlencode('Gagal mengirim ulasan: ' . $e->getMessage()));
    }
}
exit;
?>
