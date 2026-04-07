<?php
// booking.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$concert_id = $_POST['concert_id'];
$category_id = $_POST['category_id'];
$quantity = (int)$_POST['quantity'];
$user_id = $_SESSION['user_id'];

if ($quantity <= 0) {
    redirect("detail.php?id=$concert_id");
}

try {
    $pdo->beginTransaction();

    // 1. Cek ketersediaan stok
    $stmt = $pdo->prepare("SELECT * FROM ticket_categories WHERE id = ? FOR UPDATE");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();

    if (!$category || $category['stock'] < $quantity) {
        $pdo->rollBack();
        header("Location: detail.php?id=$concert_id&error=stok_habis");
        exit();
    }

    // 2. Hitung total harga
    $total_price = $category['price'] * $quantity;
    
    // 3. Buat Booking Header
    // Batas waktu pembayaran (2 jam)
    $expires_at = date('Y-m-d H:i:s', strtotime('+2 hours'));
    
    $stmt = $pdo->prepare("INSERT INTO bookings (user_id, total_price, status, expires_at) VALUES (?, ?, 'pending', ?)");
    $stmt->execute([$user_id, $total_price, $expires_at]);
    $booking_id = $pdo->lastInsertId();

    // 4. Buat Booking Detail
    $stmt = $pdo->prepare("INSERT INTO booking_details (booking_id, category_id, quantity, price_per_unit) VALUES (?, ?, ?, ?)");
    $stmt->execute([$booking_id, $category_id, $quantity, $category['price']]);

    // 5. Potong Stok
    $stmt = $pdo->prepare("UPDATE ticket_categories SET stock = stock - ? WHERE id = ?");
    $stmt->execute([$quantity, $category_id]);

    $pdo->commit();
    
    // Sukses, arahkan ke checkout
    redirect("checkout.php?id=$booking_id");

} catch (Exception $e) {
    $pdo->rollBack();
    die("Terjadi kesalahan: " . $e->getMessage());
}
?>
