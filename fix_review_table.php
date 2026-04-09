<?php
require_once 'config/database.php';

try {
    echo "<h2>Memeriksa Tabel Ulasan...</h2>";

    // Create reviews table
    $query = "CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        concert_id INT NOT NULL,
        booking_id INT NOT NULL,
        rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
        comment TEXT,
        admin_reply TEXT,
        replied_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (concert_id) REFERENCES concerts(id) ON DELETE CASCADE,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
        UNIQUE(booking_id)
    )";
    
    $pdo->exec($query);
    echo "<p style='color:green;'>✓ Tabel 'reviews' berhasil dibuat/sudah ada.</p>";
    
    // Check if admin_reply column exists (in case table was old)
    $check = $pdo->query("SHOW COLUMNS FROM reviews LIKE 'admin_reply'");
    if ($check->rowCount() == 0) {
        $pdo->exec("ALTER TABLE reviews ADD COLUMN admin_reply TEXT AFTER comment, ADD COLUMN replied_at TIMESTAMP NULL AFTER admin_reply");
        echo "<p style='color:green;'>✓ Kolom balasan admin berhasil ditambahkan.</p>";
    }

    echo "<hr><p><b>Selesai!</b> Sekarang ulasan akan tersimpan dengan benar. Silakan coba beri ulasan lagi di menu histori.</p>";
    echo "<a href='admin/reviews.php'>Ke Manajemen Ulasan</a>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>Gagal: " . $e->getMessage() . "</p>";
}
?>
