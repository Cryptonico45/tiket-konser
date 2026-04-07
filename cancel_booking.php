<?php
// cancel_booking.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Handle both POST and GET for flexibility (GET from checkout, POST from history modal)
$booking_id = $_POST['booking_id'] ?? $_GET['booking_id'] ?? null;

if (!$booking_id) {
    redirect('history.php');
}

$user_id = $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // 1. Verifikasi kepemilikan dan status
    // Join with booking_details to get categories and quantities to restore stock
    $stmt = $pdo->prepare("SELECT b.*, bd.category_id, bd.quantity FROM bookings b LEFT JOIN booking_details bd ON b.id = bd.booking_id WHERE b.id = ? AND b.user_id = ? FOR UPDATE");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();

    $allowed_status = ['pending', 'waiting_validation', 'paid'];
    if (!$booking || !in_array($booking['status'], $allowed_status)) {
        $pdo->rollBack();
        header("Location: history.php?error=cannot_cancel");
        exit();
    }

    // 2. Kembalikan stok (mungkin ada beberapa baris jika satu booking punya banyak detail)
    // RE-FETCH ALL for restoring stock if there are multiple details
    $details_stmt = $pdo->prepare("SELECT category_id, quantity FROM booking_details WHERE booking_id = ?");
    $details_stmt->execute([$booking_id]);
    $details = $details_stmt->fetchAll();

    foreach ($details as $item) {
        $stmt = $pdo->prepare("UPDATE ticket_categories SET stock = stock + ? WHERE id = ?");
        $stmt->execute([$item['quantity'], $item['category_id']]);
    }

    // 3. Update status ke cancelled
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
    $stmt->execute([$booking_id]);

    $pdo->commit();
    header("Location: history.php?success=cancelled");

} catch (Exception $e) {
    $pdo->rollBack();
    die("Gagal membatalkan: " . $e->getMessage());
}
?>
