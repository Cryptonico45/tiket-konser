<?php
require_once 'config/database.php';

try {
    echo "<h2>Memperbaiki Database...</h2>";

    // 1. Tambah kolom promo_id ke bookings jika belum ada
    $check = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'promo_id'");
    if ($check->rowCount() == 0) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN promo_id INT DEFAULT NULL AFTER qr_code_data");
        $pdo->exec("ALTER TABLE bookings ADD FOREIGN KEY (promo_id) REFERENCES promos(id) ON DELETE SET NULL");
        echo "<p style='color:green;'>✓ Kolom promo_id berhasil ditambahkan ke tabel bookings.</p>";
    } else {
        echo "<p style='color:blue;'>i Kolom promo_id sudah ada.</p>";
    }

    // 2. Tambah kolom genre & time_range ke concerts jika belum ada
    $check = $pdo->query("SHOW COLUMNS FROM concerts LIKE 'genre'");
    if ($check->rowCount() == 0) {
        $pdo->exec("ALTER TABLE concerts ADD COLUMN genre VARCHAR(100) AFTER image, ADD COLUMN time_range VARCHAR(100) AFTER genre");
        echo "<p style='color:green;'>✓ Kolom genre & time_range berhasil ditambahkan ke tabel concerts.</p>";
    }

    // 3. Tambah tabel promo_concerts jika belum ada
    $pdo->exec("CREATE TABLE IF NOT EXISTS promo_concerts (
        promo_id INT NOT NULL,
        concert_id INT NOT NULL,
        PRIMARY KEY (promo_id, concert_id),
        FOREIGN KEY (promo_id) REFERENCES promos(id) ON DELETE CASCADE,
        FOREIGN KEY (concert_id) REFERENCES concerts(id) ON DELETE CASCADE
    )");
    echo "<p style='color:green;'>✓ Tabel promo_concerts siap digunakan.</p>";

    echo "<hr><p><b>Selesai!</b> Silakan kembali ke halaman checkout dan coba gunakan promonya lagi.</p>";
    echo "<a href='checkout.php'>Kembali ke Checkout</a>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>Gagal memperbaiki database: " . $e->getMessage() . "</p>";
}
?>
